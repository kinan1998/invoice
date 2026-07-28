<?php
require_once __DIR__ . '/config.php';

// Currency code, name, and symbol are kept together to generate the UI and webhook payload.
$currencies = [
    'USD' => ['name' => 'US Dollar', 'symbol' => '$'],
    'EUR' => ['name' => 'Euro', 'symbol' => '€'],
    'CZK' => ['name' => 'Czech Koruna', 'symbol' => 'Kč'],
    'SAR' => ['name' => 'Saudi Riyal', 'symbol' => 'ر.س'],
    'TRY' => ['name' => 'Turkish Lira', 'symbol' => '₺'],
];

$fields = ['invoice_number' => '', 'invoice_date' => date('Y-m-d'), 'seller_name' => '', 'client_name' => '', 'client_email' => '', 'item_description' => '', 'quantity' => '', 'unit_price' => '', 'currency' => 'USD'];
$errors = [];
$invoice = null;
$submissionError = '';

function escape(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Receive the form data and validate it on the server before processing it.
    foreach ($fields as $key => $default) { $fields[$key] = trim((string) ($_POST[$key] ?? '')); }
    foreach (array_keys($fields) as $key) { if ($fields[$key] === '') { $errors[$key] = 'This field is required.'; } }
    if ($fields['client_email'] !== '' && !filter_var($fields['client_email'], FILTER_VALIDATE_EMAIL)) { $errors['client_email'] = 'Enter a valid email address.'; }
    if ($fields['quantity'] !== '' && (!is_numeric($fields['quantity']) || (float) $fields['quantity'] <= 0)) { $errors['quantity'] = 'Enter a quantity greater than 0.'; }
    if ($fields['unit_price'] !== '' && (!is_numeric($fields['unit_price']) || (float) $fields['unit_price'] < 0)) { $errors['unit_price'] = 'Enter a valid price.'; }
    if ($fields['currency'] !== '' && !isset($currencies[$fields['currency']])) { $errors['currency'] = 'Choose a valid currency.'; }

    if (!$errors) {
        $currency = $currencies[$fields['currency']];
        // The total is calculated on the server to keep the submitted amount trustworthy.
        $total = (float) $fields['quantity'] * (float) $fields['unit_price'];
        $payload = ['invoice_number' => $fields['invoice_number'], 'invoice_date' => $fields['invoice_date'], 'seller_name' => $fields['seller_name'], 'client_name' => $fields['client_name'], 'client_email' => $fields['client_email'], 'item_description' => $fields['item_description'], 'quantity' => (float) $fields['quantity'], 'unit_price' => round((float) $fields['unit_price'], 2), 'total_amount' => round($total, 2), 'currency_code' => $fields['currency'], 'currency_symbol' => $currency['symbol']];

        if ($MAKE_WEBHOOK_URL === 'PUT_YOUR_MAKE_WEBHOOK_URL_HERE') {
            $submissionError = 'Webhook setup is incomplete. Add your Make Webhook URL in config.php.';
        } elseif (!function_exists('curl_init')) {
            $submissionError = 'cURL is not enabled on this server. Enable the PHP cURL extension and try again.';
        } else {
            // Send a JSON POST request to Make using the URL stored outside this tracked file.
            $curl = curl_init($MAKE_WEBHOOK_URL);
            curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE), CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
            $response = curl_exec($curl);
            $curlError = curl_error($curl);
            $statusCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);

            // A 2xx response confirms that Make accepted the invoice data.
            if ($response === false || $curlError !== '' || $statusCode < 200 || $statusCode >= 300) {
                $submissionError = 'We could not send the invoice to Make. Please check the webhook configuration and try again.';
            } else { $invoice = $payload; }
        }
    }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $invoice ? 'Invoice sent' : 'Create invoice' ?> | Invoice Generator</title><link rel="stylesheet" href="style.css"></head>
<body>
<header class="site-header"><a class="brand" href="index.php"><span class="brand-mark">i</span> invoice<span>generator</span></a><span class="header-note">Simple invoicing, beautifully done.</span></header>
<main class="page-shell">
<?php if ($invoice): ?>
<section class="confirmation-card"><div class="success-icon">✓</div><p class="eyebrow">Invoice ready</p><h1>Invoice sent successfully.</h1><p class="lead">It will be saved to Google Drive.</p>
<div class="invoice-preview"><div class="preview-heading"><div><span class="invoice-label">Invoice</span><strong>#<?= escape($invoice['invoice_number']) ?></strong></div><div class="invoice-date"><?= escape($invoice['invoice_date']) ?></div></div><div class="parties"><div><span>From</span><strong><?= escape($invoice['seller_name']) ?></strong></div><div><span>Bill to</span><strong><?= escape($invoice['client_name']) ?></strong><small><?= escape($invoice['client_email']) ?></small></div></div><div class="item-row"><div><span>Item</span><strong><?= escape($invoice['item_description']) ?></strong></div><div><span>Qty</span><strong><?= escape((string) $invoice['quantity']) ?></strong></div><div><span>Unit price</span><strong><?= escape($invoice['currency_symbol']) ?><?= number_format($invoice['unit_price'], 2) ?></strong></div></div><div class="total-row"><span>Total</span><strong><?= escape($invoice['currency_symbol']) ?><?= number_format($invoice['total_amount'], 2) ?> <small><?= escape($invoice['currency_code']) ?></small></strong></div></div><a class="button secondary" href="index.php">Create another invoice</a></section>
<?php else: ?>
<section class="intro"><p class="eyebrow">Create a professional invoice</p><h1>Everything you need to get paid.</h1><p>Fill in the details below and we’ll send your invoice information securely to your Make workflow.</p></section>
<form class="invoice-form" method="post" action="index.php" novalidate>
<?php if ($submissionError): ?><div class="alert" role="alert"><?= escape($submissionError) ?></div><?php endif; ?>
<fieldset><legend>Invoice details</legend><div class="form-grid two-columns"><label>Invoice Number<input type="text" name="invoice_number" value="<?= escape($fields['invoice_number']) ?>" placeholder="INV-1001" required><?= isset($errors['invoice_number']) ? '<small class="error">'.escape($errors['invoice_number']).'</small>' : '' ?></label><label>Invoice Date<input type="date" name="invoice_date" value="<?= escape($fields['invoice_date']) ?>" required><?= isset($errors['invoice_date']) ? '<small class="error">'.escape($errors['invoice_date']).'</small>' : '' ?></label></div></fieldset>
<fieldset><legend>People</legend><div class="form-grid two-columns"><label>Seller Name<input type="text" name="seller_name" value="<?= escape($fields['seller_name']) ?>" placeholder="Your business name" required><?= isset($errors['seller_name']) ? '<small class="error">'.escape($errors['seller_name']).'</small>' : '' ?></label><label>Client Name<input type="text" name="client_name" value="<?= escape($fields['client_name']) ?>" placeholder="Client or company name" required><?= isset($errors['client_name']) ? '<small class="error">'.escape($errors['client_name']).'</small>' : '' ?></label><label class="wide">Client Email<input type="email" name="client_email" value="<?= escape($fields['client_email']) ?>" placeholder="client@example.com" required><?= isset($errors['client_email']) ? '<small class="error">'.escape($errors['client_email']).'</small>' : '' ?></label></div></fieldset>
<fieldset><legend>Item &amp; amount</legend><div class="form-grid item-grid"><label class="description">Item Description<input type="text" name="item_description" value="<?= escape($fields['item_description']) ?>" placeholder="Design services" required><?= isset($errors['item_description']) ? '<small class="error">'.escape($errors['item_description']).'</small>' : '' ?></label><label>Quantity<input type="number" name="quantity" value="<?= escape($fields['quantity']) ?>" min="0.01" step="0.01" placeholder="1" required><?= isset($errors['quantity']) ? '<small class="error">'.escape($errors['quantity']).'</small>' : '' ?></label><label>Unit Price<input type="number" name="unit_price" value="<?= escape($fields['unit_price']) ?>" min="0" step="0.01" placeholder="0.00" required><?= isset($errors['unit_price']) ? '<small class="error">'.escape($errors['unit_price']).'</small>' : '' ?></label><label>Currency<select name="currency" required><?php foreach ($currencies as $code => $currency): ?><option value="<?= escape($code) ?>" <?= $fields['currency'] === $code ? 'selected' : '' ?>><?= escape($code.' — '.$currency['name'].' ('.$currency['symbol'].')') ?></option><?php endforeach; ?></select><?= isset($errors['currency']) ? '<small class="error">'.escape($errors['currency']).'</small>' : '' ?></label></div></fieldset>
<button class="button" type="submit">Send invoice to Make <span>→</span></button><p class="form-footnote">Your data is sent securely to your configured Make workflow.</p></form>
<?php endif; ?>
</main><footer>© <?= date('Y') ?> Invoice Generator</footer></body></html>

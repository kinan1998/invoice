# PHP Invoice Generator

A small, professional PHP invoice form that validates invoice details, calculates the total, and forwards the data to a Make webhook. A Make scenario can then create an invoice from a Google Docs template and save the resulting document in Google Drive.

## Technologies

- PHP
- HTML
- CSS
- Make
- Google Docs
- Google Drive

## Workflow

```text
Invoice Form → PHP → Make Webhook → Google Docs Template → Google Drive
```

## Run locally with XAMPP

1. Install and open [XAMPP](https://www.apachefriends.org/), then start **Apache**.
2. Copy this `invoice-generator` folder into XAMPP's `htdocs` folder (for example: `C:\xampp\htdocs\invoice-generator`).
3. Copy `config.example.php` to `config.php`.
4. In `config.php`, replace `PUT_YOUR_MAKE_WEBHOOK_URL_HERE` with the Custom Webhook URL from your Make scenario.
5. Open `http://localhost/invoice-generator/` in your browser.

## Make scenario

Configure a Make scenario with a **Custom Webhook** trigger, map the received fields into a Google Docs invoice template, then create or export the document and upload it to Google Drive.

## Security

`config.php` is ignored by Git and must never be uploaded to GitHub. Do not commit or share a real Make Webhook URL. Use `config.example.php` as the safe configuration template for collaborators.

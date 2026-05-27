# Bulk SMS Dashboard

A Laravel 13 app for sending single-recipient and bulk SMS messages through the official Advanta QuickSMS API.

## What It Does

- Sends one message through Advanta's documented `sendsms/` endpoint.
- Sends up to 20 recipients in one request through the documented `sendbulk/` endpoint.
- Supports optional scheduling for single-recipient sends with `timeToSend`.
- Shows a delivery summary and raw provider response after each request.

## Advanta API Reference

- Official guide: [https://www.advantasms.com/bulksms-api](https://www.advantasms.com/bulksms-api)
- Base API URL used by default: `https://quicksms.advantasms.com/api/services`

## Environment Setup

Add these values to your `.env` file:

```ini
ADVANTA_SMS_BASE_URL=https://quicksms.advantasms.com/api/services
ADVANTA_SMS_PARTNER_ID=your_partner_id
ADVANTA_SMS_API_KEY=your_api_key
ADVANTA_SMS_SHORTCODE=your_sender_id
ADVANTA_SMS_TIMEOUT=15
```

## Local Development

```bash
composer install
npm install
php artisan key:generate
php artisan migrate
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`.

## Testing

```bash
php artisan test
```

The feature tests fake Advanta's HTTP endpoints, so they do not send real SMS traffic.

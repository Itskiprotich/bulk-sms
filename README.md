# Bulk SMS Dashboard

A Laravel 13 app for sending SMS through two providers:

- Advanta QuickSMS
- Africa's Talking

Each provider has its own controller, request validation, configuration block, and dashboard.

## Provider Support

### Advanta QuickSMS

- Official guide: [https://www.advantasms.com/bulksms-api](https://www.advantasms.com/bulksms-api)
- Uses `sendsms/` for single-recipient sends.
- Uses `sendbulk/` for multi-recipient sends.
- Supports optional scheduling on single-recipient sends with `timeToSend`.
- Reads the configured sender ID from `ADVANTA_SMS_SHORTCODE`.

### Africa's Talking

- Official bulk guide: [https://developers.africastalking.com/docs/sms/sending/bulk](https://developers.africastalking.com/docs/sms/sending/bulk)
- Uses the documented `/version1/messaging` SMS endpoint.
- Sends recipients as a comma-separated `to` value with `username`, `message`, optional `enqueue`, and sender ID from config.
- Reads the configured sender ID from `AFRICASTALKING_SENDER_ID`.

## Environment Setup

Add these values to your `.env` file:

```ini
ADVANTA_SMS_BASE_URL=https://quicksms.advantasms.com/api/services
ADVANTA_SMS_PARTNER_ID=your_partner_id
ADVANTA_SMS_API_KEY=your_api_key
ADVANTA_SMS_SHORTCODE=your_sender_id
ADVANTA_SMS_TIMEOUT=15

AFRICASTALKING_BASE_URL=
AFRICASTALKING_USERNAME=your_username
AFRICASTALKING_API_KEY=your_api_key
AFRICASTALKING_SENDER_ID=your_sender_id
AFRICASTALKING_TIMEOUT=15
```

If `AFRICASTALKING_BASE_URL` is left blank, the app uses:

- `https://api.africastalking.com/version1` for production usernames
- `https://api.sandbox.africastalking.com/version1` when `AFRICASTALKING_USERNAME=sandbox`

## Local Development

```bash
composer install
npm install
php artisan key:generate
php artisan migrate
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000` for Advanta and `http://127.0.0.1:8000/africastalking` for Africa's Talking.

## Testing

```bash
php artisan test
```

The feature tests fake both providers' HTTP endpoints, so they do not send real SMS traffic.

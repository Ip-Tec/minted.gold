# Minted Gold

An online shop built with Laravel 11, Inertia and React (TypeScript), using MySQL and Paystack.

## Features

- Storefront: product list, categories, search, product pages with photo gallery and reviews
- Cart and wishlist (signed-in shoppers)
- Checkout with Paystack: the order is priced on the server and only marked paid after Paystack confirms the payment
- Order confirmation email, and an orders tab in the shopper's dashboard
- Shopper dashboard: profile picture, account details, shipping address, orders, wishlist
- Newsletter sign-up
- Admin panel at `/admin-state`: sales dashboard, products, categories, orders (status updates), users, reviews

## Setup

Requirements: PHP 8.2+, Composer, Node 18+, MySQL 8 (or MariaDB 10.6+).

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# set DB_* in .env, then:
php artisan migrate
php artisan storage:link
npm run build        # or `npm run dev` while developing
php artisan serve
```

Add demo data with `php artisan db:seed`: three categories and ten gold bars (1 g to 1 kg), each with its own front and back picture from `public/image/bars` (original demo artwork; prices are placeholders).

### Admin access

Register an account on the site, then:

```bash
php artisan app:make-admin you@example.com
```

(Or set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` and run `php artisan db:seed --class=AdminSeeder`.)

### Paystack

Put your keys in `.env` (never in git):

```
PAYSTACK_SECRET_KEY=sk_live_...
PAYSTACK_PUBLIC_KEY=pk_live_...
```

In the Paystack dashboard, set the webhook URL to `https://YOUR-DOMAIN/payment/webhook`.
The callback URL is sent with each payment, so it needs no setting.

### Email

Order confirmations use Laravel mail. Set the `MAIL_*` values in `.env` (the default `log` mailer only writes emails to the log).

## Tests

```bash
php artisan test
```

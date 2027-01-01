<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## MSP PRODUCTS & PUBLISHING branding

The restaurant-admin app uses the centralized Laravel configuration in
`config/brand.php`. CSS variables and Tailwind v4 theme tokens are maintained
in `resources/css/brand.css`.

The official MSP logo is used by the login and dashboard header. All admin
pages include the official favicon and theme color through
`resources/views/admin/_brand-head.blade.php`.

The repository-level branding guide is located at:

`D:\MSP-ProductPub\margRestrantApp\BRANDING_IMPLEMENTATION.md`

## Menu catalog

Menu data is stored in PostgreSQL tables `categories`, `menu_items`,
`item_variants`, and `item_addons`. The normalization migration moves existing
variant and add-on JSON data into the related tables and can be rolled back.
The active menu item cap defaults to 80; override it with
`MENU_ACTIVE_ITEM_CAP`.

Apply pending migrations against the intended database before serving the
updated application:

```powershell
& 'C:\xampp\php\php.exe' artisan migrate:status
& 'C:\xampp\php\php.exe' artisan migrate --force
& 'C:\xampp\php\php.exe' artisan migrate:status
```

The normalization migration renames the existing `menus` table to
`menu_items`. If `/admin/menu` reports that `menu_items` does not exist, first
confirm the application is connected to the expected database and that
`2026_12_31_121530_normalize_menu_catalog_tables` is pending, then apply
migrations as above. Do not use `migrate:fresh` on a database with menu data.
If that migration is already recorded as applied but `menu_items` is still
missing, stop and investigate the schema/migration history before attempting
any repair; do not mark migrations as run manually.

Seed an exported CSV or JSON catalog (JSON may be an array or `{ "items": [] }`):

```powershell
npm run seed:menu -- --input "C:\path\to\menu-catalog.csv"
```

CSV option columns (`variants`, `add_ons`, and `customizations`) contain JSON
arrays. Without `--input`, the runner reads
`database/catalog/menu-catalog.json`. It logs inserted and updated counts and
performs all upserts in a transaction.

Admin catalog endpoints require an authenticated admin session:

- `POST /api/admin/menus/import` with multipart `file` (`.csv` or `.xlsx`) and
  optional `dry_run=1` for validation preview.
- `GET /api/admin/menus/export?format=csv` or `format=xlsx`.

The menu screen displays the global active-item counter and warns when the cap
is reached or within ten slots.

## QR code & sharing

Set `CUSTOMER_APP_URL` in the backend `.env` to the canonical, public customer
ordering page before creating printable QR assets. Do not use the admin URL or
a localhost address on printed materials. The admin screen at
`/admin/qr-codes` is protected by the existing admin session and can also
override the URL for an individual asset.

Apply the additive `qr_code_assets` migration with `php artisan migrate`.
Saved assets can be loaded again, downloaded as high-error-correction H SVG,
1500-pixel PNG with 300-DPI metadata, or a PDF containing a two-panel A4
foldable tent card and an A5 poster. Source tags such as `counter`, `table1`,
and `takeout`, plus optional UTM tags, are stored with each asset and appended
to its customer URL.

Run `npm run test:qr` to verify that a high-correction code remains scannable
with the logo backing centered over the code.

## Direct UPI payments

In **Admin → Brand Settings → Direct UPI payments**, enter the merchant VPA
and payee name shown on the merchant's payment QR, then enable UPI only after
checking those details. UPI is disabled by default. The customer checkout
offers it only while enabled; the backend prices catalog variants, add-ons,
customizations, and the delivery fee, then returns an exact-amount UPI intent
and QR for the created order. Each create-order attempt uses an idempotency key.

The customer's **I Have Paid** action only submits a claim and optional 12-digit
UTR; it does not mark the order paid. An administrator must match the amount and
transaction in the merchant account and use **Verify & Confirm Payment**. That
action records the administrator and timestamp in the payment audit log and
then confirms the order. This flow uses direct UPI intents and manual
verification; it does not rely on a payment gateway or payment callback.

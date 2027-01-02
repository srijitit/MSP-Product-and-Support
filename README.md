# Restaurant App - Local Development

This workspace contains a customer-facing Expo app and a Laravel restaurant
backend/admin app. To run the complete local setup, start PostgreSQL and the
three development servers below.

## What needs to run

| Component | Purpose | Address |
| --- | --- | --- |
| PostgreSQL | Backend database (`msp-DB`, port `5432`) | `127.0.0.1:5432` |
| Laravel | Backend API and admin web app | `http://localhost:8000` |
| Vite | Backend frontend assets and hot reload | `http://localhost:5173` |
| Expo | Customer app for web and mobile | `http://localhost:8081` |
| Laravel queue (optional) | Sends customer order receipt emails | `emails` queue |

## Kitchen & counter tablet

After signing in, open `http://localhost:8000/admin/kitchen` for the
tablet-optimized order dashboard. It streams order snapshots over an
authenticated, same-origin SSE connection and reconnects every three seconds.
The four status tabs show new, preparing, out-for-delivery, and completed or
cancelled orders. Staff can advance eligible orders; UPI orders remain blocked
until an owner verifies payment in the owner order screen.

Admin sessions are regenerated at login, use Laravel's HTTP-only session
cookie, and are protected by CSRF. Login attempts are rate limited. Admin
records support the `owner` and `kitchen_staff` roles: existing records default
to `owner`, while kitchen staff are limited to the kitchen dashboard and order
status actions. The sound alert must be enabled once by a user gesture in the
tablet browser; keep the device volume on for repeated alerts on unacknowledged
new orders.

Start PostgreSQL first. The backend `.env`
(`C:\xampp\htdocs\RestaurantApp\backend\.env`) uses PostgreSQL, not the MySQL
included with XAMPP. Ensure the configured database exists and the credentials
in that file work. Do not start XAMPP Apache or MySQL for this workflow;
Laravel's development server serves the backend.

## Start the applications (Windows PowerShell)

Use a separate PowerShell terminal for each command and leave all terminals
running.

### 1. Start the Laravel backend

```powershell
Set-Location 'C:\xampp\htdocs\RestaurantApp\backend'
& 'C:\xampp\php\php.exe' artisan serve --host=0.0.0.0 --port=8000
```

Use XAMPP's PHP executable because it includes the `pdo_pgsql` extension needed
by the configured PostgreSQL connection. The backend and admin app are at
`http://localhost:8000`; the API is under `http://localhost:8000/api`.

### 2. Start the backend asset server

```powershell
Set-Location 'C:\xampp\htdocs\RestaurantApp\backend'
npm run dev -- --host 0.0.0.0
```

Vite serves frontend assets and hot reload on port `5173`. Open the Laravel
address on port `8000` for the app; port `5173` is not a standalone app page.

### 3. Start the customer app

Find this computer's Wi-Fi/LAN IPv4 address with `ipconfig`, then replace
`192.168.0.178` below if that address has changed:

```powershell
Set-Location 'D:\MSP-ProductPub\margRestrantApp\customer-mobile'
$env:EXPO_PUBLIC_API_URL = 'http://192.168.0.178:8000/api'
npm run start -- --web --host lan
```

The customer app is available on this computer at `http://localhost:8081`.
To open it on a physical phone, connect the phone to the same Wi-Fi and enter
`exp://192.168.0.178:8081` in Expo Go. Use the same current LAN IP in both
commands above. The `EXPO_PUBLIC_API_URL` setting lets the phone reach the
backend on this computer. Web menu sharing uses its current site URL; set
`EXPO_PUBLIC_MENU_URL` to the canonical public ordering URL before starting
Expo if native menu sharing should use the public PWA URL.

### 4. Enable customer receipt emails (optional)

Configure `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`,
`MAIL_PASSWORD`, and `MAIL_FROM_ADDRESS` in the backend `.env` only. Set
`ORDER_RECEIPTS_ENABLED=true` to enqueue an email when a customer provides an
email address at checkout. Start a queue worker to deliver and retry messages:

```powershell
Set-Location 'C:\xampp\htdocs\RestaurantApp\backend'
& 'C:\xampp\php\php.exe' artisan queue:work database --queue=emails --tries=3
```

SMTP credentials must never be committed or copied into source or documentation.
Failed deliveries are retried and logged; a mail failure does not undo an order.

## First-time setup checks

- Install Node.js/npm and install each app's packages with `npm install` from
  `D:\MSP-ProductPub\margRestrantApp\customer-mobile` and
  `C:\xampp\htdocs\RestaurantApp\backend`.
- Ensure XAMPP PHP is installed at `C:\xampp\php\php.exe` and has `pdo_pgsql`
  plus GD with WebP support enabled (`extension=gd` in `php.ini`). Restart
  Apache or `artisan serve` after changing the PHP configuration.
- Configure the PostgreSQL connection in
  `C:\xampp\htdocs\RestaurantApp\backend\.env`. Check that the database is
  reachable on port `5432`.
- If the database has not been initialized, run the Laravel migrations from
  the backend directory:

  ```powershell
  & 'C:\xampp\php\php.exe' artisan migrate
  ```

Do not put database passwords or other secrets in this README.

## Menu photos

Menu photos are stored in
`C:\xampp\htdocs\RestaurantApp\backend\public\uploads\menu`. Visible menu
items receive their local image assignments through
`Database\Seeders\MenuImageSeeder`; the regular database seeder runs it after
the menu catalog. To reapply the assignments without reseeding other data:

```powershell
Set-Location 'C:\xampp\htdocs\RestaurantApp\backend'
& 'C:\xampp\php\php.exe' artisan db:seed --class='Database\Seeders\MenuImageSeeder'
```

Photo sources and licenses are listed at
`http://localhost:8000/image-credits.html`.

Menu photos accept JPG, PNG, and WebP files up to 2 MB; uploads are resized
and compressed to WebP. Admin menu writes require a valid admin session. Variants
and add-ons can be submitted as JSON arrays by the admin forms/API, but are
stored in normalized `item_variants` and `item_addons` tables. Variant `price`
values are final prices, while `price_adjustment` values are added to the base
price.

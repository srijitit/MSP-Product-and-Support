# MSP PRODUCTS & PUBLISHING Branding

This document records the centralized white-label branding implementation for
the customer app and restaurant-admin app.

## Brand values

- Brand name: `MSP PRODUCTS & PUBLISHING`
- Tagline: `Come, Ask, Order and Celebrate`
- Primary: `#B7102E`
- Primary soft: `#FFF0F2`
- Secondary: `#7A1F2C`
- Accent: `#F2B01A`
- Background: `#FFF7F1`
- Surface: `#FFFFFF`
- Border: `#E8DED5`
- Text: `#222222`
- Muted text: `#706B67`
- On-primary text: `#FFFFFF`

## Customer app

Central configuration:

- `customer-mobile/src/constants/brand.ts`
- `customer-mobile/src/constants/theme.ts`
- `customer-mobile/src/global.css`

The customer app uses the centralized values for colors, typography, name,
tagline, logo, and banner.

Runtime brand metadata is loaded from `GET /api/brand-settings`. The customer
app keeps the central MSP values as a fallback if the API is unavailable.

Implemented surfaces:

- Customer header: official logo and banner treatment.
- Customer header, checkout assistance, footer, and live order tracking use
  the configurable support phone for tap-to-call links. Web displays the
  formatted number with a Copy Number action.
- Customer footer: official logo, brand name, tagline, and copyright.
- Order receipt: official banner, logo, and brand name.
- Splash/loading animation: official MSP logo.
- Digital menu cards display English and Bengali names, strict Veg/Non-Veg
  tags, GST status, serving size/capacity, and customization choices.
- Customer menu search searches both English and Bengali names/descriptions.
- Menu customization selections are retained in the cart configuration.
- Expo app icon, Android adaptive icon, web favicon, and native splash:
  `customer-mobile/assets/images/msp-app-icon.png`,
  `customer-mobile/assets/images/msp-favicon.png`, and
  `customer-mobile/assets/images/msp-splash.png`.

Expo asset configuration is in `customer-mobile/app.json`.

## Restaurant-admin app

Central configuration:

- `C:\xampp\htdocs\RestaurantApp\backend\config\brand.php`
- `C:\xampp\htdocs\RestaurantApp\backend\resources\css\brand.css`
- `C:\xampp\htdocs\RestaurantApp\backend\resources\css\app.css`

The Laravel configuration stores the brand name, tagline, colors, typography,
and official asset paths. `brand.css` exposes CSS variables and Tailwind v4
`@theme` tokens.

Editable tagline, banner URL, and active announcement metadata are stored in
the `store_settings` PostgreSQL-compatible table. The admin settings form at
`/admin/settings` supports WebP/SVG upload with preview. Public settings are
cached for five minutes and returned with public cache, stale-while-revalidate,
and ETag headers.

The admin settings form also stores `support_phone` in Indian E.164 format
(`+91` followed by a valid 10-digit mobile number) and a matching
`display_phone`. Both are returned by the cached public brand-settings API.
The customer app validates phone data before constructing a `tel:` URI; no
support number is hardcoded in the frontend.

Implemented surfaces:

- Admin login page uses the official logo.
- Admin dashboard sidebar uses the official responsive WebP logo and dynamic
  tagline/announcement.
- Admin login page uses the official responsive WebP logo and dynamic metadata.
- Printable order pages include an MSP invoice header and fallback asset.
- Admin menu create/edit forms manage bilingual names/descriptions, dietary
  type, GST applicability, customization JSON, and serving size/capacity.
- Admin menu list shows bilingual names, dietary tags, GST, and serving
  metadata.
- Every admin page includes the official favicon and theme color through
  `resources/views/admin/_brand-head.blade.php`.
- Official assets are stored in
  `C:\xampp\htdocs\RestaurantApp\backend\public\images\msp-logo.webp` and
  `msp-banner.webp`, with responsive `480w` and `960w` WebP variants.

## Digital menu and database

The restaurant backend uses PostgreSQL for local development and production-
equivalent testing. The active local database is `msp-DB`, configured through
the Laravel `pgsql` connection.

The normalized catalog uses:

- `categories` for menu categories
- `menu_items` for bilingual names/descriptions, dietary type, active and
  availability flags, and GST applicability/rate
- `item_variants` for plate/half/full/family-pack prices
- `item_addons` for add-on choices

The schema migrations rename the legacy `menus` table, backfill existing JSON
options into normalized child tables, and remove the legacy option columns.
They are reversible in reverse order:

- `C:\xampp\htdocs\RestaurantApp\backend\database\migrations\2026_12_28_210000_add_bilingual_dietary_fields_to_menus_table.php`
- `C:\xampp\htdocs\RestaurantApp\backend\database\migrations\2026_12_31_121530_normalize_menu_catalog_tables.php`
- `C:\xampp\htdocs\RestaurantApp\backend\database\migrations\2026_12_31_121531_backfill_normalized_menu_options.php`
- `C:\xampp\htdocs\RestaurantApp\backend\database\migrations\2026_12_31_121532_remove_legacy_menu_option_columns.php`
- `C:\xampp\htdocs\RestaurantApp\backend\database\migrations\2026_12_31_184100_add_support_phone_fields_to_store_settings.php`

The configurable active-item cap defaults to 80 (`MENU_ACTIVE_ITEM_CAP`).
Catalog imports and admin changes that would exceed the cap are rejected.
The admin menu list shows the current count and warns when the cap is reached
or within ten items.

The bilingual catalog is seeded from the MSP Products & Publishing menu PDF
by `Database\Seeders\RestaurantSeeder`. The seed creates five active menu
categories and 66 unique visible menu rows:

- 36 Veg items
- 30 Non-Veg items
- 9 family-pack rows
- 6 GST-applicable rows

The seed preserves the PDF's English and Bengali item names, prices,
customizations, serving sizes, and GST flags. Exact duplicate catalog rows are
collapsed by category, English name, dietary type, serving size, and serving
capacity.

For a structured CSV/JSON catalog export, run
`npm run seed:menu -- --input "C:\path\to\menu-catalog.csv"` from the backend.
The upsert is transactional and reports inserted and updated counts. The
`Menu Catalog (Draft)` export was not present in the repository when this
pipeline was implemented, so it must be supplied as the input file.

The public menu API returns the new fields through `GET /api/menu`, including
`name_en`, `name_bn`, `description_bn`, `dietary_type`, `gst_applicable`,
`customizations`, `serving_size`, and `serving_capacity`.

## Validation

Customer app:

- Expo configuration validated.
- Home and order-success routes returned HTTP 200.
- TypeScript check passed after menu changes.
- Customer unit tests passed: 6/6.
- Changed customer menu files linted with no errors.
- Customer app server returned HTTP 200.

Restaurant-admin app:

- Blade templates compiled successfully.
- Normalized menu migrations applied, rolled back, and reapplied successfully
  on an isolated SQLite database.
- Catalog runner type-check and isolated SQLite idempotency check passed.
- Targeted menu/order/seeder/catalog tests passed: 11 tests, 79 assertions
  (one image test skipped because GD WebP support is unavailable).
- Full Laravel suite: 27 passed, with two pre-existing failures for cache-header
  ordering and the root route redirect expectation; one image test was skipped
  because GD WebP support is unavailable.

## Updating the brand

Update the central configuration first:

- Customer: `customer-mobile/src/constants/brand.ts`
- Admin: `C:\xampp\htdocs\RestaurantApp\backend\config\brand.php`

When changing colors or typography, also keep the corresponding CSS variables
and Tailwind theme tokens synchronized:

- Customer: `customer-mobile/src/global.css`
- Admin: `C:\xampp\htdocs\RestaurantApp\backend\resources\css\brand.css`

Replace the official image files rather than changing component-specific image
paths when the logo or banner changes.

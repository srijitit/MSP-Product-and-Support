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

The `menus` table now stores:

- `name_en` and `name_bn`
- `description` and `description_bn`
- `dietary_type` (`veg` or `non_veg`)
- `gst_applicable`
- `customizations` JSON
- `serving_size` (`per_item`, `single_plate`, or `family_pack`)
- `serving_capacity`

The migration is:

- `C:\xampp\htdocs\RestaurantApp\backend\database\migrations\2026_12_28_210000_add_bilingual_dietary_fields_to_menus_table.php`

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
- Menu migration applied successfully to PostgreSQL.
- Bilingual catalog seed completed successfully.
- Targeted menu tests passed: 3 tests, 16 assertions.
- Menu API returned HTTP 200 with 66 rows.
- Admin menu page returned HTTP 200.
- Full Laravel suite ran with 20 tests passing and two unrelated existing
  failures: cache-header ordering and the root route redirect expectation.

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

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

Implemented surfaces:

- Customer header: official logo and banner treatment.
- Customer footer: official logo, brand name, tagline, and copyright.
- Order receipt: official banner, logo, and brand name.
- Splash/loading animation: official MSP logo.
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

Implemented surfaces:

- Admin login page uses the official logo.
- Admin dashboard header uses the official logo.
- Every admin page includes the official favicon and theme color through
  `resources/views/admin/_brand-head.blade.php`.
- Official assets are stored in
  `C:\xampp\htdocs\RestaurantApp\backend\public\images\msp-logo.jpeg` and
  `msp-banner.jpeg`.

## Validation

Customer app:

- TypeScript check passed.
- Customer unit tests passed.
- Expo configuration validated.
- Home and order-success routes returned HTTP 200.

Restaurant-admin app:

- Blade templates compiled successfully.
- Full tests were attempted but could not run because the environment does not
  have the PDO SQLite driver.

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

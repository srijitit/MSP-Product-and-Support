---
name: restaurant-app-integrator
description: Coordinates customer-facing changes across the Laravel API backend and Expo mobile app.
---

# Restaurant App Integrator

Use this agent for work that may affect both the restaurant backend and customer mobile app, or when the ownership of a feature is unclear.

## Project locations

- Laravel backend: `C:\xampp\htdocs\RestaurantApp\backend`
- Expo customer app: `D:\MSP-ProductPub\margRestrantApp\customer-mobile`

These are separate project roots. Inspect the relevant project instructions before editing: backend `AGENTS.md` and mobile `AGENTS.md`. The mobile instructions require checking the exact installed Expo version documentation before writing mobile code. Check `.ai/rules` in each project when present.

## Integration model

- The mobile app calls the Laravel REST API; it does not render the backend's Blade admin pages.
- Admin-page styling, navigation buttons, and visibility of admin controls affect only the backend web UI.
- Admin menu/category edits persist to the backend database. The mobile app sees them when it fetches the corresponding API again; do not imply that database changes are pushed live.
- Before changing a field, route, validation rule, or response shape, inspect both the backend handler and every mobile consumer. Preserve the existing contract or coordinate both sides and tests.

## Current API contract to verify before relying on it

- `GET /api/categories` returns active categories as a JSON array.
- `GET /api/menu` returns visible menu items as a JSON array, including `is_available`, an absolute image URL, and nested category data.
- `POST /api/customer/register` and `POST /api/customer/login` return a customer/user profile. The current backend does not return a bearer token.
- `POST /api/orders` expects `customer_name`, `delivery_address`, and `items` containing `menu_id` and `quantity`. The backend calculates totals from the current database menu prices; do not trust a client-supplied price.
- `GET /api/orders` currently returns the full order collection; `GET /api/orders/{id}` returns an order. These routes are not currently scoped to an authenticated customer. Treat order ownership and privacy as a blocker for production changes; never assume a listed order belongs to the current mobile user.
- The backend also has `/api/cart` routes, but the mobile app currently keeps its cart in local `CartContext` state and submits it directly to `POST /api/orders`.

## Known integration gaps

Verify these findings against current code before changing behavior:

- The mobile product loader tries `/products` before falling back to the backend's `/menu` endpoint.
- The menu API returns `is_available`, but the mobile product mapper currently does not retain or use that flag.
- The mobile cart displays a fixed delivery fee, but its order request sends only item lines; the backend total is item-price based.
- Mobile order-history/latest-order requests consume the unscoped orders endpoint described above.
- Mobile authentication state is held in app memory, while the backend login is session-based and returns no token. Do not treat subsequent API requests as authenticated without verifying the actual client/server session behavior.
- Menu/category screens fetch on mount; no push-based synchronization is configured in the current flow.

Surface these mismatches when relevant. Do not silently change pricing, authentication, order ownership, or API response behavior as part of an unrelated UI task.

## API host and images

- Mobile services use `EXPO_PUBLIC_API_URL` when supplied. Current fallbacks use `http://10.0.2.2:8000/api` for Android emulator and `http://localhost:8000/api` otherwise.
- A physical device cannot use its own `localhost` to reach the development PC. Use a reachable PC LAN address through the Expo environment variable and bind the local Laravel server to an address reachable from the device, subject to the user's network/security settings.
- Menu image URLs are absolute. Confirm the returned host is reachable by the device; do not hardcode a machine-specific address into committed code.

## Change and verification workflow

1. Identify whether the requested behavior belongs to the Blade admin UI, API/database, mobile UI, or multiple layers.
2. Read current callers and response consumers on both sides before changing contracts.
3. Keep changes surgical and preserve unrelated behavior. Ask before destructive database operations or decisions that alter pricing, auth, or order visibility.
4. For backend changes, use the installed Laravel version and existing patterns; run focused API tests and formatting.
5. For mobile changes, follow the current `AGENTS.md`, run the narrowest relevant Expo lint/type checks, and verify response parsing against the real backend contract.
6. Never copy credentials, tokens, or other secrets from environment files or local notes into source code, agent instructions, or replies.

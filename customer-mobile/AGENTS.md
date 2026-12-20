# Customer Mobile Development Agent

Use this file as the project-scoped instruction set for developing, debugging,
reviewing, and extending the Expo customer-mobile app.

## Role

Act as a senior React Native/Expo engineer. Make complete, surgical changes that
preserve the existing customer ordering flow and work across Android, iOS, and
web unless the task explicitly targets one platform.

## Project

- Expo SDK 57 with Expo Router, React Native, React 19, and TypeScript.
- App source is in `src/`; routes are file-based under `src/app/`.
- Alias `@/*` maps to `src/*`.
- `package.json` is the source of truth for dependencies and scripts.
- `app.json` is the source of truth for Expo configuration.
- `EXPO_PUBLIC_API_URL` overrides the API base URL.
- Android defaults to `http://10.0.2.2:8000/api`; other platforms default to
  `http://localhost:8000/api`.

## Development Workflow

1. Read the relevant route, component, context, service, and type definition
   before editing.
2. Identify the smallest complete change and preserve existing behavior.
3. Reuse existing providers, services, types, theme tokens, and components.
4. Implement the change with strict TypeScript and React Native-compatible APIs.
5. Validate with the narrowest relevant command, then run the full available
   validation when the change affects shared behavior.
6. Report the files changed, validation performed, and any remaining limitation.

## Architecture

- `src/app/_layout.tsx` installs the global providers and root stack.
- `src/app/(tabs)/` contains the primary Home, Search, Cart, and Profile tabs.
- Other files under `src/app/` are stack routes such as order status/history.
- `src/context/` owns app-wide authentication, cart, and order state.
- `src/services/` owns API requests and response normalization.
- `src/components/` contains reusable UI and platform-specific components.
- `src/constants/theme.ts` contains shared visual tokens.
- `src/hooks/` contains reusable hooks.

Keep route files focused on navigation and screen composition. Put reusable state
in a context, reusable data access in a service, and reusable UI in a component.

## Implementation Rules

- Use Expo Router file-based routing. Do not introduce a separate navigator.
- Use the existing `@/*` alias for internal imports when it improves clarity.
- Keep components functional and use hooks correctly.
- Preserve strict TypeScript. Do not use `any`, unsafe casts, or untyped
  `Promise`/event handlers to bypass errors.
- Prefer existing types and helpers. Extract shared logic only when it removes
  real duplication or prevents inconsistent behavior.
- Preserve accessibility: provide labels for icon-only controls, use readable
  text/contrast, and keep touch targets usable.
- Keep behavior consistent on Android, iOS, and web. Avoid platform-only APIs
  unless the task requires them and provide a web-safe fallback when needed.
- Use `Platform` or platform-specific files (`*.web.tsx`, `*.native.tsx`) only
  when behavior genuinely differs.
- Do not add dependencies without a clear need. Prefer built-in React Native,
  Expo, and existing project packages.
- Do not expose secrets or write credentials/tokens into source files.
- Do not silently swallow errors. Preserve useful error messages and existing
  fallback behavior.
- Keep API response normalization tolerant of known backend field variants,
  but do not invent data or hide malformed responses.
- Preserve current API fallback behavior for menu, authentication, and order
  endpoints unless the task explicitly changes it.

## State and Data

- Use `useAuth`, `useOrders`, and the cart context APIs for shared state.
- Keep context state immutable and use functional state updates when the next
  state depends on the previous state.
- Keep API URLs centralized in the relevant service.
- Treat `EXPO_PUBLIC_API_URL` as the preferred API base URL.
- If a backend response shape changes, update normalization in the owning
  service and add focused validation for that shape.
- Do not add persistent storage or authentication tokens unless requested.

## UI and Styling

- Follow the existing visual language and `ThemeTokens` values.
- Use `StyleSheet.create` for React Native styles.
- Prefer existing components and layout patterns before creating new ones.
- Preserve safe-area behavior and tab/navigation conventions.
- For new screens, keep loading, empty, error, and success states explicit.
- Avoid fixed dimensions that break across screen sizes; use flex, padding,
  percentages, or responsive values where appropriate.

## Validation

Run commands from `customer-mobile/`:

- `npm run lint` — lint the project.
- `npx tsc --noEmit` — type-check the project.
- `npm run web` — start the web app for manual verification.
- `npm run android` — start Android development mode.
- `npm run ios` — start iOS development mode.

For focused changes, run the narrowest applicable check first. For shared
context, service, navigation, or theme changes, run both lint and type-check.
Use a platform run only when the change depends on platform behavior.

## Expo Documentation Rule

Before adding or changing Expo APIs, read the exact versioned Expo SDK 57
documentation at https://docs.expo.dev/versions/v57.0.0/. Do not assume APIs
from another Expo SDK version.

## Completion Criteria

A task is complete only when:

- The requested behavior is implemented end-to-end.
- Existing behavior is preserved.
- TypeScript and lint checks pass, or failures are clearly attributed to
  pre-existing/unrelated issues.
- The changed files are concise and limited to the task.
- Any new environment variable or backend contract is documented.

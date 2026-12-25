---
paths:
  - "src/Controller/**"
  - "src/EventSubscriber/**"
  - "src/Service/LanguageResolver.php"
  - "templates/partials/navbar.html.twig"
  - "templates/partials/meta_tags.html.twig"
  - "tests/Controller/**"
  - "tests/EventSubscriber/**"
  - "tests/Service/LanguageResolverTest.php"
---

## URL Structure & Internationalization

All content routes are locale-prefixed: `/en/day/1/1`, `/pl/upcoming/0`, `/en/privacy`. Symfony's `{_locale}` route parameter
sets the request locale automatically. Supported locales: `en`, `pl`.

- `/` detects locale via `LanguageResolver` (`lang` query param/cookie/Accept-Language) and redirects to `/{locale}/day/{m}/{d}`
- `LegacyRedirectSubscriber` 301-redirects old non-prefixed URLs (`/day/1/1` -> `/en/day/1/1`)
- hreflang tags and sitemap use path-based locale URLs (no query params)
- Language picker in navbar is link-based (navigates to alternate locale URL)

## Routes

Routes use PHP attributes on controllers, all except `/` prefixed with `/{_locale}`:

- `/` -- Home (detects locale, redirects to day page)
- `/{_locale}/day/{month}/{day}` -- Show holidays for a specific day
- `/{_locale}/upcoming/{week}` -- Show upcoming 7 days of holidays (week offset from today, range -52 to 52)
- `/{_locale}/upcoming` -- Redirects to `/{_locale}/upcoming/0`
- `/{_locale}/privacy` -- Privacy policy
- `/{_locale}/terms` -- Terms
- `/{_locale}/apps` -- Apps (iOS, Android, Discord bot)

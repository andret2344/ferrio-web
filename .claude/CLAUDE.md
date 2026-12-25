# Ferrio-web

## Project Overview

Ferrio-web is a Symfony 8.2 (PHP 8.6) web application that displays holidays for any day of the year. It consumes an external REST API (`api.ferrio.app`) and presents holidays in a
browsable calendar-style interface. Frontend uses Webpack Encore with TypeScript, Tailwind CSS 4, and PostCSS.

## Commands

### Backend

- **Install dependencies:** `composer install`
- **Run all tests:** `php bin/phpunit`
- **Run a single test file:** `php bin/phpunit tests/Service/VirtualDateTest.php`
- **Run a single test method:** `php bin/phpunit --filter testMethodName`
- **Clear cache:** `php bin/console cache:clear`
- **Clear test cache:** `php bin/console cache:clear --env=test`

### Frontend

- **Install dependencies:** `yarn install`
- **Dev build:** `yarn dev`
- **Watch mode:** `yarn watch`
- **Production build:** `yarn build`
- **Dev server:** `yarn dev-server`

## Architecture

### Request Flow

Controllers receive requests with locale from the URL path (`/{_locale}/...`) -> `HolidayConnector` orchestrates data
fetching -> `FerrioApiClient` calls the external API with caching (300s TTL, dedicated `cache.ferrio_day` pool, keys include the year) -> entities (`DayResult`, `Holiday`) are passed to Twig templates.

### Invariants

- Every content URL starts with the locale (`/en/...`, `/pl/...`); a new route needs the `/{_locale}` prefix.
- Every year has 367 days and February has 30: day navigation and validation go through `VirtualDate`.

### Key Services

- **`FerrioApiClient`** -- HTTP client wrapper for the external API (`FERRIO_API_BASE_URL` env var). Caches responses via Symfony's cache system. Filters out mature content.
- **`HolidayConnector`** -- Business logic layer. Builds `DayResult` objects from API data. Has `*Safe` variants that catch exceptions and return null (used by controllers to show
  error states).
- **`VirtualDate`** -- Static date math for the 367-day virtual calendar. No dependencies.
- **`LanguageResolver`** -- Resolves language from `lang` query param, `language` cookie or browser Accept-Language header. Used only where the URL has no locale: root redirect, legacy URL redirects and unmatched (404) paths.
- **`TimezoneResolver`** -- Resolves timezone from `timezone` cookie (set by JS).

### Environment Variables

- `FERRIO_API_BASE_URL` -- Base URL for the Ferrio holidays API (default: `https://api.ferrio.app`)
- `APP_ENV` / `APP_SECRET` -- Standard Symfony env vars

## Conventions

- All PHP files use `declare(strict_types=1)`
- Entities are `final readonly` classes with promoted constructor properties
- Services use constructor injection with `readonly` properties
- Controllers are `final` classes extending `AbstractController`
- Responses set HTTP cache headers: day pages public with 60s max-age and s-maxage; upcoming pages private with 60s max-age and `Vary: Cookie` (dates depend on the `timezone` cookie); both `no-store` when the API fails; static pages (privacy, terms, apps) public with 3600s max-age and 86400s s-maxage
- Templates use `app.request.locale` (not a separate `lang` variable) for locale checks in shared partials

## Where the rest lives

- `.claude/rules/routing.md` -- URL structure, locale handling, legacy redirects, route list
- `.claude/rules/virtual-date.md` -- the 367-day virtual calendar
- `.claude/rules/seo.md` -- titles, noindex, sitemap, `Vary`, carousel progressive enhancement
- `.claude/rules/frontend.md` -- why some JS packages are held back, browser targets
- `.claude/rules/testing.md` -- PHPUnit setup, mocking `FerrioApiClient`, test URLs

## Keeping this file current
When you notice that this file or anything under `.claude/` is out of date (a command that
no longer works, a moved file, a new module, a changed convention), update it in the same
session and mention the change. Put new knowledge where it loads only when needed: about one
part of the code, in a file in `.claude/rules/` whose `paths:` cover that part; about a
procedure such as deploying, in a skill under `.claude/skills/`; here, only what applies to
every change. Keep it lean: only facts that would otherwise cost rediscovery.

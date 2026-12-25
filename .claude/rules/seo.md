---
paths:
  - "templates/**"
  - "assets/**"
  - "src/Controller/**"
  - "src/EventSubscriber/SecurityHeaderSubscriber.php"
  - "src/EventSubscriber/SitemapSubscriber.php"
  - "config/routes/presta_sitemap.yaml"
  - "public/robots.txt"
  - "public/sitemap.xsl"
---

## SEO

- Day page carousel renders all holiday cards visible in HTML (progressive enhancement); JS enhances to single-card carousel
- Titles include "Holidays" keyword; meta descriptions include first 1-2 holiday names
- Upcoming pages with `|weekOffset| > 4` are noindexed to prevent thin content and left out of the sitemap; both read `HolidayConnector::MAX_INDEXED_WEEK_OFFSET`
- Day pages include month navigation and cross-link to upcoming view
- `SecurityHeaderSubscriber` adds `Accept-Encoding` to the response's `Vary` (no Accept-Language, since locale is in URL path; only upcoming pages vary on Cookie)
- Sitemap generated via `SitemapSubscriber` with hreflang alternates per locale

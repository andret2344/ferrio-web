---
paths:
  - "tests/**"
  - "config/services_test.yaml"
  - "phpunit.xml.dist"
  - ".env.test"
---

## Testing

Tests use PHPUnit 13. Controller tests extend `WebTestCase` and use Symfony's kernel test client. Service tests are unit tests. The test environment uses
`config/services_test.yaml` to make `FerrioApiClient` public for mocking. The `FERRIO_API_BASE_URL` env var must be set in test env.
All controller test URLs must use locale prefix (e.g. `/en/day/1/1`, not `/day/1/1`).

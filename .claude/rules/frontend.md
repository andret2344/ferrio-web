---
paths:
  - "package.json"
  - "webpack.config.js"
  - "tsconfig.json"
  - "assets/**"
---

## Frontend toolchain

- Encore 7 accepts TypeScript up to 6, `ts-loader` 9 and `webpack-cli` 7; newer majors wait for Encore.
- `browserslist` matches the minimum browsers of Tailwind CSS 4, so there is no point in targeting older ones.
- `resolutions` patch vulnerable packages pulled in by Encore's `pretty-error`; drop them once `yarn audit` is clean without them.

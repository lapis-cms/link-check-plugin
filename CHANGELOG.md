# Changelog

## 1.1.1 – 2026-12-23

- Remove the Composer advisory exception and test with the patched Tempest 3.x branch.
- Audit dependencies weekly, pin GitHub Actions and verify Packagist updates after each release.

## 1.1.0 – 2026-12-22

- Added MCP (Model Context Protocol) tool support for Lapis CMS 1.3+: `link_check_report` (read-only) and `link_check_run` (admin-only).
- Bumped `lapis/cms` requirement to `^1.3`.

## 1.0.0 – 2026-12-01

The first release, for Lapis 1.0: a daily check of the links in published blocks and link settings (`./lapis links:check`), the broken ones under More → Broken links with the pages they are on, and a line in `./lapis doctor`. English and Hungarian texts.

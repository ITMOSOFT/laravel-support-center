# Changelog

## Unreleased

- Fixed migration schema callbacks to capture the configured table prefix, preventing `Undefined variable $p` during migration.
- Added regression coverage through the existing migration-backed feature test suite; rerun PHPUnit before release.

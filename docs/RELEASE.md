# Release notes

## v0.1.1

This patch release fixes MySQL migration failures caused by automatically generated polymorphic index names exceeding MySQL's 64-character identifier limit. Explicit short names are now used for polymorphic indexes. It also retains the migration closure fix from the earlier v0.1.0 correction.

## Validation

Run `composer validate --strict --no-check-publish` and `composer test` in the package environment. Run the migration against MySQL as well as SQLite before publishing.

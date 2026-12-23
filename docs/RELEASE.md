# Release notes

## v0.1.2

This patch fixes guest chat access checks. Conversation expiry is now cast to a datetime, and access requires a non-empty bearer token matching the stored SHA-256 token hash while the token remains unexpired. Regression coverage includes a conversation reloaded from the database, invalid and missing tokens, and expired access.


## v0.1.1

This patch release fixes MySQL migration failures caused by automatically generated polymorphic index names exceeding MySQL's 64-character identifier limit. Explicit short names are now used for polymorphic indexes. It also retains the migration closure fix from the earlier v0.1.0 correction.

## Validation

Run `composer validate --strict --no-check-publish` and `composer test` in the package environment. Run the migration against MySQL as well as SQLite before publishing.


## v0.1.3 — Admin-managed ticket priority

- Customer ticket submissions no longer control priority; all newly created tickets start at `normal`.
- Added `SupportCenter::setTicketPriority()` for trusted admin workflows.
- Priority updates are validated and recorded as `ticket.priority_changed` activities.
- No database migration is required.

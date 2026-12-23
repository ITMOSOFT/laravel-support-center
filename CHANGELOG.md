# Changelog

## [0.1.4] - 2026-12-23

### Fixed
- Support API routes now apply the configured `route.middleware` list.
- Host applications can resolve optional customer bearer tokens on support routes while continuing to allow guest ticket and chat access.

## [0.1.3] - 2026-12-23

### Changed
- Customer-created tickets always receive `normal` priority; customer-submitted priority values are ignored.
- Added an admin-facing service method to update ticket priority with validation and activity logging.

### Tests
- Added regression coverage proving customer-supplied priority cannot change the initial ticket priority.
- Added coverage for admin priority changes and invalid priority rejection.


## v0.1.2

- Fixed guest chat authorization by casting `guest_token_expires_at` to a datetime on the conversation model.
- Restored guest conversation token verification using the stored SHA-256 token hash and expiry timestamp.
- Added regression coverage for database-reloaded conversations, invalid and missing tokens, and expired guest access.


## v0.1.1

- Fixed MySQL index-name length failures by assigning short, explicit names to polymorphic indexes across the support-center tables.
- Retained the migration closure fix from v0.1.0.

## v0.1.0

- Initial support center package release.
- Customer and guest tickets, agent workflows, support conversations, chat messages, and activity history.

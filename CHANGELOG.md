# Changelog

## [0.1.6] - 2026-12-23

### Added
- Authenticated customer unread chat-message count endpoint.
- Automatically mark staff chat messages as read when the owning customer fetches the conversation.

### Security
- Unread counts are scoped to the authenticated customer's own conversations.


## [0.1.5] - 2026-12-23

### Added
- Added authenticated customer recovery endpoints for guest tickets and chat conversations.
- Guest tickets and conversations can be claimed after login when the customer account email matches the original guest email.
- Claiming a guest record revokes its guest bearer token and associates it with the customer account.
- Added activity events for customer claims.

### Security
- A guest access token is not treated as a Sanctum customer token by the host application's optional customer middleware.
- Mismatched customer emails and already-owned records cannot be claimed.

### Tests
- Added regression coverage for expired guest-token recovery and email mismatch rejection.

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

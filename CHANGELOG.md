# Changelog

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

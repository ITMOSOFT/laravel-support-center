# Initial release plan

## Package

- Composer: `itmosoft/laravel-support-center`
- Suggested first tag: `v0.1.0`
- Suggested GitHub release title: `v0.1.0 — Initial support center foundation`

## Suggested release notes

This archive includes a migration fix: schema callbacks that reference the configured table prefix capture `$p` explicitly. Run the full PHPUnit suite and CI matrix before tagging.

### Added

- Customer and guest support ticket creation with unique ticket references.
- Hashed, expiring guest access tokens for ticket retrieval and replies.
- Ticket categories, priorities, statuses, assignments and optional polymorphic order linkage.
- Public ticket replies and private internal-note service support.
- Persistent customer/guest support chat conversations and messages.
- Private broadcast event for new chat messages, compatible with Laravel Broadcasting drivers.
- Conversation participants and private channel authorization for authenticated participants/assigned agents.
- Activity history for ticket and chat events.
- API routes for ticket and chat workflows.
- Configurable package settings and automatic migration loading.
- PHPUnit feature tests and GitHub Actions matrix for Laravel 12 and 13.

### Notes

- Agent/admin UI, frontend chat widget, attachment upload/download endpoints, guest WebSocket authorization, email verification, notifications, rate limiting, knowledge-base article management and tenant resolver integration remain follow-up work or host-application responsibilities.
- Configure a Laravel broadcasting driver for real-time delivery. Persistent chat works without WebSockets; clients can poll message endpoints.

## Tag metadata

Create the annotated tag `v0.1.0` against the reviewed release commit after local tests and GitHub Actions pass. The tag and GitHub Release have not been created by this delivery.

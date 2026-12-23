# Testing guide

## Local requirements

- PHP 8.3+
- Composer 2
- `pdo_sqlite` and `sqlite3` PHP extensions

## Commands

```bash
composer install
composer validate --strict --no-check-publish
composer test
```

## Initial feature coverage

The current feature suite covers:

1. Guest ticket creation and one-time secret token validation.
2. Guest ticket replies, first-response timestamp and status transitions.
3. Guest chat creation, token validation and persisted messages.
4. Ticket reference generation and activity recording.

## Before production

Add host-application integration tests for customer authentication, agent authorization, tenant isolation, order model integration, real broadcast driver delivery, attachment upload/download, rate limiting and email verification. Run the package suite against the same database engines used in production (at least MySQL in addition to SQLite).

# v0.1.4 — Configurable Support API Middleware

### Fixed
- Apply `support-center.route.middleware` to the package API route group.
- Enable host applications to resolve optional authenticated customers for support ticket and chat requests without disabling guest access.

### Upgrade
- Configure the route middleware in the host application's published `support-center.php` config.
- No database migration is required.

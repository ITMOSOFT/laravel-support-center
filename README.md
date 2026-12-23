# ITMOSOFT Laravel Support Center

`itmosoft/laravel-support-center` is a reusable Laravel helpdesk and customer-support package. It provides customer and guest ticket workflows, agent assignment foundations, persistent customer-to-agent chat, activity history, and private conversation broadcasting hooks.

## Package description

A reusable Laravel support center for eCommerce and SaaS applications, including customer-account tickets, secure guest ticket access, support-agent workflows, persistent live-chat conversations, private broadcast events, and tenant-aware data fields.

## Included in this starter release

- Customer-owned and guest-submitted support tickets.
- Unique ticket references and secure, hashed, expiring guest access tokens.
- Ticket categories, priorities, statuses, assignment fields and order polymorphic relation.
- Public ticket conversation messages and private internal-note capability in the service layer.
- Customer-to-agent chat conversations with persisted messages.
- Optional Laravel broadcasting event on private conversation channels.
- Conversation participant records and private channel authorization.
- Polymorphic attachments metadata table (storage upload UI/API integration is an extension point).
- Ticket/conversation activity records.
- JSON API endpoints for ticket creation, ticket retrieval/replies, chat creation and chat messages.
- Configurable table prefix, guest token expiry, attachment policy and broadcasting switch.
- Laravel 12 and 13 compatibility targets, PHP 8.3+.

## Installation

```bash
composer require itmosoft/laravel-support-center
php artisan vendor:publish --tag=itmosoft-support-center-config
php artisan migrate
```

Laravel package auto-discovery registers the service provider. Routes default to `/support/api` and can be disabled or re-prefixed in `config/support-center.php`.

## Ticket API

Create a guest ticket:

```http
POST /support/api/tickets
Content-Type: application/json

{
  "subject": "Where is my order?",
  "message": "Please provide an update.",
  "requester_name": "Sam Customer",
  "requester_email": "sam@example.com"
}
```

New tickets are created with `normal` priority. Customer submissions cannot set or override ticket priority; authorized administrators can change it through the host application using `SupportCenter::setTicketPriority($ticket, $priority, $actor)`. Priority changes are validated and recorded in the support activity history.

The response contains the ticket and a one-time `guest_access_token`. Store the token securely on the client. Guest ticket retrieval and replies require it as a bearer token:

```http
GET /support/api/tickets/SUP-260101-ABC123
Authorization: Bearer <guest_access_token>
```

Authenticated customers are associated through the current Laravel request user. The host application may attach an optional customer resolver to the support routes. Guest bearer tokens must remain available to the package's guest-token validator and must not be rejected as invalid Sanctum tokens.

Authenticated customers can recover an older guest ticket after signing in with the same email address used when the ticket was created:

```http
POST /support/api/tickets/SUP-260101-ABC123/claim
Authorization: Bearer <customer_sanctum_token>
```

The claim operation links the ticket to that customer and revokes the old guest token. A ticket already owned by another account or created with a different email cannot be claimed.

## Chat API

Start a guest chat:

```http
POST /support/api/conversations
Content-Type: application/json

{
  "guest_name": "Sam Customer",
  "guest_email": "sam@example.com",
  "subject": "Help with checkout"
}
```

Use the returned guest access token as a bearer token to fetch and send messages:

```http
GET /support/api/conversations/1/messages
Authorization: Bearer <guest_access_token>

POST /support/api/conversations/1/messages
Authorization: Bearer <guest_access_token>
Content-Type: application/json

{ "message": "Hello, I need help." }
```

Authenticated customers can similarly recover an existing guest chat with the email address used to start it:

```http
POST /support/api/conversations/1/claim
Authorization: Bearer <customer_sanctum_token>
```

The conversation is linked to the customer and its guest token is revoked. A different customer email cannot claim the conversation.

## Real-time chat setup

The package persists messages and emits `ItmoSoft\SupportCenter\Events\SupportChatMessageCreated` when `support-center.chat.broadcast` is enabled. The event broadcasts as `message.created` on the private channel `support.conversation.{conversationId}`.

Configure Laravel Broadcasting in the host application (for example Laravel Reverb, Pusher or Ably), enable broadcasting in `config/support-center.php`, and ensure the application's broadcasting routes are registered. Authenticated users are authorized only when they are the conversation customer, assigned agent, or a recorded participant. Guest access uses the expiring bearer token in the package HTTP endpoints; do not expose a public broadcast channel for guests. For guest real-time updates, use a host-application gateway that validates the same token before authorizing a private connection, or use polling.

This package does not bundle a WebSocket server or frontend chat widget. Those are host-application responsibilities.

## Agent workflows

The service can assign a ticket and change its status:

```php
use ItmoSoft\SupportCenter\Models\SupportTicket;
use ItmoSoft\SupportCenter\Services\SupportCenter;

$support = app(SupportCenter::class);
$ticket = SupportTicket::findOrFail($id);
$support->assignTicket($ticket, $agent);
$support->setTicketStatus($ticket, 'waiting_for_customer', $agent);
$support->replyToTicket($ticket, 'We are looking into this.', $agent);
$support->replyToTicket($ticket, 'Internal note for agents.', $agent, internal: true);
```

Agent/admin screens and authorization policies should be implemented by the host application. The package deliberately does not assume a particular User, Admin, role, or permission package.

## Order integration

The ticket migration contains nullable polymorphic `order_type` and `order_id` columns. Pass an Eloquent order model when creating a ticket:

```php
$support->createTicket([
    'subject' => 'Question about my order',
    'message' => 'Can you check delivery?',
    'requester_email' => $customer->email,
    'order' => $order,
], $customer);
```

The package does not require a specific ITMOSOFT orders package.

## Multi-tenancy

Tickets and conversations contain a nullable `tenant_id` and models expose `forTenant($tenantId)` query scopes. The package does not guess how an application resolves its active tenant. Apply the application's tenant middleware/resolver to every relevant query and ensure agent assignment and chat access are tenant-scoped. Do not trust a client-supplied `tenant_id` without validating it against the authenticated tenant context.

## Attachments

The package includes polymorphic attachment metadata and configurable allowed file types, maximum size and disk. This first foundation release does not yet expose a file-upload endpoint or attachment download authorization. Implement those through the host application's validated upload flow before accepting user files in production.

## Testing

```bash
composer install
composer validate --strict --no-check-publish
composer test
```

The PHPUnit suite uses Orchestra Testbench and SQLite in-memory. GitHub Actions runs PHP 8.3 against Laravel 12 and 13 dependency lines.

## Security notes

- Guest access tokens are returned once, stored as SHA-256 hashes and expire.
- Never authorize a guest by ticket number alone.
- Keep internal ticket notes out of customer-facing responses. Use `publicMessages()` for public message retrieval.
- Apply tenant scoping at the application boundary; a supplied tenant identifier is not trusted by itself.
- Add rate limiting, spam protection, CAPTCHA/email verification and attachment scanning before exposing public forms at scale.
- Protect agent operations with host-application authorization policies.

## Release

See `docs/RELEASE.md` for the suggested initial tag and release notes. No Git commit, tag, push or GitHub release has been created by this delivery.

## License

MIT. See `LICENSE`.

Assign an existing conversation to an agent from your protected admin workflow:

```php
use ItmoSoft\SupportCenter\Models\SupportConversation;
use ItmoSoft\SupportCenter\Services\SupportCenter;

app(SupportCenter::class)->assignConversation(
    SupportConversation::findOrFail($conversationId),
    $agent,
);
```


## Route middleware

The API route group applies the `route.middleware` list from `config/support-center.php`. The default is `['api']`. Host applications may append an optional customer-authentication middleware to associate authenticated customers while retaining guest access, for example `['api', 'storefront.optional-customer']`.

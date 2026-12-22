# Decisions

- Empty application workspace (only specification and source SQLite); no existing code or Git metadata to replace.
- Environment: Windows, PHP 8.5.10 CLI, Node 24.19, Composer 2.10.2; WAMP Apache and MySQL 9.1 running. Target SQL uses MySQL 8 compatible syntax.
- Application data in MySQL; source SQLite opened read-only. Root index.php remains front controller.
- Vue 3/TypeScript/Vite with route-level lazy modules; SSR public pages in PHP. No Node backend runtime.
- Use named SM-2 algorithm with documented formula, immutable events, optimistic version checks and idempotency; no claim to FSRS.
- No fake CEFR labels. Source dictionary may be incomplete or inaccurate. Unknown sense levels remain null.
- Google-only production login; test identities confined to CLI/test environment, never production HTTP backdoor.
- Provider secrets via maintained Defuse library; no home-grown cryptography. Credentials never sent to client.

- Continuation: offline answers never create official local mastery; original UUID/order/base version are preserved for server sync, with confirmed-prefix conflicts instead of automatic rebasing.
- Task-level A1–C2 starter units are separate from unknown sense CEFR. Specialist branches do not change general-path denominator.
- Paid-request UUID claims survive retries; failed/ambiguous work never auto-sends a second request. Replay results retain7days, cleared-history tombstones retain no response.
- Provider secrets require explicit permission in addition to admin role. Existing verified same Google subject can refresh identity email, while personal name/avatar/contact data stay user-owned.
- Sense audio mappings anchor to source+sense+accent; no guessed heteronym pronunciation or global audio reuse. Model budgets use operator-entered prices and conservative reservations distinct from actual provider usage.

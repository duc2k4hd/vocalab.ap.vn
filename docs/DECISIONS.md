# Decisions

- Empty application workspace (only specification and source SQLite); no existing code or Git metadata to replace.
- Environment: Windows, PHP 8.5.10 CLI, Node 24.19, Composer 2.10.2; WAMP Apache and MySQL 9.1 running. Target SQL uses MySQL 8 compatible syntax.
- Application data in MySQL; source SQLite opened read-only. Root index.php remains front controller.
- Vue 3/TypeScript/Vite with route-level lazy modules; SSR public pages in PHP. No Node backend runtime.
- Use named SM-2 algorithm with documented formula, immutable events, optimistic version checks and idempotency; no claim to FSRS.
- No fake CEFR labels. Source dictionary may be incomplete or inaccurate. Unknown sense levels remain null.
- Google-only production login; test identities confined to CLI/test environment, never production HTTP backdoor.
- Provider secrets via maintained Defuse library; no home-grown cryptography. Credentials never sent to client.

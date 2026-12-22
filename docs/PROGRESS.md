# Progress log

2026-12-22: Read all 749 lines of specification. Inspected workspace and runtimes. Found supplied docs/dictionary_en_vi.db and original loading.svg on the owner's local drive. Source upstream HEAD resolved to 68a5594836e6df8a3fab6eae5efda870ec8044f1. Inspecting source schema/license before importer implementation.

2026-12-22 implementation update:

- Full pinned source downloaded; supplied SQLite checksum exactly matches upstream. Imported 106,555 words / 160,139 definitions / 177,683 sense mappings and examples / 110,506 IPA entries. Raw hashes match all four tables; zero production-source quarantine/ignored rows. Source snapshot and license attribution preserved.
- CEFR-J 1.5 terms read; 7,799 headword/POS rows imported as reference only (23,690 sense references at initial measurement). Sense CEFR remains null, not a fake verified level.
- PHP MVC root front controller, MySQL migrations, thin controllers with ApplicationService/AdministrationService, typed learning services, Vue/TypeScript split routing, shared loader original SVG validated, local fonts licensed.
- Foundation v2: 6 published lessons / 148 steps; v1 retained as archived (110 old steps). Recognition, recall, listening, reorder, optional recording/writing feedback. SM-2 / versioned cards, unique immutable events, atomic quotas, lesson checkpoint/resume, daily new-sense cap, checkpoint challenge, mistake practice, notebook/collections/private notes.
- Google OIDC uses Google library with state/nonce/PKCE, subject identity and verified grant CLI; configuration was added externally to .env during work and preserved. Authorization redirect/negative callback tested. Positive Google consent/token callback remains live-gated.
- Seven-step onboarding, server-graded 6-question Foundation direction (not CEFR), multi-goal preferences, profile/avatar/contact verification, guided interactive sandbox, settings/notifications/privacy deletion.
- Real Guzzle 9router adapter plus Symfony EventSource streaming; bounded buffer/timeout/cancel, atomic request quotas/concurrency, JSON validators, draft generation/classification jobs, editorial publish. Fake-provider tests run in a separate temporary MySQL database, never main app configuration. No live 9router key/model supplied.
- Real Symfony Mailer/outbox/dedupe/unsubscribe/contact verification/reminders/weekly jobs. Development remains dry_run, no real bulk email. Azure Speech/TTS adapters, cache, actual audio decoding/duration/silence checks; no live Speech credentials or invented pronunciation scores.
- Public SSR landing/content/legal/credits, actual interactive preview, SVG scroll connector/chips, PWA cache/update/offline fallback. Private API/user data never in service-worker cache.
- Admin content, users/roles, source/classification/curriculum, generation, 9router, mail, audio, reports, audit/SEO/config APIs. More operational UI finishing/verification in progress.
- Verified actual HTTP blocking across PHP dev server 8080, isolated Apache 8081 and Nginx 8082 (30 checks). Initial background Nginx launch was auto-review rejected; managed foreground execution succeeded without escalation. Existing WAMP services/configuration were not replaced.
- Local Apache 50-user load run: warm p95 ~44ms lesson /42ms prefix search /163ms review, 650 successful requests. First Lighthouse mobile baseline: 100 categories, LCP ~902ms, CLS ~0.006, TBT0; not production/field INP.
- Backup restored successfully into a separate test DB; core counts matched and isolated DB removed. Later migrations require final fresh backup/restore rerun.
- Latest completed suites: domain23 pass; isolated import pipeline5 pass; provider contract14 pass; learning extended9 pass; browser18 pass at last stable run; advanced UI6 pass (synthetic Chromium microphone, actual MediaRecorder + server ffmpeg decoding, not a physical phone).

Current local tool servers: PHP dev :8080; dedicated Apache :8081; Nginx :8082 + php-cgi :9001; fake contract provider :20129. PHP CGI test helper uses PHP_FCGI_MAX_REQUESTS=0 after a default 500-request exit caused an observed test failure; production should use managed PHP-FPM. All test failures are retained as history, not counted as passes until rerun.

Next actions: finish small operational UI/config corrections, rerun all final checks after code freeze, generate DATA_AUDIT/TEST_REPORT/PERFORMANCE and precise requirement row statuses, update README/API/runbook, clean test accounts and temporary mutation helpers, create reproducible source handoff. No production/DNS publishing authorized. Missing live keys/services, unreviewed advanced curriculum content and real-device testing must remain explicit release gates.

## Final local handoff — 2026-12-22

- Foundation v5 now publishes 12 lessons / 296 steps / 40 senses and four checkpoints. Pronouns, numbers, time and objects added using explicit source sense mappings and bilingual editorial examples; prior lesson versions retained (42 total lesson versions). Full path executed successfully, no automatic CEFR claim.
- Fixed classifier determinism with internal-2 immutable source features; full rank1–177683 and null sense CEFR verified. Idiom POS filtering corrected, fuzzy cannot bypass learned/level filters. CEFR-J headword/POS references remain23,690; heuristic153,993.
- Manual curriculum version/draft/publish and dependent archive protection tested; export UI→queue→worker→real licensed ZIP verified. Maintenance blocks learner HTML/API and leaves admin/public recovery reachable. Storage-denied browser/theme tests passed; archived-progress display added.
- Lesson audio now tries configured cloud cache before browser fallback; expired regenerated audio metadata repaired. Real cloud success still unverified. Completed practice suppresses queued reminders; NullTransport can never claim sent when live flag is enabled.
- Final suites: domain23/23, import6/6, provider17/17, extended11/11, browser18/18, advanced6/6, operations UI3/3. Additional whole-path296 steps, concurrent same-card200/409, security30/30, ZIP export, load650 successful requests and fresh backup/restore all recorded in docs/TEST_REPORT.md and docs/evidence.
- Final observed local p95: warm lesson52.3ms / prefix search46.2ms / review110.4ms. Lighthouse simulated mobile LCP901ms, CLS0.0062, TBT0. Requested JS gzip: landing12,025bytes / app48,253bytes. No production/field INP claim.
- Fresh172,663,033-byte dump restored to isolated DB with seven count checks; test DB removed. CLI fixtures cleaned; one actual identity preserved without printing its data. Temporary source-mutation helper scripts removed. Original spec/dictionary and user-added .env Google settings preserved.
- DATA_AUDIT, TEST_REPORT, PERFORMANCE, REMAINING_WORK, updated checklist and all433 matrix rows now include evidence/scope. Matrix deliberately leaves combined or unverified obligations partial; not a percent-complete claim.
- Still open: live consent/providers/device/VPS checks and independently incomplete advanced curriculum, opt-in offline packs, full motion storyboard and advanced admin/topic/frequency tools. These requirements were not declared complete or removed.

Handoff package built by tools/package-source.php includes locked source, built assets, dictionary/licenses, reports and selected screenshots; excludes .env, private storage, installed dependencies and dumps. PHP development server can remain at127.0.0.1:8080; test-only helpers on8081/8082/9001/20129 are stopped after verification. No production deployment/DNS/bulk mail performed.

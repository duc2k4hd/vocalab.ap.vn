# VocaLab implementation

Source of truth: VocaLab_Master_Prompt.md, read in full on 2026-12-22.

- [x] A: PHP MVC/root front controller, MySQL migrations, full dictionary import/raw audit/attribution, classification/rank, queue/session/logging.
- [x] B local: design system, responsive shell, Google SDK flow/negative callback, profile/onboarding/placement/tour, policies and catalog.
- [ ] B acceptance: Google positive consent/token exchange live, physical device and complete manual accessibility review.
- [x] C core: 39 published starter lessons/962 steps/130 senses (30 general + 9 specialist); grading/session checkpoints, SM-2/idempotency/concurrency, dictionary/notebook/progress.
- [ ] C breadth: comprehensive independently reviewed CEFR/specialist course, licensed frequency and full-corpus topic/audio editorial coverage.
- [x] D core: real adapters, quota/jobs/fallbacks/admin/versioned manual drafts; provider contract/error tests, actual export queue/download, dry-run mail.
- [ ] D acceptance: live providers and operator acceptance of implemented budget/probes/templates/voice/runtime controls.
- [x] E core: public SSR/SEO, interactive preview, four-stage shared-word storyboard/reverse scroll/mobile/reduced-motion, shared original loader, PWA/update/offline packs and exact conflict-aware sync.
- [ ] E breadth: physical-device offline/PWA update checks and low-end phone motion profiling.
- [x] F local: domain/import/provider/browser/security/load/restore tests, screenshots, setup/deploy/runbook and reports.
- [ ] F acceptance: all specification rows, phone/VPS/TLS/provider release checks; see REMAINING_WORK.md.

Each phase is complete only with executable code and recorded verification. Missing providers block live integration checks, not independent work. No production deployment, DNS changes or bulk real email are authorized.

Checked entries describe tested local scope. Unchecked entries remain requirements; this handoff does not claim all 36 specification sections are accepted.

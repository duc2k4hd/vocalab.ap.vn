# API v1

Base `/api/v1`. Session cookie `vocalab_session`, HttpOnly, SameSite=Lax, Secure in production. GET `/session` gives current user (or null) and CSRF token; mutations send `X-CSRF-Token`. Never use client-supplied score/mastery/due time. Every response includes request_id (also X-Request-ID), data, meta, errors. Protected JSON responses use `private, no-store`.

```json
{"data":{"saved":true},"meta":{},"errors":[],"request_id":"..."}
```

Failure: data=null; errors=[{code,message,fields}]. Standard statuses: 400 malformed input/callback, 401 login required, 403 policy/CSRF, 404 absent/not-owned resource, 409 stale state, 410 expired verification link, 413 oversized request, 422 validation, 429 quota (Retry-After), 502/503/504 provider/config/network. Unknown error details are logged without raw credentials or user transcripts; response stays generic.

| Method / route | Request / behavior |
|---|---|
| GET /session | user, csrf, google_configured; no learning mutation |
| POST /logout | destroys session |
| GET/PATCH /profile | name, profile goals/interests, preferences timezone/theme/accent/minutes/new_limit/days/reminders/weekly/ai_consent |
| POST /profile/contact-email | email; queued verification, Google identity unchanged |
| POST /profile/avatar | multipart avatar, <=2MB JPEG/PNG/WebP and <=2048px; reencoded private image |
| GET /avatar | authenticated own image, binary WebP |
| POST /onboarding | step 1–7; saved draft, sequential validation; final accept_terms required |
| POST /tour | persists tour version only, no mastery |
| GET /dashboard | due count, next lesson, day activity, backlog policy, new-sense budget, actual streak |
| POST/GET /placement; POST /placement/answers | six-question Foundation orientation; session/version/event validation, no CEFR certification or mastery mutation |
| GET/POST /practice/mistakes | actual mistaken items; resumable practice session, no main-curriculum completion |
| GET /curriculum | published path with completion/lock status, version, prerequisite |
| POST /lessons/{id}/sessions | resumes existing in-progress session or starts one, prerequisites checked |
| POST /lessons/{id}/challenges | checkpoint-only challenge; passing can unlock next unit |
| GET /sessions/{uuid} | owns session; current prompt/payload, no accepted_answers before answering |
| POST /sessions/{uuid}/answers | event_id UUID, state_version, item_id, answer, latency_ms; atomic feedback + next session; exact retry idempotent |
| GET /reviews | <=20 due cards; recognition/recall/listening separated |
| POST /reviews/{id}/reveal | explicitly reveal answer for this session/card version |
| POST /reviews/{id} | event_id UUID, state_version, rating 1–4, latency_ms; stale version =>409 |
| GET /dictionary | q<=120, language=en/vi, pos, kind, saved=0/1, page>=1; 20 items, has_more; exact/prefix first, bounded fuzzy suggestion |
| GET /words/{id} | grouped meanings, source, examples, IPA region, related prefixes |
| GET/POST/DELETE /notebook | source_id + sense_id; private note/collection_id; add_review + skill optional, separate from lookup |
| GET/POST /collections | own collection list/create name |
| GET /progress | summary, last 60 active days, per-skill counts/recent events |
| GET /notifications; POST /notifications/{id}/read | ownership enforced |
| POST /reports | source_id, sense_id, category meaning/example/ipa/other, message |
| GET/POST/DELETE /tutor | personal history/chat/delete; explicit AI data consent, quota and server-only key |
| POST /writing-feedback | word + text<=500; rubric explanation, no deterministic score replacement |
| GET /capabilities | safe speech config/capability flags; never keys |
| POST /tts; GET /audio/{hash} | licensed/provider speech for published lesson text only; binary response through authenticated cache endpoint |
| POST /speaking | multipart audio<=5MB; real MIME, ffprobe/ffmpeg duration/audio checks; max30sec; local retention24h |
| GET/DELETE /speaking[/{uuid}] | own temporary recordings/delete |
| POST /speaking/{uuid}/assess | consent=true; send to configured Azure; actual provider results only |
| DELETE /account | confirmation="DELETE"; cascade private learning data and remove recordings |

Progress also returns archived_lessons/archived_cards; historical source/lesson progress is retained. Dictionary filters include learned=1 and level (headword reference only); fuzzy fallback does not bypass filters. POST `/admin/curriculum` creates a validated draft version from slug/title/objective/track/level/items; PATCH status is separate, published prerequisites and dependent archiving are checked.

Admin requires server policy for each call. Learner denied; editor can content, support can reports, admin can secrets/users/system. Endpoints: GET overview/users/dictionary/classification/curriculum/imports/ai/audio/mail/generation/reports/audit/settings/exports. PATCH users/{id}, classification, curriculum/{id}, imports, reports/{id}; POST overrides, ai, ai/test, mail, mail/test, audio, generation, generation/{id}/publish or retry, settings, exports. GET curriculum/{id}/preview is editorial-only and includes answer keys; never exposed as a learner question payload. Export download includes attribution and no personal notes.

Example answer: `{"event_id":"generated-uuid","state_version":0,"item_id":42,"answer":"hello","latency_ms":3000}`. Official result/interval/streak comes from server. On 409 reload session/card and display the conflict; do not silently submit a second event against changed state. On 401 sign in again and reopen the stored lesson; no auth token in localStorage. Aborted dictionary requests do not show error toasts and cannot replace newer results.

Continuation endpoints (same session auth/CSRF/error envelope):

| Endpoint | Contract |
|---|---|
| GET /specialist | Independent published specialist branches with prerequisites; never added to general path progress |
| GET/POST /offline/packs | Explicit consent=true + lesson_id; max3 active packs,7-day server lease; snapshot excludes answer keys |
| POST /offline/packs/{uuid}/sync | Ordered events with sequence,event_id,item_id,answer; returns confirmed prefix/session and explicit blocked conflict; exact replay uses original UUID/version |
| DELETE /offline/packs/{uuid} | Revoke owned lease; client deletion also removes IndexedDB/audio |
| POST /tutor, /tutor/stream, /writing-feedback | event_id UUID required; same user/event/input replays completed response without another paid call; changed input409; running/uncertain409; failed call replays its error. Deleted history leaves410 tombstones. A new UUID explicitly creates a new paid attempt. Responses kept7days, account deletion cascades. SSE replay emits completed text as one delta then done. |
| GET /admin/topics; POST /admin/topics; POST /admin/sense-topics | Content policy; source+sense+topic_ids; manual clear remains cleared on seed rerun |
| GET /admin/senses/{id} | Content policy, optional source_id; source word/POS/meaning/context for visual editor |
| POST /admin/ai/probe | Separate secrets permission; capability+model; actual chat/stream/JSON/embedding request, bounded quota; no audio inferred |
| POST /admin/ai/reprice | secrets; confirm=false dry-run, true apply known model prices to unpriced ledger; explicit conservative estimate for unknown usage |
| GET/POST /admin/runtime | System policy; bounded defaults, boolean AI/Speech/offline flags,1–24h audio retention, system TTS request/character caps |
| GET/POST /admin/audio/mapping | Content policy; GET sense_id/source_id. POST source_id,sense_id,accent,voice,spoken_text,ipa,review_note,approved boolean. Forced IPA only for exact source headword. |
| POST /admin/audio/prewarm | secrets; approved source+sense+accent; deduped version/day job, actual synthesis through bounded TTS cache |
| POST /sense-audio | Authenticated user; source_id+sense_id; accent from preferences; only approved mapping, no generic audio substitution |
| GET /admin/mail/templates; POST /admin/mail/templates/{kind} | secrets; seven purpose-scoped templates, required verification/unsubscribe variables, subject/header protections |
| POST /admin/mail/preview | secrets; kind+subject+body, escaped HTML/plain text, no email/token generated |
| POST /admin/mail/test | secrets; explicit recipient; live_enabled returned honestly; never claims delivery |
| POST /admin/mail/{id}/retry | secrets; failed/uncertain only, max3 redrive cycles; uncertain requires provider_checked=true |
| PATCH /admin/reports/{id} | Reports policy; status+reply, transactional notification and deduped support outbox |

Role admin alone cannot access provider keys: permissions.secrets must also be true, granted by a trusted admin or the operator CLI. Runtime disabling new offline downloads leaves existing sync/deletion available. AI/Speech feature flags reject new paid work before provider contact.

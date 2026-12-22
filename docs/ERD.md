# Data model

```mermaid
erDiagram
 users ||--o{ study_sessions : owns
 users ||--o{ review_cards : learns
 users ||--o{ saved_words : saves
 users ||--o{ daily_activity : completes
 users ||--o{ email_outbox : receives
 users ||--o{ tutor_messages : owns
 users ||--o{ speaking_attempts : owns
 users ||--o{ personal_collections : owns
 users ||--o{ learned_senses : encounters
 dictionary_sources ||--o{ words : versions
 dictionary_sources ||--o{ definitions : versions
 words ||--o{ word_senses : has
 definitions ||--o{ word_senses : maps
 words ||--o{ pronunciations : has
 word_senses ||--o| sense_classifications : classifies
 word_senses ||--o| dictionary_overrides : overrides
 word_senses ||--o{ lesson_items : teaches
 word_senses ||--o{ review_cards : schedules
 lessons ||--o{ lesson_items : contains
 lessons ||--o{ study_sessions : versions
 study_sessions ||--o{ exercise_attempts : records
 review_cards ||--o{ review_events : records
 personal_collections ||--o{ saved_words : groups
```

Dictionary foreign keys are composite source_id + external ID so source versions remain independently readable. word_definitions IDs are preserved as sense IDs; shared definitions never collapse different word mappings. IPA region/raw source are preserved independently. Application identities are users.google_sub (unique), never an email merge. Role is explicit; no first-user elevation.

Versioned lesson content is separate from per-user session and completion. Attempt event UUID and session/item uniqueness prevent duplicate score. Card version protects concurrent review state. All due/event timestamps are UTC; daily_activity stores the chosen IANA timezone/day. No raw binary audio in DB; private paths have validated server-generated names.

User foreign keys cascade sensitive learning data on deletion. Dictionary/editorial source content is independent. Audit identities can be nulled while retaining operational changes without tokens/secrets. Outbox dedupe is user + kind + period. Jobs use dedupe_key; stale/ambiguous sends never automatically become a claimed delivery.

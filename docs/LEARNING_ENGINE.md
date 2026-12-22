# Learning engine

Scheduler: **SM-2, implementation version sm2-1**, not FSRS. Based on the documented SuperMemo SM-2 algorithm (https://www.super-memory.com/english/ol/sm2.htm).

User ratings 1/2/3/4 map to quality 1/3/4/5 (forgot/hard/good/easy). Failed quality <3 resets only the card's successful repetition count and gives a one-day interval; lapse count increments. Successful intervals: first 1 day, second 6 days, then round(previous interval × previous ease). New ease = max(1.3, old ease + 0.1 − (5−q) × (0.08 + (5−q) × 0.02)). Intervals clamped to [1,3650] days. This is a day-based scheduler; not a minute-level relearning model.

Cards are unique on user + source version + sense ID + skill (recognition/recall/listening). New attempts create due cards, not claimed mastery. Lookup creates no card. Cards with repetitions=0 are learning/needs review; due means needs review; repetitions>=3 and interval>=21 days is the product's “stable” label, not a calibrated retention percentage. Difficulty heuristic never implies CEFR.

Transactions lock a session/card row, validate state_version, write immutable attempt/review event with unique event UUID, and update state atomically. Exact retry returns previous result. A different event with stale state returns 409; the client must reload rather than silently replay out of order. A flashcard rating requires the same authenticated session to reveal the answer first. GET does not mutate progress. Reviews are capped at 20 per response.

The server clock decides due times and UTC event timestamps. Daily activity uses an IANA timezone; timezone switches are limited to once per 24 hours. Daily lessons increment once via unique user/lesson completion. Reopening completed content does not add a completion. Intro steps acknowledge reading and are not mastery. Checkpoints require >=70%; regular lessons can complete after attempts so learners can revisit errors without being trapped. Published lesson content is immutable by convention; new content must receive a new lesson version.

The original dictionary contains generated examples/IPA and known questionable mappings. Foundation uses explicit inspected source sense IDs and separately authored example sentences. Remaining meanings have a reproducible internal heuristic rank, null CEFR, and unverified status. They are searchable but not automatically published as thousands of lessons.

Current published Foundation v5 has 12 lessons, 296 steps and 40 distinct senses, including four checkpoints. A completed mistake-practice/checkpoint session counts as actual daily activity for streak even if it does not grant main lesson completion. New-sense budget is enforced atomically before an attempt; recognition/recall/listening cards remain distinct. Due cards cannot be reviewed early to farm intervals. The UI shows archived lesson/source progress separately and retains its review schedule.

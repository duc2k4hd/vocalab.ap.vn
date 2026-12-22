# Kết quả kiểm thử

Bàn giao 22/12/2026. Windows, PHP 8.5.10, Composer 2.10.2, Node 24.19, MySQL 9.1. Đợt continuation: browser/advanced/operations/offline/new-controls chạy PHP dev8080; load/race/Lighthouse Apache 8081; security chạy cả dev8080/Apache 8081/Nginx 8082 + php-cgi 9001. Server test có config riêng, không thay WAMP hiện có. Import/provider fixtures tạo và xóa DB MySQL riêng.

Origin/base và timestamp thực nằm trong từng artifact; không coi một lần chạy cũ là xác minh thay đổi mới. Test identities tạo bằng CLI; không có endpoint HTTP login giả, không phải Google consent live.

| Lệnh | Kết quả | Thời điểm artifact UTC | Bằng chứng |
|---|---|---|---|
| php tests/content.php | 6/6 PASS | 2026-12-22T16:42:29.137Z | [JSON](evidence/content-results.json) |
| php tests/offline.php | 8/8 PASS | 2026-12-22T16:39:39.719Z | [JSON](evidence/offline-results.json) |
| node tests/offline-ui.mjs | 8/8 PASS | 2026-12-22T16:50:01.808Z | [JSON](evidence/offline-ui-results.json) |
| node tests/motion-ui.mjs | 3/3 PASS | 2026-12-22T16:50:51.753Z | [JSON](evidence/motion-ui-results.json) |
| php tests/ai-budget.php | 8/8 PASS | 2026-12-22T16:59:03.473Z | [JSON](evidence/ai-budget-results.json) |
| php tests/mail-operations.php | 8/8 PASS | 2026-12-22T16:37:30.458Z | [JSON](evidence/mail-operations-results.json) |
| php tests/auth-identity.php | 3/3 PASS | 2026-12-22T16:39:33.363Z | [JSON](evidence/auth-identity-results.json) |
| php tests/paid-requests.php | 6/6 PASS | 2026-12-22T17:00:25.431Z | [JSON](evidence/paid-request-results.json) |
| php tests/sense-audio.php | 7/7 PASS | 2026-12-22T16:38:35.474Z | [JSON](evidence/sense-audio-results.json) |
| php tests/runtime.php | 4/4 PASS | 2026-12-22T16:39:04.703Z | [JSON](evidence/runtime-results.json) |
| node tests/new-controls-ui.mjs | 3/3 PASS | 2026-12-22T16:50:37.869Z | [JSON](evidence/new-controls-ui-results.json) |
| php tests/domain.php | 23/23 PASS | 2026-12-22T17:00:46.812Z | [JSON](evidence/domain-results.json) |
| php tests/import-pipeline.php | 6/6 PASS | 2026-12-22T14:22:17.305Z | [JSON](evidence/import-pipeline-results.json) |
| php tests/providers.php | 17/17 PASS | 2026-12-22T16:59:56.496Z | [JSON](evidence/provider-results.json) |
| php tests/learning-extended.php | 11/11 PASS | 2026-12-22T17:00:32.980Z | [JSON](evidence/learning-extended-results.json) |
| node tests/browser.mjs | 18/18 PASS | 2026-12-22T16:49:58.582Z | [JSON](evidence/browser-results.json) |
| node tests/advanced-ui.mjs | 6/6 PASS | 2026-12-22T16:10:51.568Z | [JSON](evidence/advanced-ui-results.json) |
| node tests/operations-ui.mjs | 6/6 PASS | 2026-12-22T16:50:45.189Z | [JSON](evidence/operations-ui-results.json) |

Kiểm tra bổ sung:

- php tests/curriculum-path.php: đủ39 bài/962 bước, đáp án biên tập100%, prerequisite/checkpoint/completion và tách specialist khỏi main path. Allowance200 nghĩa chỉ đặt cho fixture để chạy toàn path một lượt. [JSON](evidence/curriculum-path-results.json).
- php tests/race-setup.php → node tests/race.mjs → cleanup: hai session thật cùng user/card;200/409, retry không ghi đôi, ôn trước hạn409. [JSON](evidence/race-results.json).
- node tests/security.mjs:30/30 HTTP checks,403 cho env/git/storage/vendor/docs/PHP/source và executable canary trong assets trên ba server. Canary được xóa. [JSON](evidence/http-security-results.json).
- node tests/export.mjs: UI enqueue → worker → tải ZIP thật 10.161.307 bytes, đủ 4 bảng/2license/manifest, không có bảng người học. [JSON](evidence/export-results.json).
- php tools/backup-test.php: dump mới sau cleanup, restore DB riêng, đối chiếu mọi bảng kể cả các bảng migration mới; DB restore đã xóa. Tài khoản thử được dọn, danh tính Google thật được giữ. [JSON](evidence/restore-results.json). Không đưa dump/APP_KEY vào gói source.
- Composer validate/check-platform-reqs/audit: hợp lệ/tương thích, không advisory; validate còn cảnh báo chưa chọn license phần mềm. npm audit:0 vulnerabilities. PHP lint, vue-tsc/Vite build pass. Không đồng nghĩa kiểm toán bảo mật toàn diện.
- Load 650 requests/50 users, Lighthouse và JS budget: [PERFORMANCE](PERFORMANCE.md).

Domain suite: audit/idempotent import/Unicode/IPA/heteronym, SRS/lapse/timezone/DST, grading/retry/stale/ownership, profile/role/CSRF, allowlist/encryption, outbox/unsubscribe. Import suite: ID0/checkpoint/quarantine/raw/override/version rollback, classifier ổn định dù kind đổi, bảo vệ approved. Extended: daily cap/mistakes/challenge/placement/contact purpose token/roles/manual draft/version/filter/accepted variants/IDOR/deletion. Provider:401/429/500/timeout/JSON/empty/SSE cut, quota, audio decoder thật, null mail không báo sent, expiry cache và suppress reminder.

UI Chromium: onboarding F5→lesson→review→dictionary/notebook/settings/admin;320/360/390/430/768/1024/1440 light/dark; Firefox/WebKit smoke. Axe 0 violation trên landing/dashboard/dictionary/settings của đợt đó. SW không cache API riêng tư, có offline fallback. Advanced dùng micro Chromium giả lập nhưng MediaRecorder/upload/ffmpeg là thật; không phải phone test. Operations kiểm tra storage bị chặn, public theme, maintenance recovery và UI lưu draft thật.

Đã soát trực quan today-light390, landing-dark390, recorder390 và landing trước đó. Ảnh dark ban đầu chụp giữa transition: chụp lại sau 500ms, computed colors đúng dark. FullPage screenshot khi đã cuộn có thể đưa skip link vào ảnh; DOM thực có top−100px, không phủ UI bình thường. Bản chọn lọc: [screenshots](screenshots/); toàn bộ ảnh/axe: output/playwright.

Các lỗi test đã sửa trước đợt PASS tương ứng: php-cgi thoát sau 500 requests (helper dùng PHP_FCGI_MAX_REQUESTS=0), timing selector/MediaRecorder flags, cleanup fixture FK/session, export test chờ sai thông báo. Không nới threshold để báo xanh. Hai ca cache-expiry/reminder thêm sau browser; đã chạy provider suite riêng cho thay đổi server này.

**Chưa nghiệm thu:** Google positive consent/token callback; AI/Azure/SMTP live; điện thoại/keyboard/screen reader thật; TLS/VPS production và [phần chưa đủ](REMAINING_WORK.md). Không ghi PASS cho các mục đó. Offline đã qua kiểm thử local; curriculum là các unit khởi đầu, còn độ bao phủ và thẩm định sư phạm.

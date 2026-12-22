# Kết quả kiểm thử

Bàn giao 22/12/2026. Windows, PHP 8.5.10, Composer 2.10.2, Node 24.19, MySQL 9.1. Core/advanced browser chạy Nginx 8082 + php-cgi 9001; load/race/Lighthouse Apache 8081; security kiểm tra thêm PHP dev8080. Server test có config riêng, không thay WAMP hiện có. Import/provider fixtures tạo và xóa DB MySQL riêng.

Browser JSON còn nhãn chung “PHP dev server”; origin thực của đợt 14:19Z là VOCALAB_TEST_URL=http://127.0.0.1:8082. Test identities tạo bằng CLI; không có endpoint HTTP login giả, không phải Google consent live.

| Lệnh | Kết quả | Thời điểm artifact UTC | Bằng chứng |
|---|---|---|---|
| php tests/domain.php | 23/23 PASS | 2026-12-22T14:16:56.520Z | [JSON](evidence/domain-results.json) |
| php tests/import-pipeline.php | 6/6 PASS | 2026-12-22T14:22:17.305Z | [JSON](evidence/import-pipeline-results.json) |
| php tests/providers.php | 17/17 PASS | 2026-12-22T14:27:26.928Z | [JSON](evidence/provider-results.json) |
| php tests/learning-extended.php | 11/11 PASS | 2026-12-22T14:18:31.713Z | [JSON](evidence/learning-extended-results.json) |
| node tests/browser.mjs | 18/18 PASS | 2026-12-22T14:19:46.043Z | [JSON](evidence/browser-results.json) |
| node tests/advanced-ui.mjs | 6/6 PASS | 2026-12-22T14:19:54.418Z | [JSON](evidence/advanced-ui-results.json) |
| node tests/operations-ui.mjs | 3/3 PASS | 2026-12-22T14:21:04.191Z | [JSON](evidence/operations-ui-results.json) |

Kiểm tra bổ sung:

- php tests/curriculum-path.php: đủ 12 bài/296 bước, đáp án biên tập100%, prerequisite/checkpoint/completion. Allowance 50 nghĩa chỉ đặt cho fixture để chạy toàn path một lượt. [JSON](evidence/curriculum-path-results.json).
- php tests/race-setup.php → node tests/race.mjs → cleanup: hai session thật cùng user/card;200/409, retry không ghi đôi, ôn trước hạn409. [JSON](evidence/race-results.json).
- node tests/security.mjs:30/30 HTTP checks,403 cho env/git/storage/vendor/docs/PHP/source và executable canary trong assets trên ba server. Canary được xóa. [JSON](evidence/http-security-results.json).
- node tests/export.mjs: UI enqueue → worker → tải ZIP thật 10.161.307 bytes, đủ 4 bảng/2license/manifest, không có bảng người học. [JSON](evidence/export-results.json).
- php tools/backup-test.php: dump 172.663.033 bytes, restore DB riêng, đối chiếu 7 bảng gồm 42 lesson versions; DB restore đã xóa. Tài khoản thử được dọn, danh tính Google thật được giữ. [JSON](evidence/restore-results.json). Không đưa dump/APP_KEY vào gói source.
- Composer validate/check-platform-reqs/audit: hợp lệ/tương thích, không advisory; validate còn cảnh báo chưa chọn license phần mềm. npm audit:0 vulnerabilities. PHP lint, vue-tsc/Vite build pass. Không đồng nghĩa kiểm toán bảo mật toàn diện.
- Load 650 requests/50 users, Lighthouse và JS budget: [PERFORMANCE](PERFORMANCE.md).

Domain suite: audit/idempotent import/Unicode/IPA/heteronym, SRS/lapse/timezone/DST, grading/retry/stale/ownership, profile/role/CSRF, allowlist/encryption, outbox/unsubscribe. Import suite: ID0/checkpoint/quarantine/raw/override/version rollback, classifier ổn định dù kind đổi, bảo vệ approved. Extended: daily cap/mistakes/challenge/placement/contact purpose token/roles/manual draft/version/filter/accepted variants/IDOR/deletion. Provider:401/429/500/timeout/JSON/empty/SSE cut, quota, audio decoder thật, null mail không báo sent, expiry cache và suppress reminder.

UI Chromium: onboarding F5→lesson→review→dictionary/notebook/settings/admin;320/360/390/430/768/1024/1440 light/dark; Firefox/WebKit smoke. Axe 0 violation trên landing/dashboard/dictionary/settings của đợt đó. SW không cache API riêng tư, có offline fallback. Advanced dùng micro Chromium giả lập nhưng MediaRecorder/upload/ffmpeg là thật; không phải phone test. Operations kiểm tra storage bị chặn, public theme, maintenance recovery và UI lưu draft thật.

Đã soát trực quan today-light390, landing-dark390, recorder390 và landing trước đó. Ảnh dark ban đầu chụp giữa transition: chụp lại sau 500ms, computed colors đúng dark. FullPage screenshot khi đã cuộn có thể đưa skip link vào ảnh; DOM thực có top−100px, không phủ UI bình thường. Bản chọn lọc: [screenshots](screenshots/); toàn bộ ảnh/axe: output/playwright.

Các lỗi test đã sửa trước đợt PASS tương ứng: php-cgi thoát sau 500 requests (helper dùng PHP_FCGI_MAX_REQUESTS=0), timing selector/MediaRecorder flags, cleanup fixture FK/session, export test chờ sai thông báo. Không nới threshold để báo xanh. Hai ca cache-expiry/reminder thêm sau browser; đã chạy provider suite riêng cho thay đổi server này.

**Chưa nghiệm thu:** Google positive consent/token callback; AI/Azure/SMTP live; điện thoại/keyboard/screen reader thật; TLS/VPS production và [phần chưa đủ](REMAINING_WORK.md). Không ghi PASS cho các mục đó. Gói offline và curriculum nâng cao vẫn còn mở.

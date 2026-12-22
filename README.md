# VocaLab

Webapp/PWA học tiếng Anh cho người Việt, PHP MVC + MySQL + Vue 3/TypeScript. `index.php` nằm ở **thư mục gốc**. Không có Node backend. Dữ liệu học, lịch ôn và sổ tay được lưu thật trong MySQL.

Ứng dụng đã có toàn bộ từ điển, 39 bài có version (30 phổ thông và 9 chuyên ngành), gói offline opt-in, bài nhận diện/gõ/nghe/sắp xếp câu, luyện nói/viết tùy chọn, SM-2, onboarding, guided sandbox, sổ tay, hồ sơ, Google OIDC, admin và outbox. Các adapter AI/Azure/SMTP cần cấu hình thật để kiểm tra live. Xem [báo cáo kiểm thử](docs/TEST_REPORT.md), [ma trận yêu cầu](docs/REQUIREMENTS_MATRIX.md) và [tiến độ](docs/PROGRESS.md) để biết giới hạn chính xác; không coi mọi dòng đặc tả đã nghiệm thu chỉ vì có mã nguồn.

## Cài từ môi trường sạch

PHP 8.3+ (đã thử CLI 8.5.10), Composer 2, Node 22.12+ hoặc 24, MySQL 8+, Apache 2.4/mod_rewrite hoặc Nginx + PHP-FPM. Extensions: PDO/pdo_mysql, pdo_sqlite (CLI import), intl, mbstring, curl, openssl, fileinfo, gd, zip, dom. `ffmpeg` và `ffprobe` trong PATH để xác minh/chuyển đổi bản ghi. Storage cần quyền ghi cho PHP/worker; không dùng chmod 777.

```powershell
composer install --no-interaction
npm.cmd ci
Copy-Item .env.example .env
php tools/local-setup.php
```

Điền DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD trong `.env`. `tools/local-setup.php` chỉ sinh APP_KEY khi đang trống, không in key. Khi có `.env` sẵn, giữ nguyên cấu hình đó.

```powershell
php bin/console db:create
php bin/console migrate
php bin/console dictionary:download
php bin/console dictionary:inspect
php bin/console dictionary:import
php bin/console dictionary:audit
php bin/console dictionary:activate
php bin/console vocabulary:classify
php bin/console vocabulary:profile-import
php bin/console curriculum:build
npm.cmd run build
php -S 127.0.0.1:8080 index.php
```

Mở http://127.0.0.1:8080/. Không dùng `php -S ...` thiếu router `index.php`, vì có thể làm lộ file riêng khi document root là gốc repo. Dev server chỉ để phát triển; triển khai thật dùng cấu hình [Apache](.htaccess) hoặc [Nginx](deploy/nginx.conf).

## Đăng nhập và tài khoản quản trị

Trong Google Cloud, tạo OAuth Web Client, bật consent screen, chỉ dùng scopes `openid email profile`. Cấu hình `.env` với GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET và GOOGLE_REDIRECT_URI. Production redirect: `https://vocalab.ap.vn/auth/google/callback`; local dùng URI local đã đăng ký. Không đưa secret vào Vite env.

```powershell
php bin/console user:grant verified-email@example.com admin
php bin/console user:permission verified-email@example.com secrets on
```

Lệnh chỉ tìm danh tính có email đã xác minh; không mặc định người dùng đầu tiên thành admin. Có thể dùng Google subject thay email. Roles: learner, support, editor, admin; quản lý API key cần quyền secrets cấp riêng, không tự có khi được gán admin.

URL chính: `/`, `/login`, `/app`, `/app/onboarding`, `/app/path`, `/app/specialist`, `/app/downloads`, `/app/practice/sounds`, `/app/lesson/:id`, `/app/review`, `/app/dictionary`, `/app/words/:id`, `/app/notebook`, `/app/practice/listening`, `/app/practice/speaking`, `/app/ai-tutor`, `/app/progress`, `/app/settings`, `/app/tour`, `/admin`, `/admin/catalog`.

## Worker, AI, âm thanh, email

```powershell
php bin/console queue:work --once
php bin/console queue:work
php bin/console schedule:run
```

Worker xử lý một vòng tối đa 100 job rồi thoát. Dùng systemd timer trong `deploy/` để poll/restart; cron gọi scheduler mỗi phút. Scheduler có file lock. Lỗi gửi SMTP không được coi là delivered/read. Crash trong lúc gửi chuyển `uncertain`, cần kiểm tra provider trước khi gửi lại.

9router: admin nhập Base URL/model/key; host phải có trong AI_ALLOWED_HOSTS. URL local tài liệu upstream hiện dùng `http://localhost:20128/v1`. `localhost` là máy/network chạy PHP, không phải điện thoại người học. Không có key/model thì AI báo chưa cấu hình, học/ôn không phụ thuộc AI. Capability chưa thử vẫn ghi chưa kiểm tra.

Azure Speech: cấu hình region/key tại admin Âm thanh hoặc SPEECH_PROVIDER=azure/SPEECH_REGION/SPEECH_KEY. Chỉ hiện điểm từ response đánh giá thật. Ghi âm/nghe lại và browser TTS vẫn hoạt động khi chưa có provider. Trình duyệt có thể không có giọng UK/US; ứng dụng báo giọng thực tế. HTTPS cần cho microphone ngoài localhost.

Email mặc định `MAIL_LIVE_ENABLED=false`: worker ghi `.eml` vào storage/private, trạng thái `dry_run`, **không gửi thư thật**. Để gửi thật, cấu hình SMTP DSN, sender và bật cờ live sau khi kiểm tra với địa chỉ admin; không gửi hàng loạt. Xem hướng dẫn DNS/provider trong [runbook](docs/RUNBOOK.md).

## Kiểm thử tái lập

```powershell
php tests/domain.php
php tests/auth-identity.php
php tests/runtime.php
php tests/offline.php
node tests/provider-server.mjs
```

Giữ fake provider riêng ở terminal thử nghiệm, rồi:

```powershell
php tests/providers.php
php tests/ai-budget.php
php tests/paid-requests.php
php tests/mail-operations.php
php tests/sense-audio.php
php tests/content.php
php tests/curriculum-path.php
php tests/import-pipeline.php
php tests/learning-extended.php
php tests/curriculum-path.php
npx.cmd playwright install chromium firefox webkit
node tests/browser.mjs
node tests/advanced-ui.mjs
node tests/operations-ui.mjs
node tests/export.mjs
```

`tests/browser.mjs` tạo tài khoản thử bằng CLI và session server thật; **không phải đã thử đăng nhập Google live**. Không có endpoint login giả trong HTTP. Tests từ chối APP_ENV=production. Chọn origin khác bằng `VOCALAB_TEST_URL`; ảnh/axe report ở `output/playwright`, JSON kết quả ở `storage`. Test microphone thật trên iPhone/Android vẫn cần thiết bị.

Load test dùng 50 tài khoản riêng, chạy trên origin local đã cấu hình:

```powershell
php tests/load-setup.php
node tests/load.mjs
php tests/load-setup.php cleanup
node tests/lighthouse.mjs
```

Không chạy load test trên production. Xem [PERFORMANCE](docs/PERFORMANCE.md) để biết phần cứng, dataset và số đo.

## Dữ liệu và vận hành

Nguồn pinned, checksum, số lượng và hạn chế chất lượng ở [DATA_AUDIT](docs/DATA_AUDIT.md). LICENSE/ATTRIBUTION gốc ở `docs/licenses`; `/credits` có ghi công. `dictionary:export` xuất dữ liệu công khai kèm giấy phép, không xuất hồ sơ/ghi chú người học.

Phiên bản nguồn mới: `dictionary:download --version=<40-char-SHA>`, inspect/import/audit cùng cờ, diff rồi `dictionary:activate <SHA>`. Giữ raw, source version và nội dung cũ; review lịch sử không bị xóa. Không thay file nguồn/đáp án của lesson đã xuất bản tại chỗ; tạo lesson version mới.

Backup: cấu hình MYSQLDUMP_BIN/MYSQL_BIN nếu không ở PATH. `php bin/console backup:create`, rồi `php bin/console backup:restore-test <path-trong-storage/backups>`. Restore test chỉ tạo/xóa DB riêng với prefix được kiểm tra, không ghi đè DB ứng dụng. Sao lưu APP_KEY ngoài DB để đọc được cấu hình đã mã hóa.

Chưa publish production hoặc thay DNS. Các kiểm tra live cần tài khoản Google xác nhận, 9router key/model, Azure Speech và SMTP/DNS. File loading.svg gốc đã được tích hợp và kiểm tra SVG an toàn.

## Trạng thái bàn giao ngày 22/12/2026

MySQL hiện có 106.555 mục từ / 177.683 nghĩa. Chương trình công bố có 39 bài / 962 bước / 130 nghĩa: Foundation v5 cùng phần mở rộng phổ thông và 9 bài chuyên ngành; các phiên bản trước được giữ. Toàn bộ nghĩa có rank nội bộ, CEFR sense vẫn NULL. Không coi toàn bộ từ điển là bộ bài A1–C2 đã được biên tập.

Đọc [phần chưa nghiệm thu](docs/REMAINING_WORK.md), [checklist](docs/IMPLEMENTATION_PLAN.md), [ma trận 433 yêu cầu](docs/REQUIREMENTS_MATRIX.md). Gói offline, visual editor/clone, chủ đề, AI budget/probes, mail templates, audio mapping và shared-word motion đã có kiểm thử local. Độ bao phủ nội dung, thẩm định sư phạm, dữ liệu tần suất có phép và thiết bị thật vẫn còn mở. Không tuyên bố hoàn thành toàn bộ đặc tả.

Các script UI bổ sung dùng mặc định Nginx local :8082; để chạy cùng PHP dev :8080, đặt `$env:VOCALAB_TEST_URL='http://127.0.0.1:8080'` trước toàn bộ nhóm UI. Chạy `advanced-ui.mjs` ngay sau `browser.mjs` vì nó tiếp tục trạng thái bài do test trước tạo. `export.mjs` chạy worker ở môi trường local với mail dry-run. Race/load/security/Lighthouse cần các server local như mô tả trong TEST_REPORT; sửa origin/config test theo máy, không chạy lên production.

Sau kiểm thử: `php tests/cleanup.php` chỉ dọn những Google subject có prefix test được kiểm tra; không xóa danh tính Google thật. Test sessions/exports/dump nằm trong storage riêng, không được publish. Dùng `php tools/package-source.php` tạo source ZIP có allowlist, không chứa .env, vendor/node_modules, storage, logs hoặc DB dump; giữ lockfiles, assets đã build, bản từ điển gốc và giấy phép. Tài liệu/bằng chứng chọn lọc nằm trong docs.

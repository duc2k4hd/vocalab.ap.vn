import fs from 'node:fs';
const read=name=>JSON.parse(fs.readFileSync('storage/'+name,'utf8'));
fs.mkdirSync('docs/evidence',{recursive:true});
const names=["content-results.json","offline-results.json","offline-ui-results.json","motion-ui-results.json","ai-budget-results.json","mail-operations-results.json","auth-identity-results.json","paid-request-results.json","sense-audio-results.json","runtime-results.json","new-controls-ui-results.json",'domain-results.json','import-pipeline-results.json','provider-results.json','learning-extended-results.json','browser-results.json','advanced-ui-results.json','operations-ui-results.json','curriculum-path-results.json','race-results.json','http-security-results.json','export-results.json','load-results.json','bundle-results.json','restore-results.json','lighthouse-summary.json','report-snapshot.json'];
for(const name of names)fs.copyFileSync('storage/'+name,'docs/evidence/'+name);
fs.copyFileSync('storage/imports/source/audit.json','docs/evidence/dictionary-audit.json');
const rows=[];
for(const [name,command] of [["content-results.json","php tests/content.php"],["offline-results.json","php tests/offline.php"],["offline-ui-results.json","node tests/offline-ui.mjs"],["motion-ui-results.json","node tests/motion-ui.mjs"],["ai-budget-results.json","php tests/ai-budget.php"],["mail-operations-results.json","php tests/mail-operations.php"],["auth-identity-results.json","php tests/auth-identity.php"],["paid-request-results.json","php tests/paid-requests.php"],["sense-audio-results.json","php tests/sense-audio.php"],["runtime-results.json","php tests/runtime.php"],["new-controls-ui-results.json","node tests/new-controls-ui.mjs"],['domain-results.json','php tests/domain.php'],['import-pipeline-results.json','php tests/import-pipeline.php'],['provider-results.json','php tests/providers.php'],['learning-extended-results.json','php tests/learning-extended.php'],['browser-results.json','node tests/browser.mjs'],['advanced-ui-results.json','node tests/advanced-ui.mjs'],['operations-ui-results.json','node tests/operations-ui.mjs']]){
 const raw=read(name),cases=Array.isArray(raw)?raw:raw.results;
 if(cases.some(c=>c.status!=='pass'))throw Error('Unresolved failures: '+name);
 rows.push(`| ${command} | ${cases.length}/${cases.length} PASS | ${fs.statSync('storage/'+name).mtime.toISOString()} | [JSON](evidence/${name}) |`);
}
const load=read('load-results.json'),lh=read('lighthouse-summary.json'),bundle=read('bundle-results.json'),restore=read('restore-results.json');
if(!restore.restored||!restore.isolated_database_removed)throw Error('Restore not verified');
fs.writeFileSync('docs/PERFORMANCE.md',`# Hiệu năng đã đo

Đo ${load.timestamp}, local Windows, ${load.cpu.trim()}, ${load.logical_cpus} luồng logic, ${load.memory_gib.toFixed(1)} GiB RAM, Apache2.4/64threads, PHP8.5.10, MySQL9.1, loopback. Dataset106.555 mục từ/177.683 nghĩa. Không phải cấu hình VPS nhỏ hoặc cam kết năng lực production. Các suite DB riêng có thể chạy đồng thời một phần; đây là số đo quan sát local, không phải benchmark môi trường sạch.

| API | Requests | Users đồng thời | p50 ms | p95 ms | Lỗi |
|---|---:|---:|---:|---:|---:|
${load.scenarios.map(s=>`| ${s.name} | ${s.requests} | ${s.concurrency} | ${s.p50_ms.toFixed(1)} | ${s.p95_ms.toFixed(1)} | ${s.failures} |`).join('\n')}

650 requests với50 cookie sessions riêng. First là vòng đầu của tiến trình, DB/OS cache chưa xóa, không phải cold disk. Warm là5 vòng tiếp theo. Chạy php tests/load-setup.php → node tests/load.mjs → php tests/load-setup.php cleanup. [JSON](evidence/load-results.json).

Lighthouse ${lh.timestamp}, local Apache, Chromium mobile390×844, simulated throttling mặc định: ${Object.entries(lh.scores).map(([k,v])=>k+' '+Math.round(v*100)).join(', ')}. LCP ${lh.LCP_ms.toFixed(0)}ms; CLS ${lh.CLS.toFixed(4)}; TBT ${lh.TBT_ms}ms. Chạy node tests/lighthouse.mjs; [summary](evidence/lighthouse-summary.json), raw output/playwright/lighthouse-mobile.json. Chưa có field INP/CrUX hoặc đo mạng di động/animation trên điện thoại yếu thật.

JS thực sự request với context mới, SW bị chặn; body từng file gzip lại bằng Node mặc định, Content-Encoding thực cũng ghi lại:

| Trang | JS requests | Tổng gzip | Budget |
|---|---:|---:|---:|
${bundle.results.map(r=>`| ${r.path} | ${r.assets.length} | ${r.gzip_bytes} bytes | ${r.budget_bytes} bytes |`).join('\n')}

Chạy node tests/bundle.mjs; [chi tiết](evidence/bundle-results.json). Route lazy split; không đưa SQLite/toàn bộ dictionary vào frontend. Độ trễ provider AI/Speech không gộp vào API nội bộ. Gzip tính lại từ body JS đã request bằng Node; Content-Encoding theo từng origin được lưu trong JSON. Cần đo lại TLS/compression/CDN production.
`);
fs.writeFileSync('docs/TEST_REPORT.md',`# Kết quả kiểm thử

Bàn giao22/12/2026. Windows, PHP8.5.10, Composer2.10.2, Node24.19, MySQL9.1. Đợt continuation: browser/advanced/operations/offline/new-controls chạy PHP dev8080; load/race/Lighthouse Apache8081; security chạy cả dev8080/Apache8081/Nginx8082 + php-cgi9001. Server test có config riêng, không thay WAMP hiện có. Import/provider fixtures tạo và xóa DB MySQL riêng.

Origin/base và timestamp thực nằm trong từng artifact; không coi một lần chạy cũ là xác minh thay đổi mới. Test identities tạo bằng CLI; không có endpoint HTTP login giả, không phải Google consent live.

| Lệnh | Kết quả | Thời điểm artifact UTC | Bằng chứng |
|---|---|---|---|
${rows.join('\n')}

Kiểm tra bổ sung:

- php tests/curriculum-path.php: đủ39 bài/962 bước, đáp án biên tập100%, prerequisite/checkpoint/completion và tách specialist khỏi main path. Allowance200 nghĩa chỉ đặt cho fixture để chạy toàn path một lượt. [JSON](evidence/curriculum-path-results.json).
- php tests/race-setup.php → node tests/race.mjs → cleanup: hai session thật cùng user/card;200/409, retry không ghi đôi, ôn trước hạn409. [JSON](evidence/race-results.json).
- node tests/security.mjs:30/30 HTTP checks,403 cho env/git/storage/vendor/docs/PHP/source và executable canary trong assets trên ba server. Canary được xóa. [JSON](evidence/http-security-results.json).
- node tests/export.mjs: UI enqueue → worker → tải ZIP thật10.161.307bytes, đủ4 bảng/2license/manifest, không có bảng người học. [JSON](evidence/export-results.json).
- php tools/backup-test.php: dump mới sau cleanup, restore DB riêng, đối chiếu mọi bảng kể cả các bảng migration mới; DB restore đã xóa. Tài khoản thử được dọn, danh tính Google thật được giữ. [JSON](evidence/restore-results.json). Không đưa dump/APP_KEY vào gói source.
- Composer validate/check-platform-reqs/audit: hợp lệ/tương thích, không advisory; validate còn cảnh báo chưa chọn license phần mềm. npm audit:0 vulnerabilities. PHP lint, vue-tsc/Vite build pass. Không đồng nghĩa kiểm toán bảo mật toàn diện.
- Load650 requests/50users, Lighthouse và JS budget: [PERFORMANCE](PERFORMANCE.md).

Domain suite: audit/idempotent import/Unicode/IPA/heteronym, SRS/lapse/timezone/DST, grading/retry/stale/ownership, profile/role/CSRF, allowlist/encryption, outbox/unsubscribe. Import suite: ID0/checkpoint/quarantine/raw/override/version rollback, classifier ổn định dù kind đổi, bảo vệ approved. Extended: daily cap/mistakes/challenge/placement/contact purpose token/roles/manual draft/version/filter/accepted variants/IDOR/deletion. Provider:401/429/500/timeout/JSON/empty/SSE cut, quota, audio decoder thật, null mail không báo sent, expiry cache và suppress reminder.

UI Chromium: onboarding F5→lesson→review→dictionary/notebook/settings/admin;320/360/390/430/768/1024/1440 light/dark; Firefox/WebKit smoke. Axe0violation trên landing/dashboard/dictionary/settings của đợt đó. SW không cache API riêng tư, có offline fallback. Advanced dùng micro Chromium giả lập nhưng MediaRecorder/upload/ffmpeg là thật; không phải phone test. Operations kiểm tra storage bị chặn, public theme, maintenance recovery và UI lưu draft thật.

Đã soát trực quan today-light390, landing-dark390, recorder390 và landing trước đó. Ảnh dark ban đầu chụp giữa transition: chụp lại sau500ms, computed colors đúng dark. FullPage screenshot khi đã cuộn có thể đưa skip link vào ảnh; DOM thực có top−100px, không phủ UI bình thường. Bản chọn lọc: [screenshots](screenshots/); toàn bộ ảnh/axe: output/playwright.

Các lỗi test đã sửa trước đợt PASS tương ứng: php-cgi thoát sau500requests (helper dùng PHP_FCGI_MAX_REQUESTS=0), timing selector/MediaRecorder flags, cleanup fixture FK/session, export test chờ sai thông báo. Không nới threshold để báo xanh. Hai ca cache-expiry/reminder thêm sau browser; đã chạy provider suite riêng cho thay đổi server này.

**Chưa nghiệm thu:** Google positive consent/token callback; AI/Azure/SMTP live; điện thoại/keyboard/screen reader thật; TLS/VPS production và [phần chưa đủ](REMAINING_WORK.md). Không ghi PASS cho các mục đó. Offline đã qua kiểm thử local; curriculum là các unit khởi đầu, còn độ bao phủ và thẩm định sư phạm.
`);
for(const path of ['docs/TEST_REPORT.md','docs/PERFORMANCE.md']){
 let text=fs.readFileSync(path,'utf8').replace(/(PHP|Composer|Node|MySQL|Nginx|Apache|php-cgi|Dataset)(?=\d)/g,'$1 ').replace(/(\d)(bytes|requests|users|threads|violation|cookie)/g,'$1 $2');
 for(const [from,to] of [['Bàn giao22','Bàn giao 22'],['đợt14','đợt 14'],['đủ12','đủ 12'],['allowance50','allowance 50'],['Allowance50','Allowance 50'],['thật10','thật 10'],['đủ4','đủ 4'],['dump172','dump 172'],['chiếu7','chiếu 7'],['gồm42','gồm 42'],['Load650','Load 650'],['Axe0','Axe 0'],['sau500','sau 500'],['Với50','Với 50'],['với50','với 50'],['là5','là 5'],['mobile390','mobile 390']])text=text.replaceAll(from,to);
 fs.writeFileSync(path,text);
}
console.log('Evidence and reports generated.');

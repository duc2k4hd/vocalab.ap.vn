# PROMPT TRIỂN KHAI VOCALAB

Sao chép toàn bộ nội dung từ “BẮT ĐẦU PROMPT” đến hết để giao cho AI lập trình có quyền truy cập dự án, terminal và trình duyệt kiểm thử. Đây là đặc tả triển khai, không phải báo cáo một ứng dụng đã được xây dựng.

---

# BẮT ĐẦU PROMPT

Bạn là kỹ sư full-stack PHP, kiến trúc sư sản phẩm giáo dục và nhà thiết kế giao diện mobile. Hãy trực tiếp xây dựng sản phẩm VocaLab hoàn chỉnh theo đặc tả dưới đây. Cần code hoạt động, dữ liệu thật, luồng học nhất quán, giao diện đẹp và kiểm thử có bằng chứng. Không dừng ở bản kế hoạch hoặc giao diện minh họa. Không dùng dữ liệu giả để tuyên bố tích hợp đã thành công.

## 1. Sản phẩm, thương hiệu và nguyên tắc

- Tên: **VocaLab**. Domain production: **https://vocalab.ap.vn**.
- Người dùng chính: người Việt học tiếng Anh từ mất gốc đến nâng cao.
- Giao diện mặc định tiếng Việt; nội dung học song ngữ Anh–Việt; mọi URL dùng tiếng Anh có nghĩa, không có `.php` trong URL.
- Backend PHP MVC; `index.php` nằm ngay thư mục gốc của dự án, không chuyển vào `public/`.
- Trải nghiệm như ứng dụng điện thoại: SPA, có PWA cài ra màn hình chính, điều hướng nhanh, duy trì trạng thái và thao tác một tay. Đây là webapp/PWA, không gọi nó là ứng dụng native iOS/Android đã biên dịch.
- Trang `/` là landing page SEO có nội dung HTML sẵn từ server; khu vực học và admin dùng SPA. Không hy sinh SEO bằng một trang HTML trống đợi JavaScript.
- Ba ưu tiên theo thứ tự: tính đúng của việc học và dữ liệu → tốc độ, dễ thao tác → hình ảnh và chuyển động.
- Thiết kế ít màu, chỉn chu, ít card, không lạm dụng gradient, kính mờ, bóng đổ, emoji hoặc các khối dashboard giống mẫu AI.
- Mọi nút đang hiển thị phải có chức năng thực tế, trạng thái tải, lỗi và cách khôi phục. Không dựng các tính năng giả chỉ để đủ màn hình.
- Có thể dùng thư viện chuyên dụng được duy trì, có giấy phép phù hợp. Không tự viết lại OAuth, thuật toán mật mã hoặc parser phức tạp.
- Chi phí AI/TTS/email phải đo được, giới hạn được và không làm mất khả năng học cơ bản khi dịch vụ ngoài gián đoạn.

## 2. Cách bắt đầu và làm việc

1. Đọc AGENTS.md, kiểm tra cấu trúc repo, PHP/extensions, Composer, Node, DB, webserver và các thay đổi hiện có. Giữ lại công việc của người dùng.
2. Nếu có dự án sẵn, tiếp tục trên dự án đó; không xóa, tạo lại hoặc thay toàn bộ framework mà không cần thiết.
3. Tạo `docs/IMPLEMENTATION_PLAN.md`, `docs/REQUIREMENTS_MATRIX.md`, `docs/DECISIONS.md` và `docs/PROGRESS.md`. Ma trận phải nối từng yêu cầu với file/module, bài kiểm thử và trạng thái.
4. Nêu ngắn gọn các giả định môi trường, sau đó triển khai ngay các phần không bị phụ thuộc. Chỉ hỏi khi thực sự thiếu quyết định không thể suy luận.
5. Thiếu API key không phải lý do ngừng toàn bộ dự án: xây adapter thật, màn hình cấu hình, chẩn đoán kết nối và chạy các phần độc lập. Đánh dấu rõ phần chưa kiểm tra live; không giả thành công.
6. Chia thành các giai đoạn có tiêu chí hoàn thành; mỗi giai đoạn phải có code, kiểm thử và cập nhật trạng thái. Không âm thầm thu hẹp yêu cầu thành một demo MVP.
7. Lưu quyết định, lệnh đã chạy, lỗi còn lại và bước kế tiếp để tiếp tục được khi hết context. Không coi hết context là lý do kết thúc dự án.

## 3. Nghiên cứu giao diện trước khi thiết kế

Tham khảo giao diện và luồng công khai của các sản phẩm sau, không sao chép logo, nội dung, minh họa hoặc thương hiệu:

- Duolingo: lộ trình có thứ tự, bài ngắn, ôn tập tích hợp vào quá trình học.
- Busuu: chọn mục tiêu, kế hoạch học, tình huống giao tiếp và onboarding.
- Anki: thao tác ôn thẻ nhanh, đánh giá mức nhớ, dữ liệu ôn minh bạch.
- Linear: mật độ thông tin, typography, chuyển động tiết chế và phản hồi thao tác.

Nguồn tham khảo ban đầu:
- https://blog.duolingo.com/new-duolingo-home-screen-design/
- https://www.busuu.com/en/mobile
- https://apps.ankiweb.net/
- https://linear.app/

Mở trang công khai và xem hình/luồng thực tế nếu có công cụ trình duyệt. Tạo `docs/DESIGN_REFERENCES.md`: đã xem URL nào, quan sát được gì, áp dụng điều gì, điểm nào không áp dụng. Nếu không xem được thì ghi rõ, không nói đã kiểm tra giao diện live. Thiết kế VocaLab riêng, hiện đại và trưởng thành, không biến thành bản sao Duolingo.

## 4. Kiến trúc và công nghệ

- PHP 8.3+ hoặc phiên bản ổn định tương thích môi trường thực tế. Composer PSR-4, typed properties, strict types ở lớp nghiệp vụ.
- MVC rõ ràng: Controller nhận request/validate/authorize; Service xử lý nghiệp vụ; Repository/Model truy cập dữ liệu; View render HTML. Không nhét SQL, OAuth hoặc logic học vào template.
- MySQL 8 cho dữ liệu ứng dụng. SQLite chỉ đọc để nhập dữ liệu nguồn. PDO prepared statements hoặc ORM/query builder đáng tin cậy.
- Frontend đề xuất Vue 3 + TypeScript + Vue Router + Pinia + Vite; PHP vẫn là backend MVC và render landing page. Không chuyển backend sang Node, Next.js hoặc một backend khác.
- CSS dùng design tokens; có thể dùng Tailwind nếu phù hợp, nhưng không tạo UI mặc định giống thư viện. SVG icon đồng nhất, không tải cả bộ icon khi chỉ dùng ít icon.
- Queue mặc định có driver database để chạy được trên VPS nhỏ; Redis là lựa chọn nâng cấp. CLI worker riêng, cron cho scheduler. Không chạy tác vụ nhập toàn bộ từ điển trong HTTP request.
- Email dùng Symfony Mailer hoặc thư viện tương đương có duy trì. HTTP client dùng thư viện đáng tin cậy.
- Front controller duy nhất cho request động là `/index.php`; asset tĩnh được webserver phục vụ trực tiếp.
- `.env` chứa secrets/môi trường, `.env.example` có mô tả nhưng không có secret thật; `APP_DEBUG=false` ở production.
- Migrations, seeds tối thiểu, CLI commands, API versioning `/api/v1`, log có request ID, xử lý exception tập trung.

Cấu trúc định hướng, có thể bổ sung nhưng giữ `index.php` ở root:

```text
index.php
.htaccess
composer.json
composer.lock
package.json
package-lock.json
vite.config.ts
.env.example
app/
  Controllers/
  Models/
  Repositories/
  Services/
  DTOs/
  Policies/
  Middleware/
  Jobs/
  Console/
  Views/
bootstrap/
config/
routes/
database/
  migrations/
  seeds/
resources/
  js/
  css/
  views/
assets/
  build/
  images/
  loaders/loading.svg
storage/
  imports/
  private/
  cache/
  logs/
  exports/
bin/console
tests/
docs/
```

Do document root chính là root dự án, phải có cấu hình Nginx và Apache chặn truy cập `.env`, `.git`, vendor, node_modules, storage, app, config, routes, database, tests, docs, source maps riêng tư và mọi file nguồn không được xuất bản. Chỉ cho thực thi PHP tại `index.php`; không cho chạy PHP trong thư mục upload hoặc truy cập trực tiếp PHP khác. Tắt directory listing. Kiểm thử việc chặn này bằng HTTP thật, không chỉ thêm `.htaccess` rồi coi đã xong trên Nginx.

## 5. Lấy toàn bộ dữ liệu từ điển

Nguồn chính được chọn:
**https://github.com/skypediacode/english-vietnamese-dictionary**

Đọc README, schema, LICENSE và ATTRIBUTION của phiên bản thực tế trước khi viết importer. Tệp chính: `docs/dictionary_en_vi.db`. Không giả định số lượng cố định; repo hiện công bố hơn 106 nghìn mục từ nhưng phải đo lại từ file tải thực tế.

Yêu cầu pipeline:

1. Tải dữ liệu về server bằng CLI từ nguồn đã xác minh, pin commit SHA để tái lập. Ghi nguồn, commit, ngày tải, kích thước và checksum kiểm tra toàn vẹn.
2. Đọc DB nguồn ở chế độ chỉ đọc; không chạy script hoặc executable từ repo nếu không cần. Kiểm tra integrity/schema, số lượng bảng, quan hệ và encoding.
3. Nhập **toàn bộ mục từ, nghĩa, từ loại, phiên âm, vùng giọng, câu ví dụ và quan hệ liên kết** có trong nguồn. Không chỉ lấy 1.000 hoặc 5.000 từ rồi tuyên bố đã lấy toàn bộ.
4. Giữ bản raw bất biến và bản chuẩn hóa riêng. Lưu external ID + source version để truy xuất và cập nhật.
5. Chuẩn hóa Unicode, khoảng trắng, dấu câu và nhãn từ loại, nhưng không xóa dấu tiếng Việt, tên riêng, dấu nối hoặc làm hỏng IPA. Có cột hiển thị nguyên bản và khóa tìm kiếm riêng.
6. Không gộp các từ khác nhau chỉ vì đều chuyển về lowercase. Không gộp khác từ loại hoặc khác nghĩa tùy tiện. Định nghĩa trùng giữa nhiều từ vẫn phải giữ đúng mapping.
7. Phân biệt headword, phrase, phrasal verb, idiom, abbreviation, proper noun, technical term và inflection khi có căn cứ.
8. Chunk/batch, checkpoint, retry, progress, pause/resume, hủy an toàn. Chạy lại không sinh bản sao. Hỏng một batch phải có báo cáo và khả năng tiếp tục.
9. Import phiên bản mới vào staging, đối chiếu diff rồi chuyển active; không làm mất progress hoặc ID học của người dùng. Override biên tập được lưu riêng và giữ lại khi cập nhật nguồn.
10. Số mục từ nguồn phải khớp số imported + quarantined + ignored có lý do rõ. Đối chiếu riêng số nghĩa, IPA, ví dụ và liên kết; không chỉ kiểm tra bảng words.
11. Mục từ lỗi được cách ly để admin xử lý, không biến mất âm thầm. Bộ từ điển vẫn giữ khả năng tra toàn bộ phần dữ liệu hợp lệ.
12. Tạo `docs/DATA_AUDIT.md`, ghi số lượng thực tế và các lỗi phát hiện. Không hứa toàn bộ bản dịch chính xác chỉ vì có trong GitHub.

Tạo CLI tương đương:
`dictionary:download`, `dictionary:inspect`, `dictionary:import`, `dictionary:audit`, `dictionary:diff`, `dictionary:activate`.

## 6. Giấy phép và nguồn gốc dữ liệu

- Giữ attribution của nguồn gốc theo LICENSE/ATTRIBUTION thực tế; không suy ra mọi nguồn đều được tự do sử dụng chỉ vì repo public.
- Tạo `/credits` có nguồn, phiên bản và giấy phép dữ liệu, cùng thông tin dữ liệu đã được VocaLab chỉnh sửa nếu có.
- Nếu tạo dữ liệu phái sinh thuộc CC BY-SA 4.0, bảo toàn nghĩa vụ ghi công/chia sẻ tương ứng cho dữ liệu đó. Phân biệt giấy phép dữ liệu với giấy phép phần mềm do mình viết.
- Xuất kèm thông tin giấy phép khi admin export bộ dữ liệu chia sẻ. Không đưa dữ liệu cá nhân vào gói dữ liệu mở.
- Nguồn CEFR/tần suất/audio bổ sung phải kiểm tra điều kiện riêng. Không tự cào Oxford/Cambridge hoặc lấy audio thương mại vì thấy có link công khai.
- Nếu nguồn bổ sung chưa rõ quyền, vẫn triển khai importer tùy chọn nhưng không phát hành kèm dữ liệu chưa có căn cứ sử dụng.

## 7. Phân độ khó từ cơ bản đến nâng cao

Không tồn tại một thứ tự khó tuyệt đối áp dụng giống nhau cho mọi người. Cần tạo thứ tự học có căn cứ, lặp lại được, giải thích được; không xếp theo A–Z hoặc chỉ độ dài từ.

### 7.1 Đơn vị phân loại

- Phân theo **từ + từ loại + nghĩa** khi dữ liệu đủ. Ví dụ `book` danh từ “quyển sách” và động từ “đặt chỗ” có thể nằm ở bài khác nhau; `bank` bờ sông và ngân hàng không dùng chung một thẻ nghĩa mơ hồ.
- Mỗi nghĩa có `cefr_level` nullable, `level_source`, `confidence`, `classification_method`, `difficulty_score`, `review_status`, `classifier_version`, `classified_at`, `reason`.
- Nếu danh sách nguồn chỉ gán level cho headword + POS thì ghi độ chi tiết đó; không biến mức headword thành mức sense đã được kiểm chứng.
- Từ chuyên ngành/hiếm/cổ không mặc định là C2. C2 là mức năng lực, không phải thùng chứa mọi từ khó.

### 7.2 Thứ tự căn cứ

1. Danh sách CEFR có nguồn và giấy phép dùng được. Nguồn để xem xét: https://github.com/openlanguageprofiles/olp-en-cefrj. Đọc điều kiện của từng file, không chỉ LICENSE cấp repo.
2. Tần suất sử dụng từ một nguồn được phép dùng, có version; phân biệt spoken và written nếu nguồn có.
3. Mức cụ thể/trừu tượng, mức chuyên ngành, độ phổ biến của nghĩa, dạng cụm, hình thái và yêu cầu ngữ pháp.
4. AI 9router bổ sung cho khoảng thiếu, trả JSON có confidence và lý do; gắn nhãn **ước lượng**, đưa confidence thấp vào hàng chờ duyệt.
5. Nếu chưa có AI/key hoặc đủ căn cứ, gán điểm heuristic minh bạch và trạng thái chưa xác minh; `cefr_level=null` vẫn được xếp vào thứ tự ước lượng nội bộ. Không tạo nhãn CEFR giả.

### 7.3 Thứ tự sản phẩm

- Foundation: chào hỏi, đại từ, số, ngày giờ, gia đình, đồ vật, động từ và câu rất cơ bản. Đây là tầng sản phẩm trước A1, không tự gọi là chứng chỉ CEFR.
- Các tầng tham khảo: A1 → A2 → B1 → B2 → C1 → C2.
- Nhánh chuyên ngành: công việc, kinh doanh, công nghệ, kỹ thuật, học thuật… tách khỏi luồng phổ thông, vẫn có điểm khó nội bộ.
- Toàn bộ dữ liệu có trạng thái phân loại và vị trí xếp hạng ước lượng, kể cả mục chưa xác minh; kho học chính chỉ dùng các nghĩa có chất lượng đủ tốt.
- Trong mỗi tầng, ưu tiên hữu dụng/tần suất, sau đó tiên quyết chủ đề/cấu trúc, cuối cùng mới mức khó phụ. Dùng stable ID làm tie-breaker để import lại không đảo bài ngẫu nhiên.
- Các thông số trọng số lưu version; có kiểm thử với tập từ mẫu do người biên tập kiểm tra. Không gọi một công thức tự nghĩ là chuẩn CEFR.
- Admin xem coverage: tổng số nghĩa, số có nguồn CEFR, số AI ước lượng, heuristic, chưa duyệt, quarantined. Không báo “đã phân loại chính xác 100%”.
- Batch AI phải resume, không gửi cả 100.000 từ trong một prompt. Có dry-run dự toán tokens/chi phí, hạn mức ngày/tháng, dừng khi hết ngân sách và lưu tiến độ.
- Tạo CLI `vocabulary:classify`, `vocabulary:rank`, `curriculum:build`, có `--dry-run`, `--resume` và giới hạn batch.

## 8. Thiết kế lộ trình học có hệ thống

- Cấu trúc: Track → Level → Unit → Lesson → Learning objective → Exercise.
- Mỗi bài ngắn khoảng 5–10 phút, mặc định 5–8 nghĩa mới, có thể điều chỉnh theo năng lực và mục tiêu thời gian. Không nhồi hàng chục nghĩa vào một bài.
- Bài học liên kết từ vựng, cụm từ và mẫu câu. Không xây một ứng dụng chỉ lật từ và dịch.
- Khái niệm hoặc bài có prerequisites; hoàn thành checkpoint để mở unit tiếp theo. Có bài kiểm tra vượt cấp phù hợp và khả năng xem lại bài cũ.
- Từ điển được tra tự do, nhưng tra một từ không tự ghi nhận đã học/đã nhớ. Bài tự chọn tách khỏi tiến độ chương trình chính.
- Khóa unit mới không được khóa mất chức năng ôn những gì đã học.
- Checkpoint dùng nhận diện nghĩa, chủ động nhớ lại và dùng trong ngữ cảnh, không chỉ trắc nghiệm đoán.
- Điểm bài, mastery và level có định nghĩa rõ. Không tuyên bố người dùng đạt C1 chỉ vì học hết danh sách từ.
- Có version chương trình; chỉnh lại lesson không xóa tiến độ cũ hoặc tự nâng progress sai.

## 9. Kế hoạch mỗi ngày và thuật toán ôn

- Mỗi người có mục tiêu 5/10/15/20 phút hoặc tùy chọn hợp lý, số nghĩa mới tối đa/ngày, lịch nhắc, timezone và accent UK/US.
- Dashboard trả lời rõ “Hôm nay học gì?” bằng một CTA chính. Luồng mặc định: ôn đến hạn → bài mới vừa sức → luyện lỗi còn yếu → tổng kết.
- Khi backlog lớn, giảm đề xuất từ mới và chia ôn thành phiên nhỏ. Cho xem lý do, không ép xử lý hàng trăm thẻ một lần.
- Dùng SRS có triển khai/phiên bản kiểm chứng được; ưu tiên thư viện FSRS PHP được duy trì nếu tương thích môi trường. Nếu dùng SM-2 thì ghi đúng tên và công thức. Không viết lịch ngẫu nhiên rồi gọi FSRS.
- Chốt thuật toán trong `docs/LEARNING_ENGINE.md`: trạng thái, rating, công thức hoặc thư viện, giới hạn interval, cách xử lý lapse và các tham số.
- Thẻ phân biệt chiều nhớ và kỹ năng khi cần: Anh→Việt, Việt→Anh, nghe→hiểu. Điểm cao ở nhận diện không tự động thành chủ động dùng được từ.
- Lưu review events bất biến cùng state hiện tại: reviewed_at UTC, rating, latency hợp lý, skill, scheduler version, interval trước/sau. Không lưu chỉ một cột “đã nhớ”.
- Rating “Quên / Khó / Nhớ / Rất dễ” chỉ xuất hiện sau khi người dùng đã thử nhớ và xem đáp án trong chế độ flashcard.
- Không đánh trượt vì dùng nút nghe lại. Hint có thể ảnh hưởng mastery theo quy tắc công khai, không phạt ngầm.
- Mục trả lời trùng vì double tap/retry chỉ được ghi một lần bằng idempotency key và transaction.
- Bài đang học được checkpoint; mất mạng/F5/đăng nhập lại có thể tiếp tục đúng bước đã lưu.
- Đồng hồ client không quyết định lịch ôn hoặc streak; server là nguồn sự thật. Deadline lưu UTC, ngày học dựa trên timezone đã chọn; thay timezone có quy tắc chống đếm đôi.
- Streak dựa trên hoàn thành hoạt động thực tế, không chỉ mở app. Không xóa toàn bộ mastery nếu bỏ học vài ngày.
- Có các trạng thái “đang làm quen / đang học / cần ôn / nhớ ổn định”; mô tả điều kiện cụ thể, không dùng số phần trăm chính xác giả.

## 10. Google OAuth 2.0 / OpenID Connect

- Dùng Google Identity Services hoặc thư viện OAuth/OIDC đáng tin cậy theo tài liệu chính thức. Flow web phù hợp, ưu tiên Authorization Code trên server với state, nonce và PKCE khi thư viện hỗ trợ.
- Scope mặc định `openid email profile`. Nhận `sub`, tên, avatar, email/email_verified và locale khi Google trả về. Không hứa lấy số điện thoại, ngày sinh, giới tính, danh bạ hoặc “toàn bộ thông tin” từ ba scope này.
- Khóa danh tính ngoài là provider + `sub`; email không phải ID bền vững. Không tự gộp tài khoản chỉ vì trùng email chưa kiểm chứng.
- Xác minh token bằng thư viện: issuer, audience, expiry, nonce và chữ ký theo cơ chế chuẩn; không tự xây mật mã. Chống replay callback và open redirect.
- Callback production: `https://vocalab.ap.vn/auth/google/callback`; cấu hình callback local riêng, không hard-code localhost vào production.
- Tạo session server-side, cookie Secure/HttpOnly/SameSite phù hợp, regenerate session ID sau đăng nhập, logout hủy session. Không lưu token vào localStorage.
- Nếu không cần truy cập Google về sau, không xin refresh token hoặc giữ access token lâu dài.
- Người dùng hủy đăng nhập, lỗi callback hoặc token hết hạn có thông báo tiếng Việt dễ hiểu và nút thử lại.
- Lần đăng nhập sau không ghi đè các trường hồ sơ người dùng đã tự sửa bằng thông tin Google.

## 11. Hoàn thiện hồ sơ lần đầu

Sau Google login đầu tiên, chuyển sang onboarding theo từng bước, có tiến độ và lưu nháp:

1. **Thông tin của bạn**: điền sẵn tên và ảnh Google, cho đổi tên hiển thị/ảnh. Email Google hiển thị như tài khoản đăng nhập; email liên hệ có thể khác và phải xác minh khi thay đổi.
2. **Mục tiêu**: mất gốc, giao tiếp, công việc, du lịch, học thuật; cho chọn nhiều nhưng có một mục tiêu chính.
3. **Điểm xuất phát**: mới bắt đầu hoặc kiểm tra ngắn. Có thể bỏ qua test để bắt đầu Foundation.
4. **Nhịp học**: phút/ngày, ngày trong tuần, giờ nhắc, timezone, accent.
5. **Tùy chọn bổ sung**: nghề nghiệp/lĩnh vực quan tâm, ghi chú, năm sinh hoặc nhóm tuổi nếu thật sự cần; không bắt nhập thông tin không phục vụ học tập.
6. **Làm quen nghe và nói**: thử loa trước, chỉ xin micro khi nhấn thử ghi âm; có lựa chọn “Để sau”.
7. **Kế hoạch đầu tiên**: hiển thị bài hôm nay, thời gian dự kiến và cách ôn. Không hứa thời hạn thành thạo chắc chắn.

Phân biệt điều khoản bắt buộc với email nhắc học/marketing tùy chọn. Có thể chỉnh các tùy chọn trong Settings. Không bắt người dùng lặp lại toàn bộ onboarding sau lần đăng nhập sau. Đồng bộ giữa thiết bị.

## 12. Hướng dẫn tương tác trong app

Xây guided tour chuyên nghiệp bằng spotlight + tooltip neo vào đúng phần tử. Có thể dùng thư viện phù hợp; chỉ tải tour khi cần.

- Tour đầu gồm: nút “Bắt đầu hôm nay”, vị trí “Ôn đến hạn”, nghe mẫu, thử trả lời, giải thích đáp án, thử nói và nơi xem tiến độ.
- Mỗi tooltip chỉ một hành động, 1–2 câu ngắn, có “Tiếp”, “Quay lại”, “Bỏ qua”, bước hiện tại. Cho xem lại ở Trợ giúp.
- Có các bước yêu cầu thao tác thật trên bài sandbox; không ghi điểm, không tiêu lượt AI lớn hoặc làm thay đổi lịch ôn thật.
- Chờ target xuất hiện trong SPA, cập nhật khi resize/scroll/bottom sheet mở; không phủ sai vị trí khi route chưa tải.
- Không che CTA quan trọng bằng tooltip trên màn hình nhỏ. Có biến thể bottom sheet thay tooltip nếu không đủ chỗ.
- Hỗ trợ bàn phím, focus trap đúng, Escape, screen reader; kết thúc trả focus hợp lý. Không tự phát âm thanh ngoài mong đợi.
- Lưu `tour_version`/bước đã xong, không hiện lại toàn bộ mỗi lần F5. Tính năng mới có micro-tour riêng.
- Hướng dẫn nghe: giọng chuẩn, phát chậm, phát lại. Hướng dẫn nói: khoảng cách mic, môi trường yên, nghe mẫu rồi thử lại. Không chê người học hoặc dùng điểm số thiếu căn cứ.

## 13. Màn hình và điều hướng

### 13.1 Route công khai

- `/`: landing page.
- `/features`, `/how-it-works`, `/learning-method`, `/help`: trang giới thiệu/hỗ trợ có nội dung thật.
- `/privacy`, `/terms`, `/credits`: chính sách, điều khoản và nguồn.
- `/login`, `/auth/google`, `/auth/google/callback`, `/logout`: xác thực; logout là mutation cần phương thức phù hợp/CSRF.
- `/unsubscribe/...`: quản lý đăng ký email bằng token đúng mục đích; không dùng cùng token đăng nhập.

### 13.2 Route ứng dụng

- `/app`: hôm nay.
- `/app/onboarding`: hoàn thiện hồ sơ và mục tiêu.
- `/app/path`: lộ trình, bài hiện tại và unit.
- `/app/lesson/:id`: học bài.
- `/app/review`: ôn đến hạn.
- `/app/dictionary`: tìm và lọc toàn bộ từ điển.
- `/app/words/:id`: chi tiết từ/nghĩa.
- `/app/notebook`: từ đã lưu, ghi chú, bộ từ cá nhân.
- `/app/practice/listening`, `/app/practice/speaking`: luyện kỹ năng theo trình độ.
- `/app/ai-tutor`: trợ giảng theo ngữ cảnh học.
- `/app/progress`: tiến độ.
- `/app/profile`, `/app/settings`, `/app/notifications`, `/app/help`: cá nhân và hỗ trợ.

Có route guard phía client để UX, nhưng mọi quyền phải được kiểm tra lại ở server. ID route thuộc người khác phải bị từ chối.

### 13.3 Khung ứng dụng

- Mobile: top bar gọn, bottom navigation tối đa 5 mục: Hôm nay / Lộ trình / Ôn tập / Từ điển / Cá nhân. Hiển thị badge ôn đúng số lượng, không đếm mọi bài tập con như thẻ riêng.
- Desktop: sidebar hẹp, nội dung rộng hợp lý, panel phụ chỉ khi giúp việc học. Không kéo dài một flashcard thành hàng ngang quá rộng.
- Màn học dùng chế độ tập trung, bottom nav có thể ẩn để chừa chỗ cho thao tác chính. Có thoát và lưu tiến độ rõ.
- Header và sticky CTA không che nội dung khi bàn phím ảo bật. Dùng `dvh`, safe-area-inset và scroll container có chủ đích.
- Back/forward/F5/deep link hoạt động đúng, không ném về home hoặc lỗi 404.

## 14. Chi tiết màn hình “Hôm nay”

- Lời chào tên ngắn; thông tin hữu ích ngay dưới, không dành nửa màn hình cho lời chào.
- Một CTA chính lớn: “Tiếp tục học” hoặc “Ôn N từ đến hạn”, kèm thời gian dự kiến.
- Hiển thị hôm nay đã học bao nhiêu phút, bao nhiêu nghĩa mới và còn bao nhiêu ôn; không biến thành lưới 10 card số liệu.
- Dải kế hoạch nhỏ: Ôn tập → Bài mới → Luyện lỗi. Cho biết phần hiện tại và có thể tiếp tục.
- Quick actions: “Ôn 5 phút”, “Nghe”, “Luyện nói”, “Từ đã lưu”. Không để 15 nút bằng nhau tranh chú ý.
- Khi chưa có dữ liệu: CTA bắt đầu bài đầu, tour và giải thích đơn giản.
- Khi hoàn thành ngày: tổng kết ngắn, nút ôn tự chọn và ngày học tiếp theo; không ép học thêm vô hạn.
- Khi backlog lớn hoặc bỏ học: lời nhắc nhẹ và kế hoạch quay lại, không dùng thông báo gây xấu hổ.

## 15. Bài học và các dạng bài

Mỗi lesson có mục tiêu, nội dung có version, số bước rõ và trạng thái `not_started / in_progress / completed`. Session và attempt tách nhau.

Một vòng học mẫu:
1. Giới thiệu nghĩa mới bằng từ, IPA, từ loại, một nghĩa chính và một câu gần gũi.
2. Nghe từ/câu mẫu, có chậm và nghe lại.
3. Nhận diện nghĩa qua ví dụ có ngữ cảnh.
4. Chủ động nhớ lại: điền từ, gõ từ hoặc ghép cụm.
5. Nghe và chọn/điền nội dung.
6. Nói lại câu hoặc từ nếu micro khả dụng.
7. Dùng từ vào mẫu câu; phản hồi vì sao đúng/sai.
8. Tổng kết lỗi, nghĩa cần ôn và bài tiếp theo.

Dạng bài cần hỗ trợ:
- Flashcard hai chiều; che nghĩa trước khi người học thử nhớ.
- Chọn nghĩa trong câu; distractors không được có nhiều đáp án đúng mà không chấp nhận.
- Điền chỗ trống; chấp nhận biến thể hợp lệ theo đáp án biên tập.
- Nghe chọn nghĩa, nghe gõ từ/cụm.
- Sắp xếp câu; phải xét câu tương đương hợp lệ, không chấm sai chỉ vì có nhiều thứ tự đúng.
- Nói lại từ/câu và đọc câu ngắn.
- Viết một câu dùng từ, AI gợi ý sửa có giải thích.
- Checkpoint unit kết hợp kỹ năng, không lặp y nguyên mọi câu vừa học.

Quy tắc chấm:
- Server giữ đáp án/chấm điểm; payload trước khi trả lời không chứa answer key dễ đọc.
- Bỏ qua khác biệt hoa thường/dấu câu theo cấu hình từng dạng, không chuẩn hóa bừa làm sai tên riêng hoặc nghĩa.
- Chấp nhận UK/US hợp lệ và contractions phù hợp. Lỗi gõ gần đúng có nhãn “gần đúng”, không đồng nhất với đáp án chuẩn.
- AI chấm tự luận có rubric và lý do, không tự sửa điểm deterministic của trắc nghiệm.
- Mỗi item có stable ID, sense ID, prompt, expected format, accepted answers, explanation, skill và provenance.
- Nội dung AI chưa validate không được xuất bản thẳng. Kiểm tra JSON, từ mục tiêu, nghĩa tương ứng và độ phù hợp trình độ.

## 16. Quick actions và thao tác học

Trong màn học, bố trí theo tầng quan trọng:

- Chính: “Kiểm tra” → “Tiếp tục”, CTA cố định trong vùng ngón cái.
- Nghe: phát mẫu, phát chậm, nghe lại; chỉ một nguồn âm thanh được phát tại một thời điểm.
- Nói: ghi âm, dừng, nghe lại bản thân, đọc lại.
- Hỗ trợ: gợi ý, giải thích ngắn, lưu từ, ghi chú; các mục ít dùng vào menu “Thêm”.
- Báo sai nội dung: chọn loại lỗi và gửi ngữ cảnh item/sense, không bắt gõ lại từ.
- Biết rồi/chưa biết có ý nghĩa đúng trong placement/flashcard; không dùng một nút bỏ qua để tự đạt mastery.
- Desktop có Space nghe hoặc lật thẻ theo ngữ cảnh, Enter kiểm tra/tiếp, phím số chọn đáp án; có bảng phím tắt. Không bắt phím trong ô gõ hoặc khi dùng IME.
- Disabled/loading có giải thích phù hợp, chống double-submit; không disable cả màn hình vì một nút lưu từ đang tải.
- Có thể dùng rung nhẹ khi thiết bị hỗ trợ và người dùng bật; không coi đây là điều kiện để học được.

## 17. Từ điển, chi tiết từ và sổ tay

- Tìm theo headword, prefix, phrase và nghĩa tiếng Việt; debounce khoảng 150–250ms, hủy request cũ, chống response cũ ghi đè response mới.
- Tìm toàn bộ dữ liệu ở server; không tải SQLite hàng chục MB vào main bundle hoặc RAM của mọi điện thoại.
- Có filters trình độ/ước lượng, POS, chủ đề, đã học/đã lưu, loại từ. Phân trang/cursor và index đúng.
- Ưu tiên exact match, prefix rồi fuzzy có giới hạn. Chuẩn hóa tìm kiếm riêng, không làm hỏng display.
- Trang chi tiết nhóm theo POS và nghĩa: IPA UK/US khi có, phát âm, định nghĩa Việt, ví dụ, cụm liên quan, trạng thái học và nguồn.
- Không gán một audio duy nhất cho mọi nghĩa của từ có cách phát âm khác nhau như `lead` hoặc `read`.
- Nút “Thêm vào ôn” chọn đúng nghĩa và chiều thẻ; giới hạn kế hoạch không tăng vô hạn.
- Sổ tay có bộ từ, ghi chú riêng và lịch ôn. Ghi chú cá nhân không sửa dữ liệu chung.
- Nội dung gợi ý và thông báo lỗi phải có idempotency, trạng thái gửi và xác nhận rõ.

## 18. Nghe mẫu và Text-to-Speech

Xây interface TTSProvider với cấu hình trong admin:

- Nguồn ưu tiên: audio đã được cấp quyền hoặc TTS chất lượng có hỗ trợ accent UK/US. Không hotlink bất hợp pháp.
- Dùng cache theo text + ngôn ngữ + voice + tốc độ + phiên bản provider/model. Lưu hợp pháp theo điều khoản nhà cung cấp.
- Audio chủ yếu của chương trình có thể tạo trước bằng queue. Không tạo lại khi mỗi người nhấn nghe một từ.
- SpeechSynthesis trình duyệt là fallback tiết kiệm: phát hiện voice thật có trên máy, chờ `voiceschanged`, chọn tiếng Anh phù hợp. Nếu thiếu giọng UK/US thì báo đúng lựa chọn khả dụng.
- Không cam kết giọng browser chính xác tuyệt đối; từ nhiều cách đọc/khác POS cần mapping phiên âm và tài nguyên được duyệt.
- UI: nghe thường, nghe chậm, phát lại; tốc độ có giới hạn hợp lý. Cho bật/tắt tự nghe trong bài sau hành động người dùng hợp lệ.
- Hủy nguồn trước khi phát nguồn mới; chuyển route, tab nền hoặc bắt đầu ghi âm phải dừng audio cũ.
- Có trạng thái loading/error/retry riêng; audio lỗi không làm hỏng cả lesson.
- Tôn trọng autoplay policy trên iOS/Android. Không phát tiếng đột ngột khi mở app.

## 19. Ghi âm, nhận diện và sửa phát âm

Phải phân biệt hai năng lực:

**A. Nhận diện lời nói:** STT trả ra hệ thống nghe thấy câu nào. So khớp transcript giúp phản hồi dùng từ/nội dung, không đủ căn cứ khẳng định âm /θ/ hay trọng âm sai.

**B. Đánh giá phát âm:** dùng provider thực sự nhận audio và có khả năng đánh giá pronunciation, ví dụ Azure Speech Pronunciation Assessment hoặc dịch vụ được xác minh tương đương. Chỉ hiển thị điểm âm vị, fluency hoặc trọng âm nếu provider hỗ trợ và đã kiểm tra.

- 9router được dùng cho AI theo capability đã xác minh; không giả định model chat văn bản nghe được audio hoặc chấm âm vị.
- Nếu chưa cấu hình pronunciation provider, ứng dụng vẫn ghi âm/nghe lại và có thể nhận diện nếu có STT. UI nói rõ “Nhận diện nội dung”, không bịa điểm phát âm.
- Gọi `getUserMedia` sau khi người dùng nhấn micro. Hiển thị đang ghi, thời lượng, mức âm tương đối, nút dừng/hủy và giới hạn mặc định 15–30 giây cho bài ngắn.
- Feature-detect MediaRecorder và MIME được hỗ trợ; kiểm thử Safari/iOS. Chuyển đổi định dạng bằng worker server nếu provider yêu cầu, giới hạn CPU/thời lượng và không xử lý file tùy ý không giới hạn.
- Luồng trạng thái: idle → requesting_permission → recording → uploading → assessing → result; có canceled/denied/no_device/no_audio/network_error/unsupported.
- Dừng mọi media tracks khi kết thúc, route change, logout hoặc hủy; không giữ đèn mic sáng.
- Silence, audio quá nhỏ hoặc tiếng ồn cao trả yêu cầu ghi lại thay vì điểm 0.
- Hiển thị câu mẫu, transcript nghe được, đoạn khác biệt có căn cứ, nút nghe chuẩn và nghe bản thân, tối đa 1–3 gợi ý ưu tiên mỗi lượt.
- AI 9router diễn giải kết quả provider bằng tiếng Việt phù hợp trình độ; không tự thêm lỗi âm vị không có bằng chứng.
- Minimal pairs và hướng dẫn môi/lưỡi dùng nội dung được kiểm tra. Tôn trọng nhiều accent tiếng Anh hợp lệ; không ép mọi người giống hệt một giọng duy nhất.
- Khi dịch vụ không hoạt động, có luyện nghe/đọc thay thế, không khóa toàn bộ chương trình hoặc ép điểm thấp.
- Trước khi gửi audio tới bên ngoài, thông báo mục đích/nhà cung cấp phù hợp và lấy lựa chọn cần thiết. Không gửi audio cá nhân cho AI chỉ để tạo ví dụ.
- Audio mặc định chỉ lưu tạm để xử lý, tự xóa theo thời hạn ngắn công khai; giữ bản ghi lâu hơn chỉ khi người dùng chọn. Có xóa bản ghi và lịch sử.

## 20. AI qua 9router

Tài liệu để kiểm tra phiên bản thực tế:
- https://github.com/decolua/9router
- https://github.com/decolua/9router/blob/master/gitbook/content/en/integration/other-tools.md

Thiết kế adapter OpenAI-compatible, base URL do admin cấu hình. Không gắn một model cố định hoặc suy ra mọi endpoint đều tồn tại.

### 20.1 Màn cấu hình admin

- Base URL, API key nhập mới/rotate, default model, timeout, max output tokens, concurrency, retry, fallback model.
- Model riêng cho: classification, lesson generation, tutor chat, writing feedback, pronunciation explanation.
- Test kết nối server-side với kết quả latency và lỗi đã che secrets. Test đọc model list khi endpoint hỗ trợ; vẫn cho nhập model ID bằng tay.
- Capability registry: chat, streaming, structured output, embeddings, STT, TTS, audio input. Trạng thái “chưa kiểm tra / hỗ trợ / không hỗ trợ”. Không tự đánh dấu hỗ trợ vì model có tên mới.
- Giới hạn người dùng/ngày, số request đồng thời, quota hệ thống, ngân sách theo tháng, cảnh báo khi gần hết; theo dõi chi phí ước tính riêng với usage thật.
- API key mã hóa bằng thư viện chuẩn với khóa ứng dụng ngoài DB; hiển thị che, không đưa vào HTML/JS/log/export cấu hình.
- Base URL là cài đặt nhạy cảm: giới hạn người có quyền, scheme/host/port được phép, không follow redirect tùy ý. Có thể cho localhost/private host 9router qua allowlist do chủ hệ thống cấu hình; không biến thành proxy SSRF tới metadata hoặc mạng nội bộ tùy ý.
- Cấu hình localhost chỉ đúng khi PHP và 9router cùng host/network; document networking Docker, không coi `localhost` là máy người dùng.

### 20.2 Nghiệp vụ AI

- Giải thích nghĩa trong ngữ cảnh, phân biệt từ dễ nhầm, gợi ý cách nhớ có chất lượng.
- Tạo ví dụ/câu hỏi đúng nghĩa và trình độ; validator và hàng chờ duyệt trước publish vào nội dung chung.
- Chấm câu tự viết theo rubric, nêu bản sửa và lý do ngắn bằng tiếng Việt.
- Hội thoại tình huống theo vốn từ đã học, có gợi ý khi bí, bản dịch có thể bật/tắt; không dồn mọi thứ vào cửa sổ chatbot.
- Đề xuất bài chữa lỗi dựa trên lỗi thật, không tự ý thay lịch học đã chốt.
- Prompt tách system/developer/user data đúng adapter; coi văn bản từ điển và người dùng là dữ liệu không tin cậy. Không để prompt injection đọc secrets hoặc gọi URL/công cụ tùy ý.
- Structured output được kiểm tra schema; nếu backend không hỗ trợ JSON schema thì parse/validate và retry hữu hạn. Không dùng JSON lỗi làm bài học.
- Output phải escaped/sanitize trước render. Không render HTML do model trả trực tiếp.
- SSE/chat streaming có cancel, timeout, giới hạn buffer; không echo key, không đánh dấu hoàn tất khi stream bị đứt.
- Retry chỉ cho lỗi phù hợp với exponential backoff/jitter và idempotency; tránh lặp tính phí vô hạn. Xử lý 401/429/5xx riêng.
- Cache cho nội dung chung không có dữ liệu cá nhân; cache cá nhân tách user, không lộ hội thoại giữa tài khoản.
- AI mất kết nối thì hiện giải thích đã duyệt/cached hoặc thông báo có thể thử sau. Không dựng câu trả lời giả và gắn là AI live.

## 21. Email chuyên nghiệp

- Gửi qua queue/outbox, không chặn request học. Email template responsive, cùng typography/thương hiệu VocaLab, có bản plain text.
- Các email: chào mừng một lần; xác minh email liên hệ; nhắc học theo lịch đã chọn; tổng kết tuần; thông báo bảo mật cần thiết; kết quả yêu cầu hỗ trợ phù hợp.
- Không xây reset password không cần thiết khi đăng nhập chỉ bằng Google. Nếu thêm password sau này phải thiết kế một luồng riêng hoàn chỉnh.
- Admin cấu hình SMTP/API provider, sender name/address, reply-to, TLS/port và test email tới địa chỉ admin chỉ định.
- Test email phải là hành động chủ động, có trạng thái thật; không tự gửi hàng loạt hoặc gửi cho người dùng thật trong môi trường dev/test.
- Logo URL tuyệt đối HTTPS, CTA rõ, link lỗi có fallback text, hiển thị tốt Gmail/Outlook/mobile và dark mode email trong phạm vi có thể.
- Email reminders theo timezone và quiet hours; nếu đã hoàn thành mục tiêu thì kiểm tra lại ngay trước send để bỏ nhắc không cần thiết.
- Unsubscribe một bước cho email nhắc học/tổng kết theo nhóm tùy chọn, không yêu cầu đăng nhập. Token ngẫu nhiên đủ mạnh hoặc cơ chế ký chuẩn; chống dùng nhầm mục đích. Email bảo mật cốt lõi có chính sách riêng.
- Outbox có khóa dedupe theo user + loại email + kỳ/ngày. Worker retry không gửi hai thư chào mừng hoặc nhắc hai lần.
- Retry có giới hạn, dead-letter, admin xem lỗi và resend có kiểm soát; bounce/suppression/webhook xác minh nếu provider hỗ trợ.
- Log trạng thái queued/sent/delivered nếu có webhook, không coi SMTP accepted là người dùng đã đọc.
- Không nhúng dữ liệu học nhạy cảm vào subject hoặc gửi bản ghi âm đính kèm mặc định.
- Cung cấp hướng dẫn DNS SPF/DKIM/DMARC theo nhà cung cấp thật, không bịa record trước khi có provider/domain xác minh. Môi trường dev dùng mail catcher/dry-run.

## 22. Admin `/admin`

Admin dùng cùng design system, layout tập trung quản lý, bảng có tìm/lọc/phân trang và hành động theo quyền.

Các module bắt buộc:
1. Tổng quan vận hành: người học active thực tế, queue, lỗi, AI quota, email health; định nghĩa metric rõ.
2. Users: tìm, xem hồ sơ và tiến độ cần thiết, khóa/mở khóa có lý do; không hiển thị secret/token.
3. Roles/permissions: admin, editor, support và learner. Support chỉ quyền cần thiết; không cho mọi admin sửa API key.
4. Dictionary: đọc dữ liệu, sửa qua override, xem nguồn, lịch sử và review report.
5. Classification: coverage, filter confidence, duyệt/reject, chạy lại batch có dự toán.
6. Curriculum: tracks/levels/units/lessons, prerequisite, preview, draft/review/published/archived, versioning.
7. AI generation queue: xem input/output an toàn, validate, retry có giới hạn và publish có kiểm soát.
8. Audio/TTS/pronunciation: provider, voice, mapping nhiều cách đọc, cache, quota và test.
9. 9router: cấu hình/capability/usage như phần trên.
10. Mail: provider, template preview, test, outbox, failure và suppression.
11. Landing/SEO: title, description, OG, FAQ và nội dung biên tập có sanitizer; không cho nhập JavaScript tùy ý.
12. Notifications, reports lỗi từ người học, xử lý và phản hồi.
13. Job/import monitor: progress, log rút gọn, pause/resume/cancel hợp lệ, lỗi batch.
14. Audit logs: ai thay gì, trước/sau đã che secrets, thời gian và request ID.
15. System settings: branding, lesson defaults, quota, retention, trạng thái maintenance và feature flags.

Không tạo admin bằng cách đoán email hoặc mặc định tài khoản đầu tiên. Có CLI cấp quyền admin theo Google subject hoặc email đã xác minh với người vận hành; không có password admin mặc định. Mọi mutation kiểm tra policy ở server, có CSRF và confirm với hành động hủy dữ liệu/ảnh hưởng nhiều người.

## 23. Hệ thống giao diện

### 23.1 Visual direction

- Trưởng thành, nhẹ, tập trung vào chữ và tiến độ. Nền trắng ngà hoặc xám rất nhẹ; text than đậm; một màu nhấn xanh cobalt trầm. Success/error/warning dùng tiết chế và có icon/text, không chỉ dựa vào màu.
- Tránh nền gradient full màn hình, các cục neon, card bo tròn quá lớn và hàng chục border/shadow.
- Góc bo khoảng 8–12px tùy thành phần. Bóng đổ chỉ cho floating UI/modal khi cần phân tầng.
- Lưới khoảng cách 4/8px; mobile padding ngang khoảng 16px, màn rất nhỏ có thể 12px; không để những vùng trống vô nghĩa nhưng vẫn đủ khoảng thở đọc bài.
- Font hỗ trợ tiếng Việt đầy đủ; IPA cần fallback hỗ trợ ký tự âm học. Self-host WOFF2 có license phù hợp, không subset mất dấu hoặc IPA. Tối đa các font/weight thật cần thiết.
- Nội dung từ và IPA đủ lớn; hierarchy nhất quán. Text input tối thiểu 16px trên mobile tránh zoom iOS.
- Icon cùng hệ, độ dày nhất quán; icon-only button có accessible label và tooltip khi phù hợp.
- Light/dark/system theme; mọi surface, chart, form, modal, loading đều có token cho dark mode, không chỉ đảo nền.

### 23.2 Component cần hoàn chỉnh

AppShell, BottomNav, Sidebar, PageHeader, Button, IconButton, Input, Select, Search, SegmentedControl, Tabs, Dialog, BottomSheet, Toast, InlineAlert, EmptyState, ErrorState, Skeleton, LoadingIndicator, WordEntry, SenseBadge, AudioControl, RecorderControl, LessonProgress, AnswerOption, ReviewRating, TourSpotlight, DataTable và Pagination.

Mỗi component có states default/hover/focus/active/disabled/loading/error theo ngữ nghĩa. Có catalog nội bộ để kiểm tra. Không tạo 5 kiểu nút gần giống nhưng khác padding.

### 23.3 Responsive và accessibility

- Thiết kế thật ở 320, 360, 390, 430, 768, 1024, 1440px và landscape. Kiểm tra zoom 200%, chữ dài và bàn phím ảo.
- Không tràn ngang toàn trang; bảng admin có vùng cuộn riêng trên mobile, giữ thông tin thiết yếu hoặc chuyển dạng danh sách phù hợp.
- Mục tiêu WCAG 2.2 AA: contrast, focus visible, thứ tự focus, labels, thông báo lỗi gắn field và screen reader.
- Nút chạm chính khoảng 44–48px; khoảng cách đủ tránh nhấn nhầm; không nhồi nút nhỏ để “tận dụng khoảng trắng”.
- Không dùng hover làm cách duy nhất mở chức năng. Có điều hướng keyboard, skip link, heading hierarchy và live region cho trạng thái phù hợp.
- Hỗ trợ `prefers-reduced-motion`; animation không phải điều kiện để hiểu hoặc truy cập nội dung.

## 24. Landing page `/`: SEO đẹp và animation có chủ đích

Phong cách: một sản phẩm học tập cao cấp, nền sáng, typography rõ, một màu nhấn. Animation kết nối hành trình **Gặp từ → Hiểu nghĩa → Nghe → Nói → Ôn đúng lúc → Dùng được trong câu**. Nhiều tương tác có chất lượng, không biến thành một nền hiệu ứng chạy liên tục.

### 24.1 Bố cục cụ thể

1. Header: logo chữ VocaLab, “Cách học”, “Tính năng”, “Lộ trình”, “Câu hỏi”; nút “Đăng nhập” và CTA “Bắt đầu học”. Sticky gọn, không chiếm quá nhiều chiều cao mobile.
2. Hero: H1 **“Học từ vựng tiếng Anh theo một lộ trình rõ ràng.”** Đoạn ngắn nói rõ học nghĩa, nghe mẫu, tập nói và ôn đúng lúc. CTA chính “Bắt đầu với Google”, phụ “Thử một bài học”. Không dùng lời hứa thành thạo trong vài ngày.
3. Demo sản phẩm thật: mô phỏng một từ qua các bước học, có tương tác nghe/chọn nghĩa không cần đăng nhập, CTA chuyển lưu tiến độ sau khi thử. Demo không làm phát sinh tài khoản hoặc progress giả.
4. Hành trình kết nối: sơ đồ tương tác 5–6 bước, mỗi bước gắn với một màn app thật hoặc preview đã triển khai.
5. Lộ trình từ Foundation đến nâng cao: timeline compact, unit và checkpoint; không trình bày C2 như số lượng từ bắt buộc.
6. Học đủ kỹ năng: đọc/hiểu/nghe/nói/dùng câu; UI showcase ít chữ, không lưới 12 card.
7. Ôn đúng lúc: ví dụ lịch ôn có diễn giải dễ hiểu, không gắn tỷ lệ ghi nhớ hoặc nghiên cứu không có nguồn.
8. AI trợ giảng: ví dụ giải thích lỗi có căn cứ; không tuyên bố thay thế giáo viên hoặc chấm phát âm tuyệt đối.
9. Đồng bộ thiết bị/PWA: bố cục điện thoại + tablet/desktop tạo bằng CSS/HTML nhẹ, ảnh thật khi đã có app; không dùng stock image không liên quan.
10. FAQ: mới bắt đầu, lộ trình, cách luyện nói, micro, nhắc học, cài màn hình chính, dữ liệu riêng tư. Trả lời đúng tính năng thực tế.
11. CTA cuối và footer: các link chính sách, nguồn dữ liệu, hỗ trợ, thương hiệu. Không bịa review, số người dùng, đối tác hoặc huy hiệu.

### 24.2 Choreography chuyển động

- Hero có word chips dịch chuyển theo các quỹ đạo SVG mềm, dần kết nối thành một câu khi cuộn; nội dung chính luôn đọc được.
- Một đường SVG nối các bước được vẽ theo scroll progress; node hiện trạng thái, một điểm sáng đi theo đường có giới hạn nhịp. Không tạo hàng nghìn particle.
- App preview ở một section có sticky hợp lý trên desktop: khi cuộn, word card chuyển trạng thái sang nghe rồi nói rồi lịch ôn bằng shared-element transform/morph vừa đủ. Các trạng thái vẫn có nội dung HTML truy cập được.
- Khi cuộn ngược, timeline và kết nối quay lại đồng bộ, không chỉ animation một lần fade-in.
- Dùng chiều sâu nhẹ bằng layer/transform; text không parallax quá nhiều làm khó đọc. Một section có thể chuyển bố cục dọc↔ngang theo tiến trình nhưng không bắt người dùng cuộn ngang.
- Nút có press feedback, đường nối/progress có transition, các đáp án demo có phản hồi thật. Đổi route app dùng transition ngắn, không bắt xem animation intro mỗi lần.
- Trên mobile bỏ hoặc rút ngắn pinning nặng, giữ tương tác cốt lõi; tuyệt đối không scroll hijacking hoặc chiếm nhiều màn cuộn rỗng chỉ để xem hiệu ứng.
- Ưu tiên transform/opacity, SVG tối giản, IntersectionObserver và requestAnimationFrame có cleanup. Chỉ chọn một animation library nếu cần; lazy load animation landing và không đưa nó vào bundle màn học.
- Tạm dừng khi offscreen/tab ẩn; xử lý resize/orientation; không gắn event listener lặp sau mỗi route change.
- Reduced motion hiển thị sơ đồ tĩnh đầy đủ, không mất nội dung; khi JavaScript tắt vẫn thấy hero, tính năng, FAQ và CTA.
- Có `docs/MOTION_SPEC.md` liệt kê trigger, phạm vi scroll, duration, cleanup, mobile và reduced-motion cho từng animation. Không nhận xét “càng nhiều càng tốt” bằng cách thêm chuyển động làm chậm hoặc phân tâm.

## 25. Loading SVG dùng chung toàn web

Asset người dùng yêu cầu lấy từ:
**`D:\File\File dùng 1 lần\loading.svg`**

- Đây là đường dẫn máy Windows của chủ dự án, không phải URL web. Nếu môi trường hiện tại không truy cập được thì ghi rõ cần file gốc, không giả đã đọc hoặc dựng lại y hệt.
- Tìm trong workspace/asset đã được cung cấp trước. Nếu đọc được, kiểm tra SVG không có script, event handler hoặc external reference nguy hiểm; bảo toàn animation hợp lệ khi đưa vào ứng dụng.
- Đích asset dùng chung: `/assets/loaders/loading.svg`. Không đưa đường dẫn Windows vào HTML production.
- Tạo LoadingIndicator trung tâm, tùy chọn `size`, `label`, `tone`, `inline/overlay`. Nếu file gốc chưa có thì dùng placeholder tạm cùng interface và ghi dependency rõ trong báo cáo.
- Dùng ở nút submit, tìm kiếm đang chờ, audio đang chuẩn bị, AI đang trả lời, gửi mail test, import/export và chuyển trang cần đợi. UI local không gọi mạng không cần giả delay hoặc spinner.
- Chỉ hiện sau khoảng 120–200ms với tác vụ nhanh để tránh nhấp nháy. Tác vụ dài có text trạng thái/progress thật, không chạy phần trăm giả.
- Không dùng full-page overlay cho mọi hành động. Initial view có skeleton phù hợp; nội dung cũ vẫn đọc được khi background refresh.
- Loading thông báo `aria-busy`, live status khi phù hợp; decorative SVG không đọc lặp. Reduced motion có biểu tượng tĩnh và text.
- Có timeout, retry/cancel đúng nghiệp vụ và xử lý mất mạng; spinner không được quay mãi mà không cho lối thoát.

## 26. SPA, cache, PWA và mất mạng

- Client-side routing cho `/app` và `/admin`, chia bundle theo route; load login/landing không tải admin, recorder và AI chat.
- Server render landing và trang SEO; sau lần tải đầu, các internal link phù hợp được tăng cường điều hướng mượt. Nếu cùng SPA router quản lý public route, phải giữ SSR HTML, title/meta, focus và lịch sử đúng, không cần Node server runtime.
- API trả JSON chuẩn: data/meta/errors/request_id; status code đúng, validation errors theo field và cursor khi phân trang.
- Prefetch route/bài kế tiếp có giới hạn; không tải toàn bộ curriculum/từ điển/audio của cả cấp học.
- Session cache client theo user, xóa khi logout/account switch. Dữ liệu xác thực/PII trả private/no-store phù hợp; service worker không cache OAuth callback, API key, admin hoặc hồ sơ cá nhân.
- Static assets fingerprint + cache immutable, Brotli/gzip; cache nội dung công khai theo version và invalidate khi publish.
- Manifest có name/short_name/icons/maskable/start_url/scope/theme/display đúng. Asset icon do dự án tạo hoặc có quyền dùng.
- Service worker precache app shell tối thiểu. Offline bundle bài học/audio là opt-in có hạn dung lượng, TTL và nút xóa. Không tải hàng trăm MB mặc định.
- Offline không cam kết Google login, AI hoặc pronunciation cloud hoạt động. Hiện rõ chức năng nào dùng được.
- Nếu hỗ trợ ôn offline: answer events có event UUID, session version và thứ tự; server xử lý idempotent, chính sách conflict rõ. Không tin client timestamps để nâng streak tùy ý.
- Tránh replay cả các review song song của hai thiết bị như thể cùng một thứ tự; ghi lịch sử, khóa/kiểm tra state version và hòa giải theo quy tắc được test. Không làm mất câu trả lời im lặng.
- Update service worker có banner cập nhật; không ép reload giữa bài hoặc khi đang ghi âm. Có xử lý cache cũ gây blank screen.
- Browser hỗ trợ cài PWA khác nhau; hướng dẫn Android/iOS phù hợp, chỉ hiện install prompt khi môi trường thật hỗ trợ.

## 27. Ngân sách hiệu năng

Các mốc sau là mục tiêu kiểm thử có điều kiện đo, không phải lời hứa áp dụng cho mọi mạng/máy:

- Mobile LCP ≤ 2,5 giây, CLS ≤ 0,1; INP mục tiêu ≤ 200ms khi có dữ liệu tương tác thực. Dùng lab tương tác hỗ trợ chẩn đoán, không tự gọi Lighthouse là đo INP ngoài thực tế.
- Landing initial JS mục tiêu ≤ 150KB gzip; app shell ban đầu ≤ 200KB gzip, đo theo tổng asset JS thực sự request ở lần tải đầu. Nếu vượt, báo bundle analysis và giải pháp, không giấu dependency.
- Critical CSS nhỏ, tự host font cần thiết, không request font/animation/video không cần trước LCP.
- Không có video nền nặng, thư viện 3D toàn cục hoặc filter blur lớn chạy liên tục.
- Điều hướng đã cache phản hồi thị giác gần như tức thời; có loading cục bộ khi chờ dữ liệu.
- API nội bộ không tính AI/audio/import mục tiêu p95 < 300ms trong bài load test có khai báo CPU/RAM, dataset, cache và số người đồng thời. Không gộp độ trễ provider ngoài vào số đo giả.
- Baseline kiểm thử khoảng 50 người đồng thời trên cấu hình VPS ghi rõ; đo API đọc lesson/search và submit review riêng. Không nói hệ thống chịu được 50 CCU chỉ vì load được homepage.
- Query có index theo truy cập thực, tránh N+1; nội dung lesson được batch fetch; tiến độ due/streak không quét toàn bộ events mỗi lần mở app.
- Fulltext/prefix search MySQL trước; chỉ thêm search engine khác nếu đo thấy thật sự cần, không bắt VPS nhỏ chạy quá nhiều dịch vụ.
- Ảnh responsive AVIF/WebP khi phù hợp, có kích thước để tránh CLS; lazy load dưới fold, hero ưu tiên đúng.
- Đo landing animation trên mobile cấu hình thấp; giảm layer/effects nếu có long tasks hoặc rớt khung đáng kể.
- Tạo `docs/PERFORMANCE.md` có môi trường, lệnh, kết quả thật, thời gian đo và giới hạn. Phân biệt cold/warm cache, lab/field và local/production.

## 28. SEO

- `/` có title gợi ý: `VocaLab – Học từ vựng tiếng Anh theo lộ trình`.
- Meta description nói đúng tính năng thật: học nghĩa, nghe mẫu, luyện nói và ôn tập phù hợp. Không nhồi từ khóa, không quảng cáo “phát âm chuẩn 100%”.
- Một H1, H2/H3 đúng cấu trúc, đoạn trả lời trực tiếp ngay đầu, canonical HTTPS đúng domain.
- Open Graph/Twitter image có kích thước, alt và URL tuyệt đối; favicon, robots.txt, sitemap.xml thực.
- Structured data phù hợp với nội dung đang có, kiểm tra schema; không bịa AggregateRating, giá, review hoặc chứng chỉ. FAQ markup không được hứa rich result sẽ hiển thị.
- Chỉ đưa URL public chất lượng vào sitemap. `/app`, `/admin`, login, onboarding, callback, internal search và dữ liệu riêng tư không index; cần auth thật, robots không thay thế authorization.
- Public route không tồn tại trả 404 thật; không trả landing 200 cho mọi URL. Slug canonical, redirect domain/HTTPS nhất quán.
- Trang nội dung SEO phải có server HTML khi dùng curl không JavaScript. Không xuất bản hàng trăm nghìn trang từ mỏng tự động chỉ để có nhiều URL.

## 29. Mô hình dữ liệu

Thiết kế ERD và migrations trước khi triển khai từng domain; nhóm bảng định hướng:

- Identity: users, oauth_identities, user_profiles, user_preferences, roles, permissions, user_roles, role_permissions, sessions.
- Dictionary: dictionary_sources, import_runs, import_errors, words, word_senses, definitions nếu dùng chia sẻ nghĩa, pronunciations, word_examples, word_relations, dictionary_overrides.
- Classification: classification_runs, sense_classifications, topics, sense_topics, frequency_sources.
- Curriculum: tracks, levels, units, lessons, lesson_versions, lesson_items, prerequisites, enrollments, user_lesson_progress.
- Study: study_plans, study_sessions, exercise_attempts, review_cards, review_events, daily_activity, saved_words, personal_collections, collection_items, personal_notes.
- Audio: audio_assets, audio_jobs, speaking_attempts, pronunciation_results, retention_jobs.
- AI: ai_provider_settings, ai_model_capabilities, ai_requests, ai_usage, ai_jobs, tutor_threads, tutor_messages, prompt_versions.
- Mail: mail_settings, email_templates, email_outbox, email_events, notification_preferences, unsubscribe_tokens/signed-token mechanism.
- Operations: jobs, failed_jobs, settings, content_reports, audit_logs, feature_flags, idempotency_records.

Không bắt buộc giữ nguyên mọi tên bảng nếu mô hình tốt hơn, nhưng phải bao phủ các quan hệ trên. Quan trọng:
- Progress gắn user + sense/skill hoặc lesson version, không chỉ string `word`.
- Unique constraints chống trùng OAuth identity, saved item, idempotent review và email kỳ gửi.
- Foreign keys/index đúng, UTC timestamp chính xác, enum/status có quy tắc chuyển.
- Giữ lịch sử review khi sửa curriculum; archived sense có mapping/migration và UI rõ.
- Audit log không chứa raw secrets hoặc token. Raw audio không nhét vào DB text.
- Xóa tài khoản có kế hoạch xóa PII, notes, audio, sessions, lịch sử liên quan và xử lý backups theo retention công bố.

## 30. API và tính nhất quán

Tạo OpenAPI hoặc tài liệu API có request/response, auth, validation, pagination và error codes. Các nhóm endpoint: auth/session, onboarding/profile/preferences, dashboard/plan, curriculum/lesson sessions, attempts/reviews, dictionary/notebook, audio/speaking, tutor, notifications và admin.

- Mutation có CSRF theo session, ownership policy và idempotency khi cần.
- Chấm bài và cập nhật review/mastery chạy transaction nguyên tử. Queue event gửi sau commit qua outbox.
- GET không tạo review hoặc gửi email. Logout và xóa dữ liệu dùng method đúng.
- Server quyết định câu hỏi hợp lệ trong session, version, prerequisite và completion. Client không gửi `score=100` để được tin ngay.
- Validation trả lỗi có thể sửa được; 401 hết session có cách login rồi tiếp tục, 403 không có quyền, 404 không có tài nguyên, 409 conflict có hướng xử lý, 422 validation, 429 quota và retry guidance.
- Request bị hủy vì chuyển route không được hiển thị toast lỗi phiền; race condition cần test.
- Có thống nhất policy về optimistic UI: lưu từ có thể optimistic kèm rollback; điểm học chính thức phải chờ server xác nhận hoặc ghi pending rõ.

## 31. Bảo mật, riêng tư và vận hành

- HTTPS, cookie/session chuẩn, CSRF, output escaping, sanitizer cho nội dung rich text, prepared SQL, rate limit OAuth/API/AI/audio và admin actions.
- API key SMTP/Google/9router chỉ ở server; `.env`, DB dump và log không có trong Git/artifact public. Không đưa secrets vào error page hoặc Vite frontend env.
- Upload avatar/audio kiểm tra kích thước, duration, MIME thực và định dạng được phép; tên file server tạo, lưu private khi cần, cấm executable.
- Không cho admin đổi model URL thành bất kỳ endpoint tùy ý không qua kiểm soát; API test không lộ response nhạy cảm.
- AI request giới hạn token/input length; quota nguyên tử để concurrent request không vượt hạn mức dễ dàng.
- CSP và security headers phù hợp Google login/audio/worker; kiểm thử thực thay vì bật CSP làm hỏng app. Không CORS `*` kèm credentials.
- Micro/audio, email preferences, AI data sharing và quyền xóa có lời giải thích dễ hiểu. Không đưa transcript/PII vào analytics hoặc log mặc định.
- Backup DB/file thiết yếu có retention và hướng dẫn restore; thử restore ở môi trường riêng. Không coi backup tồn tại là đã xác minh phục hồi.
- Health check tách liveness/readiness, không lộ cấu hình. Log có rotate; worker có restart/timeout và retry giới hạn.
- Mọi thao tác được test với hai người dùng để phát hiện rò dữ liệu giữa tài khoản.

## 32. Kiểm thử chức năng bắt buộc

Chạy automated test thích hợp cho nghiệp vụ quan trọng và kiểm thử UI thật. Không viết test chỉ khẳng định mock trả đúng mock. Mọi test live provider phụ thuộc credentials phải báo riêng.

### 32.1 Import và phân loại

- Count và relation khớp nguồn; tiếng Việt/IPA giữ đúng; import lại không trùng; dừng giữa batch rồi resume; rollback activation; sửa override không mất khi cập nhật.
- Phân biệt `book` noun/verb, `bank` nhiều nghĩa, `lead`/`read` nhiều cách đọc; phrases/idioms/technical words được giữ.
- Từ không có CEFR không tự thành C2; AI confidence thấp có nhãn; thứ tự ổn định khi cùng input/version; source mapping không gán nghĩa khác tùy tiện.
- Classification jobs sai JSON, timeout, hết quota, retry không trùng và không xóa kết quả đã duyệt.

### 32.2 Auth và hồ sơ

- Login mới, login cũ, từ chối consent, callback state/nonce không hợp lệ, token expired, callback replay và logout.
- Sửa tên/avatar giữ nguyên sau login lại; email liên hệ mới chưa xác minh không thay identity Google.
- Onboarding dở dang tiếp tục được; skip placement/micro vẫn học; tour không chạy lặp sau refresh.
- Người dùng thường không vào admin; role editor không sửa secret; A không xem notes/audio/session của B.

### 32.3 Learning engine

- Mới bắt đầu nhận đúng bài; prerequisites/challenge hoạt động; ôn đúng due; trả sai có giải thích; lapse không reset toàn bộ chương trình.
- Double-click/retry cùng event chỉ ghi một review; hai thiết bị review đồng thời không cập nhật đè im lặng.
- Tính ngày ở sát 00:00 Asia/Ho_Chi_Minh, đổi timezone, UTC và ngày DST nếu người dùng chọn vùng có DST.
- Hoàn thành bài một lần, mở lại xem không cộng điểm/streak thêm; tra từ không tính mastery.
- F5/mất mạng/401 giữa bài tiếp tục đúng; xem trước/skip không thành completed.
- Backlog lớn không kéo tất cả review vào một response hoặc tạo phiên dài vô hạn.
- Input tiếng Việt, contractions, apostrophes, UK/US, typo và đáp án tương đương được xử lý đúng rubric.

### 32.4 Audio/AI/mail

- Micro được cấp/từ chối/rút quyền, không có thiết bị, silence, audio quá lớn/sai format, mất mạng giữa upload và hủy khi đang ghi.
- Route change dừng mic/audio; browser thiếu SpeechRecognition không crash; voice list load chậm vẫn có fallback đúng.
- Không có pronunciation provider thì không hiển thị điểm âm vị; provider chỉ có STT thì nhãn phản hồi đúng khả năng.
- 9router 401/429/500/timeout/stream bị đứt/JSON lỗi/model không hỗ trợ: thông báo và retry đúng, key không lộ, học thường vẫn chạy.
- Mail welcome không trùng; nhắc học theo timezone; hoàn thành ngay trước send được suppress; unsubscribe có hiệu lực; worker chết sau send có chiến lược giảm gửi lặp.
- Chỉ dùng mail catcher/dry-run cho automated tests; không gửi email thật hàng loạt.

## 33. Kiểm thử giao diện, hiệu năng và accessibility

- Dùng Playwright hoặc công cụ tương đương: landing → login qua mock provider trong test → onboarding → tour → bài → ôn → dictionary → notebook → settings; test live login tách riêng khi có cấu hình.
- Chạy Chromium, Firefox, WebKit ở mức phù hợp; WebKit emulation không được tuyên bố tương đương đã thử iPhone thật. Ghi phần nào chưa có thiết bị thật.
- Chụp screenshot các màn chính ở 360/390/768/1440px, light/dark, có text dài, empty/error/loading. Soát trực quan, không chỉ nói screenshot đã tạo.
- Kiểm tra 320px không tràn, bottom nav/CTA không đè nhau, iOS keyboard không che input, dialog/tour không lệch anchor, màn landscape còn dùng được.
- Back/forward/deep link/F5, route 404, lần update PWA, account switch và offline queue.
- Kiểm thử animation cuộn lên/xuống, resize khi sticky, reduced motion, tab ẩn, CPU chậm; nội dung vẫn thấy khi JavaScript lỗi.
- Accessibility scan + keyboard thủ công: focus, labels, contrast, lỗi form và screen reader status thiết yếu.
- Lighthouse/mobile performance với điều kiện cụ thể; profiling bundle, query và API load. Không đổi report, bỏ test lỗi hoặc nới threshold âm thầm để báo xanh.
- Kiểm tra HTTP chặn `.env`, `.git/config`, `/storage/`, `/vendor/`, nguồn PHP và upload executable; test SQL injection/XSS/CSRF/IDOR ở phạm vi ứng dụng mình xây.
- Tạo `docs/TEST_REPORT.md`: case, expected, actual, pass/fail/blocked, command, timestamp, environment và artifact bằng chứng. Không ghi pass cho việc chưa chạy.

## 34. Triển khai và tài liệu bàn giao

Cần có:
- README setup từ môi trường sạch, yêu cầu extension, cách build assets và chạy migrations/import/worker/scheduler.
- `.env.example` mô tả DB, session, Google, mail, AI, speech, queue, storage, APP_URL và timezone; secret placeholders rõ.
- Apache `.htaccess` và Nginx server block an toàn với **root index.php**. Có HTTPS/proxy notes và document root đúng.
- Worker dưới systemd/Supervisor hoặc lựa chọn tương đương; cron scheduler có locking chống chồng; quyền storage tối thiểu, không chmod 777.
- Google Cloud setup với redirect URI, consent screen và domain đúng; không tự tạo credentials giả.
- Hướng dẫn mail provider/DNS, test mail và chẩn đoán queue.
- Hướng dẫn kết nối 9router, model/capability test, quota và debug lỗi không lộ key.
- Deploy/release/rollback và migrations backward compatible khi cần; không chạy migrate phá dữ liệu không có backup/phương án khôi phục.
- Backup/restore, data license/credits, privacy/audio retention và admin runbook.
- Danh sách unresolved dependencies như loading.svg gốc, credentials hoặc DNS; nêu ảnh hưởng chính xác.

Không tự thay DNS, gửi mail production hàng loạt hoặc publish lên production nếu chưa nằm trong quyền người dùng đã giao. Vẫn chuẩn bị mọi phần triển khai có thể kiểm tra được trước.

## 35. Giai đoạn triển khai và tiêu chí nghiệm thu

### Giai đoạn A — Nền tảng + dữ liệu
MVC root index.php hoạt động; migration/queue/session/logging; tải/import đầy đủ, audit và attribution; schema và classifier có provenance. Không dùng dữ liệu demo thay full import khi kết thúc giai đoạn.

### Giai đoạn B — Design system + xác thực
Responsive shell, Google flow thật khi đủ cấu hình, profile/onboarding/placement/tour, route guard và quyền server. Tạo UI catalog và screenshots kiểm tra.

### Giai đoạn C — Học và ôn end-to-end
Một đường học thật đầy đủ từ lesson tới review, mastery, progress, dictionary/notebook. Sau đó mở rộng toàn curriculum theo pipeline, bảo đảm mọi nghĩa có trạng thái và thứ tự; không sinh vô hạn bài chất lượng thấp để đủ số lượng.

### Giai đoạn D — Audio + AI + email + admin
Adapters thật, cấu hình, quota, jobs, fallbacks và error states. Hoạt động độc lập khi một provider gián đoạn. Kiểm tra các flow bằng fake provider ở test và live provider khi có credentials; báo hai loại riêng.

### Giai đoạn E — Landing + motion + PWA
Landing server HTML đẹp, demo tương tác, animation kết nối theo scroll, mobile/reduced motion, PWA/install/offline có giới hạn. Loading SVG tích hợp xuyên suốt.

### Giai đoạn F — Hoàn thiện và bàn giao
Chạy toàn bộ bài kiểm thử bắt buộc; sửa lỗi lặp tới khi flow cốt lõi sạch; đo hiệu năng và kiểm tra bảo mật triển khai; tài liệu setup và báo cáo trung thực.

Checklist hoàn tất:
1. `index.php` ở root; route đúng; file riêng tư không truy cập qua HTTP.
2. Toàn bộ dữ liệu nguồn được nhập hoặc cách ly có lý do, đối chiếu count/relations và import idempotent.
3. Mỗi nghĩa có phân loại/ước lượng hoặc trạng thái chưa xác minh, thứ tự nội bộ tái lập; không giả chuẩn CEFR cho dữ liệu thiếu.
4. Bài học có trình tự và checkpoint; scheduler đúng; không ghi đôi progress.
5. Google login/onboarding lưu được và không ghi đè hồ sơ tùy chỉnh.
6. Guided tour đúng vị trí, bỏ qua/xem lại được; từ chối mic vẫn học được.
7. Audio và pronunciation UI phản ánh đúng khả năng thực; không bịa điểm.
8. 9router cấu hình trong admin, không lộ key; AI lỗi không làm ngừng học.
9. Email có queue/dedupe/unsubscribe và môi trường test an toàn.
10. Landing đẹp, SEO server-rendered, animation cuộn hai chiều, reduced motion và mobile hoạt động.
11. SPA/PWA không blank khi deep link/update; cache không lộ dữ liệu giữa user.
12. Giao diện sạch ở các breakpoint, thao tác nhanh và loading nhất quán.
13. Có test/report/screenshots/performance evidence thật và ghi rõ phần blocked.
14. Không có TODO cốt lõi, nút chết, số liệu giả, lời hứa chất lượng/hiệu năng chưa đo hoặc tích hợp giả.

## 36. Cách báo cáo trong quá trình làm và khi kết thúc

Trong khi làm, cập nhật ngắn bằng ngôn ngữ người dùng: đã có luồng nào, phát hiện vấn đề gì, đang sửa gì. Không chỉ liệt kê tên file. Khi gặp thiếu key hoặc asset, tiếp tục phần độc lập và lưu dependency.

Kết thúc bàn giao:
- Tóm tắt tính năng chạy thật và các URL có thể mở.
- Cách setup/run/test/deploy bằng lệnh tái lập được.
- Số liệu import/phân loại thực, giấy phép và giới hạn chất lượng còn lại.
- Bộ screenshot các màn quan trọng, kết quả test và hiệu năng với điều kiện đo.
- Tích hợp nào đã kiểm tra live, tích hợp nào mới qua contract/fake-provider tests và vì sao.
- Secrets/assets/DNS nào người vận hành cần điền; không yêu cầu người dùng đi sửa các lỗi logic mà AI có thể tự sửa.
- Không nói “hoàn thành 100%” nếu còn phần chưa làm hoặc chưa kiểm tra.

**Hãy bắt đầu bằng kiểm tra môi trường, lập ma trận yêu cầu, đọc schema/license dữ liệu, thiết kế UI tokens và xây một luồng học xuyên suốt; sau đó tiếp tục triển khai toàn bộ các giai đoạn đến khi đạt tiêu chí nghiệm thu.**

# HẾT PROMPT

---

Ghi chú cho chủ dự án: API Google/9router/email/pronunciation và file loading.svg gốc là các đầu vào cấu hình của môi trường triển khai. Prompt không mặc định đã có quyền truy cập đường dẫn Windows hoặc các dịch vụ đó. Các tài liệu tham khảo được đối chiếu ngày 22/12/2026; AI triển khai cần kiểm tra phiên bản thực tế trước khi chọn thư viện hoặc endpoint.


## Quy tắc commit (bắt buộc)

- Sau mỗi lần code xong, luôn viết sẵn message commit dạng Conventional Commits `type(phạm vi): mô tả` (type: feat, fix, refactor, docs, test, chore, perf, style) và đưa vào đoạn chat.
- Chia thay đổi thành nhiều commit theo từng tính năng/phạm vi nếu cần, kèm lệnh `git add` tương ứng.
- TUYỆT ĐỐI không tự chạy `git commit`/`git push`; người dùng tự gửi lệnh.

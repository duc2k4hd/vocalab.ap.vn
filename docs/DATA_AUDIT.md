# Kiểm toán dữ liệu VocaLab

Đo ngày 22/12/2026, MySQL 9.1.0, PHP 8.5.10. Bằng chứng máy đọc: [snapshot](evidence/report-snapshot.json), [đối chiếu nguồn](evidence/dictionary-audit.json). Đây là kiểm tra độ đầy đủ và tính toàn vẹn, không phải chứng nhận mọi bản dịch đúng.

Nguồn: https://github.com/skypediacode/english-vietnamese-dictionary, commit `68a5594836e6df8a3fab6eae5efda870ec8044f1`. File thực tế nằm ở root repo upstream. Bản tải CLI và `docs/dictionary_en_vi.db` người dùng cung cấp có cùng SHA256 `0166ecc317694b8cc210b634689b42302a7a4b11188c8810df31f5b5a90cd791`, kích thước 44.953.600 byte. SQLite nguồn mở chỉ đọc; raw JSON từng bản ghi và ID nguồn được giữ riêng trong MySQL.

| Thành phần | Nguồn | Nhập | Cách ly | Bỏ qua |
|---|---:|---:|---:|---:|
| Mục từ | 106.555 | 106.555 | 0 | 0 |
| Định nghĩa | 160.139 | 160.139 | 0 | 0 |
| Liên kết từ–nghĩa | 177.683 | 177.683 | 0 | 0 |
| Câu ví dụ trên liên kết | 177.683 | 177.683 | 0 | 0 |
| Phiên âm/vùng giọng | 110.506 | 110.506 | 0 | 0 |

Canonical hash raw của cả bốn bảng nguồn khớp toàn bộ bản ghi đã nhập. Các ca fixture riêng kiểm tra ID 0, lỗi khóa ngoại được quarantine, pause/resume, nhập lại không trùng, source staging/activation rollback và giữ override/progress. Không dùng fixture làm dữ liệu production.

177.683 nghĩa có vị trí xếp hạng duy nhất từ 1 đến 177.683. Có 153.993 nghĩa heuristic `internal-2`, 23.690 tham chiếu CEFR-J theo headword + POS. Tất cả vẫn `unverified`; CEFR của từng nghĩa đều NULL. `internal-2` dùng đặc trưng bất biến từ từ/định nghĩa/POS, stable sense ID để phá hòa; không phụ thuộc trường kind có thể chuẩn hóa lại. Kết quả đã được biên tập duyệt không bị classifier ghi đè.

CEFR-J Wordlist 1.5 của Yukio Tono/TUFS, qua Open Language Profiles: commit `d4e45b75b38f27b30dfc5c44d8c571aec7e7092f`, 7.799 dòng, SHA256 `b0dd3c635f1c9a4fdf1490c7e5b7c48e8bbe55b652ad0c9860a95f98e10ae498`. Điều khoản cho phép nghiên cứu/thương mại với citation tại [CEFRJ-TERMS](licenses/CEFRJ-TERMS.md). Chưa có nguồn tần suất spoken/written bổ sung đã nhập; không suy diễn số liệu tần suất.

Chương trình công bố hiện tại: Foundation v5, 12 bài / 296 bước / 40 nghĩa, gồm chào hỏi, gia đình, đồ ăn, hoạt động, đại từ, số, thời gian và đồ vật; 4 checkpoint. Mỗi mapping chọn sense ID cụ thể, ví dụ Anh–Việt biên soạn riêng. Phiên bản cũ được lưu trữ, không xóa tiến độ. Đã mở rộng thêm 18 bài phổ thông (444 bước/60 nghĩa) và 9 bài chuyên ngành (222 bước/30 nghĩa): tổng 39 bài/962 bước/130 nghĩa. Các mức A1–C2 là mục tiêu tác vụ của unit khởi đầu, không phải CEFR xác minh cho nghĩa hay khóa học toàn diện. 13 chủ đề gắn đúng 130 nghĩa đã chọn.

Các vấn đề chất lượng đã thấy: nhiều IPA/ví dụ nguồn có dấu hiệu sinh tự động; nghĩa `bread` động từ và ví dụ `eat` có lỗi đáng nghi; `I` bị gắn POS `name`; `table` gộp “cái bàn; bảng biểu” trong một nghĩa. Foundation dùng nghĩa/ngữ cảnh được chọn rõ và nhãn sử dụng riêng; dữ liệu raw không bị sửa để che các lỗi này. IPA của heteronym như lead/read vẫn ở cấp mục từ nếu nguồn không có mapping nghĩa–cách đọc: UI không khẳng định mọi IPA đều đúng cho mọi nghĩa, có công cụ mapping theo source+sense+accent+voice+IPA và hàng đợi tạo trước, nhưng chưa có mapping chất lượng audio được xác minh live trên toàn corpus.

Giấy phép dữ liệu theo công bố nguồn: CC BY-SA 4.0; giữ nguyên [LICENSE](licenses/DICTIONARY-LICENSE.txt), [ATTRIBUTION](licenses/DICTIONARY-ATTRIBUTION.md) và `/credits`. Attribution gồm Skypedia, MinhQND, Wiktionary và các upstream được nguồn ghi nhận; OVDP GPLv2 được ghi là tham chiếu, không suy ra mọi nguồn có cùng giấy phép. Export ZIP kèm giấy phép, attribution, manifest và bốn bảng dữ liệu công khai; không chứa tài khoản/ghi chú người học. Giấy phép dữ liệu tách khỏi quyền sở hữu mã ứng dụng.

Chạy lại: `php bin/console dictionary:audit`, `php tools/report-snapshot.php`, `php tests/import-pipeline.php`. Không sửa bản SQLite đã pin dưới cùng source version; importer sẽ từ chối checksum thay đổi.

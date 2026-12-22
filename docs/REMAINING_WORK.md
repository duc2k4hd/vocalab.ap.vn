# Phần chưa nghiệm thu

Ứng dụng có dữ liệu thật và các luồng học chạy được. Các phần dưới đây chưa được nghiệm thu toàn bộ; mã adapter hoặc kiểm thử bằng provider giả không thay thế kết quả live.

| Phụ thuộc | Trạng thái và ảnh hưởng |
|---|---|
| Google live | Cấu hình đã có và được giữ nguyên. SDK/state/nonce/PKCE, callback âm tính, chính sách cùng subject và return path đã kiểm thử. Chưa có consent/token callback thành công bằng người dùng tương tác. |
| 9router live | Chưa có cấu hình URL/model/key đầy đủ. Chat/SSE/budget/fallback/capability probes/idempotency đã thử qua provider kiểm thử riêng; chưa xác minh model/usage/chất lượng/chi phí live. |
| Azure live | Chưa có provider/region/key. Ghi âm/giải mã/nghe lại, mapping sense–accent–voice–IPA, SSML, cache, quota và job tạo trước đã có. Chưa nghe/duyệt chất lượng audio thật hoặc đánh giá phát âm live. Không có mapping audio được tự duyệt hàng loạt. |
| SMTP/DNS | Chưa có transport thật; live tắt. Có 7 template, sender/reply-to, preview, outbox/test/retry/security/support. Cần SMTP và SPF/DKIM/DMARC thật; chưa kiểm tra delivery/bounce/webhook/Gmail/Outlook. |
| Thiết bị/production | Chưa thử iOS/Android thật, bàn phím ảo, thu hồi mic trên thiết bị, screen reader toàn app; chưa TLS/proxy/VPS/DNS production. WebKit emulation không phải iPhone thật. |

Các yêu cầu cần nội dung hoặc kiểm định thêm:

- Chương trình hiện có 39 bài / 962 bước / 130 nghĩa: 30 bài phổ thông (740 bước), 9 bài chuyên ngành (222 bước). A1–C2 là mức mục tiêu giao tiếp của các unit khởi đầu, chưa phải khóa học toàn diện hoặc chứng nhận CEFR. Ngân hàng câu/ngữ pháp và toàn bộ nội dung cần thẩm định sư phạm độc lập; không sinh hàng loạt bài kém chất lượng để đủ số lượng.
- Có 4 cặp âm và hướng dẫn khẩu hình để ghi/nghe lại, chuyển câu sang luyện nói thật. Chưa có khóa ngữ âm đầy đủ hoặc chuyên gia thẩm định độc lập. Giọng browser chưa được dùng để chấm bài nghe cặp âm.
- Chưa nhập nguồn tần suất spoken/written được cấp quyền. 13 chủ đề hiện gắn 130 nghĩa chọn lọc; phần lớn corpus còn chưa gắn chủ đề. CEFR-J chỉ là tham chiếu headword/POS; CEFR từng nghĩa vẫn NULL.
- Gói offline opt-in đã triển khai và kiểm thử mất mạng thật: 3 gói / 20 MB / 7 ngày, queue câu trả lời, sync qua server, xử lý xung đột và xóa theo tài khoản. Còn kiểm tra update/PWA/storage pressure trên thiết bị thật, không được coi test desktop là đủ.
- Landing shared word qua 4 giai đoạn, scroll hai chiều, mobile controls, reduced-motion và no-JS đã kiểm thử. Còn profiling điện thoại yếu thực tế và kiểm tra đầy đủ mọi trạng thái tương tác/accessibility.
- Runtime flags/defaults/retention/quota, visual editor/version/clone, topic, model budget/probes, mail templates và audio mapping có mã và kiểm thử. Còn kiểm tra vận hành end-to-end với dịch vụ thật; TTS đo request/ký tự, email đo trạng thái SMTP, không khẳng định đã đối soát hóa đơn tiền thật.

loading.svg gốc đã tích hợp; không còn bị chặn asset. Không thay DNS, publish production hoặc gửi email thật hàng loạt. Xem TEST_REPORT.md và evidence để phân biệt lần kiểm thử mới, kết quả lịch sử và phạm vi còn mở.

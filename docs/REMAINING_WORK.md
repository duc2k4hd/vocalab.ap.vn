# Phần chưa nghiệm thu

Ứng dụng đã có luồng học thực tế và toàn bộ từ điển, nhưng chưa đạt toàn bộ đặc tả. Các mục dưới đây vẫn là yêu cầu còn mở; không được coi là đã hoàn thành chỉ vì có adapter hoặc màn hình.

| Mục | Trạng thái và ảnh hưởng |
|---|---|
| Google login live | Cấu hình Google hiện có và đã giữ nguyên. Redirect Google, state/nonce/PKCE và callback âm tính đã thử. Consent/token callback thành công, expired token/replay theo provider thật chưa thử bằng tài khoản tương tác. |
| 9router live | Thiếu API key/model hoạt động. Adapter, SSE, quota và lỗi đã qua contract provider độc lập. Chưa xác nhận model/capability/usage/chi phí thực tế. |
| Azure Speech/TTS live | Thiếu region/key dùng được. Có upload/giải mã/ghi âm/nghe lại thật, adapter assessment/TTS/cache và ưu tiên cloud trong bài; chưa có điểm/provider voice live được xác minh. |
| SMTP/DNS | Live mail tắt; thư thử là dry_run. Cần SMTP thật và SPF/DKIM/DMARC theo nhà cung cấp. Chưa thử delivery/bounce/webhook hoặc Gmail/Outlook thực. |
| Thiết bị/production | Chưa thử điện thoại iOS/Android thật, bàn phím ảo và quyền mic bị thu hồi giữa phiên trên thiết bị; chưa triển khai TLS/proxy/VPS/DNS production. WebKit desktop không đại diện iPhone thật. |

Những phần sau **không phải chỉ thiếu key** và còn cần triển khai/biên tập thêm:

- Chương trình A1–C2/chuyên ngành, ngân hàng câu/ngữ pháp và minimal pairs được biên tập đầy đủ. Hiện công bố 12 bài Foundation; kho từ điển lớn không thay thế chương trình học. Trình soạn version thủ công và pipeline AI nháp đã có, không tự xuất bản hàng loạt.
- Gói bài/audio offline opt-in với TTL/dung lượng/xóa gói và đồng bộ câu trả lời offline. Hiện PWA chỉ cache tài nguyên tĩnh và trang hướng dẫn mất mạng; học chính thức cần mạng.
- Tần suất spoken/written từ nguồn được cấp quyền, taxonomy chủ đề và filter chủ đề đầy đủ. CEFR-J là tham chiếu headword/POS, không phải CEFR đã duyệt cho từng nghĩa.
- Motion landing có connector hai chiều, chips và sticky preview nhẹ; chưa có đầy đủ shared-element morph qua nghe → nói → lịch ôn như storyboard. Chưa có đo animation trên điện thoại yếu thật.
- Admin có nghiệp vụ cốt lõi nhưng chưa đủ tất cả công cụ nâng cao: trình biên tập trực quan thay JSON, voice/heteronym mapping, quản lý template bảo mật/hỗ trợ, feature flags/branding/retention có UI đầy đủ, ngân sách tiền theo bảng giá model và mọi capability model tự chẩn đoán. Hiện quota request/tokens là giới hạn chính; không khẳng định đã đo chính xác chi phí tiền.
- Kiểm định sư phạm độc lập cho toàn bộ nội dung, kiểm tra screen reader thủ công toàn app, mọi trạng thái lỗi/loading ở mọi breakpoint, update/account-switch/offline conflict trên thiết bị thật. Axe các trang đã thử không đồng nghĩa chứng nhận toàn bộ WCAG 2.2 AA.

`loading.svg` gốc đã tìm được và tích hợp; không còn bị chặn asset này. Chưa publish production, thay DNS hoặc gửi email production hàng loạt. Các đầu vào cấu hình không được đưa vào gói mã nguồn bàn giao.

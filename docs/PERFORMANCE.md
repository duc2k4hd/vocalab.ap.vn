# Hiệu năng đã đo

Đo 2026-12-22T14:22:16.455Z, local Windows, AMD Ryzen 7 7800X3D 8-Core Processor, 16 luồng logic, 31.2 GiB RAM, Apache 2.4/64 threads, PHP 8.5.10, MySQL 9.1, loopback. Dataset 106.555 mục từ/177.683 nghĩa. Không phải cấu hình VPS nhỏ hoặc cam kết năng lực production. Import fixture DB riêng có chạy đồng thời một phần trong phép đo cuối; đây là kết quả quan sát, không phải benchmark môi trường sạch.

| API | Requests | Users đồng thời | p50 ms | p95 ms | Lỗi |
|---|---:|---:|---:|---:|---:|
| lesson-read-first | 50 | 50 | 88.2 | 92.4 | 0 |
| lesson-read-warm | 250 | 50 | 40.5 | 52.3 | 0 |
| dictionary-prefix-first | 50 | 50 | 38.7 | 40.5 | 0 |
| dictionary-prefix-warm | 250 | 50 | 34.5 | 46.2 | 0 |
| review-submit | 50 | 50 | 98.7 | 110.4 | 0 |

650 requests với 50 cookie sessions riêng. First là vòng đầu của tiến trình, DB/OS cache chưa xóa, không phải cold disk. Warm là 5 vòng tiếp theo. Chạy php tests/load-setup.php → node tests/load.mjs → php tests/load-setup.php cleanup. [JSON](evidence/load-results.json).

Lighthouse 2026-12-22T14:22:24.547Z, local Apache, Chromium mobile 390×844, simulated throttling mặc định: performance 100, accessibility 100, best-practices 100, seo 100. LCP 901ms; CLS 0.0062; TBT 0ms. Chạy node tests/lighthouse.mjs; [summary](evidence/lighthouse-summary.json), raw output/playwright/lighthouse-mobile.json. Chưa có field INP/CrUX hoặc đo mạng di động/animation trên điện thoại yếu thật.

JS thực sự request với context mới, SW bị chặn; body từng file gzip lại bằng Node mặc định, Content-Encoding thực cũng ghi lại:

| Trang | JS requests | Tổng gzip | Budget |
|---|---:|---:|---:|
| / | 2 | 12025 bytes | 150000 bytes |
| /app | 7 | 48253 bytes | 200000 bytes |

Chạy node tests/bundle.mjs; [chi tiết](evidence/bundle-results.json). Route lazy split; không đưa SQLite/toàn bộ dictionary vào frontend. Độ trễ provider AI/Speech không gộp vào API nội bộ. Gzip quan sát trên Nginx test; cần đo lại TLS/compression/CDN khi triển khai thật.

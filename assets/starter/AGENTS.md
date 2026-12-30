# Landing page và hộp thư khách hàng

Đọc config/site.json, các template resources/*.twig và yêu cầu của chủ dự án trước khi sửa. Giữ luồng Slim 4 → Twig → Alpine.js 3, Tailwind 4 và PDO SQLite trừ khi người dùng chọn thay đổi.

- Chốt phạm vi và tiêu chí nghiệm thu một lần. Dùng BMAD khi cần phân tích, UI UX Pro Max với html-tailwind cho UX, Superpowers cho test và triển khai nếu các skill này có sẵn. Giữ tài liệu hiện có làm chuẩn.
- Dùng config/site.json cho mẫu ban đầu. Sau khi xuất bản, chỉnh trong Trang đích. Kiểm tra nháp và không tự xuất bản lên trang thật. Khi đổi class, chạy npm ci rồi npm run build. Giữ public/app.css, public/alpine.js và public/sortable.js trong bản phát hành.
- Chạy python tests/smoke.py với PHP 8.3+, pdo_sqlite và mbstring. Bài test tạo bản sao tạm, không dùng dữ liệu trong storage. Nếu dùng PHPUnit hoặc Playwright, cũng cách ly dữ liệu kiểm thử.
- Chỉ phục vụ public/ tại gốc tên miền. Đặt storage ngoài web root. Không đưa mật khẩu, CSV, nhật ký hay cơ sở dữ liệu vào Git. Không thay admin hay xóa dữ liệu khi cập nhật.
- Giao diện tiếng Việt, mã nguồn dùng tên tiếng Anh. Không tạo lời chứng thực, giá hoặc số liệu kinh doanh chưa được cung cấp.

Khi có yêu cầu VietQR, xem mục VietQR trong HUONG-DAN.md. Giữ cấu hình nhận tiền trong storage/vietqr.json, không đưa vào Git hoặc phiếu. QR không xác nhận thanh toán. Chạy php tests/vietqr.php, kiểm thử form trên bản tạm và không tự bật QR thật.

Giữ admin có tổng quan, báo cáo, danh sách, lịch hẹn, Trang đích, Vận hành, SMTP, thùng rác và cài đặt. Định nghĩa thống kê trong HUONG-DAN.md. Không hiển thị số liệu giả. Khi đổi giao diện admin, kiểm tra public/admin.css và public/admin.js. Đối chiếu số liệu với đăng ký thật trên cơ sở dữ liệu kiểm thử. Đảm bảo trạng thái trống, lọc theo ngày UTC+7, màn hình nhỏ và CSV đã lọc hoạt động.

V3 dùng src/Sections.php cho dữ liệu khối, resources/section.twig cho phần công khai và public/builder.js cho trình biên tập. Đọc mục Thư viện khối V3 trong HUONG-DAN.md. Giữ khả năng đọc các phiên bản V2. Khi đổi khối, chạy composer test và python tests/studio.py, kiểm tra thứ tự, biểu mẫu, giới hạn, giao diện điện thoại và khôi phục.

Khi cần thu thập yêu cầu, dùng examples/PHIEU-YEU-CAU.md, hỏi nhóm nhỏ, tận dụng thông tin đã có. Phiếu riêng và checklist ở /admin?tab=setup. Không công khai ghi chú nội bộ. Có thể dùng php bin/ready.php và php bin/brief.php --check để kiểm tra. Luôn giữ ranh giới giữa dữ liệu ví dụ, thông tin công khai và dữ liệu thật.

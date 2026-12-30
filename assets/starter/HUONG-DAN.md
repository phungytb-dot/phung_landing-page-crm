# Chạy nhanh

Yêu cầu PHP 8.3 trở lên với pdo_sqlite, mbstring và session. Từ thư mục dự án, chạy

    php -S 127.0.0.1:8080 -t public public/index.php

Mở http://127.0.0.1:8080/ và http://127.0.0.1:8080/admin. Đăng nhập bằng email trong storage/admin.email và mật khẩu trong storage/first-login.txt. Địa chỉ mặc định của bản mẫu là admin@example.com nếu chưa chọn địa chỉ riêng. Lưu vào trình quản lý mật khẩu trước lần đăng nhập thành công đầu tiên vì ứng dụng sẽ xóa file này. Nếu mất mật khẩu, chủ máy có thể chạy php bin/admin.php --reset để thay mật khẩu và vô hiệu phiên cũ.

Chỉnh nội dung trong mục Trang đích. config/site.json chỉ cấp nội dung ban đầu. Khi đã xuất bản, SQLite lưu và cung cấp nội dung. Các tiêu đề, thương hiệu và nội dung ban đầu đều là ví dụ. Muốn thay thiết kế, sửa resources/*.twig và resources/app.css, chạy npm ci và npm run build. Khi clone mã từ Git, dùng composer install để khôi phục vendor và php bin/admin.php để khởi tạo admin nếu chưa có. Chạy python tests/smoke.py để thử luồng chính trên bản sao tạm.

# Trước khi công khai

- Thay toàn bộ nội dung minh họa. Xác nhận thông tin liên hệ, mục đích thu thập, thời hạn lưu và cách yêu cầu xóa dữ liệu. Kiểm tra chính sách riêng tư cho trường hợp của bạn.
- Dùng máy chủ HTTPS với document root trỏ chính xác tới public/ ở gốc tên miền. PHP -S chỉ dùng phát triển. Apache cần mod_rewrite và AllowOverride phù hợp. Với Nginx chuyển URL chưa có tệp về index.php. Không tải cả thư mục dự án vào web root.
- Tạo admin riêng trên máy chủ qua php bin/admin.php --email=owner@example.org, thay bằng địa chỉ quản trị của bạn. Không chuyển dữ liệu thử, mật khẩu, file first-login.txt hoặc cookie sang production. Đặt quyền đọc ghi storage chỉ cho tài khoản vận hành phù hợp, bảo vệ bản sao lưu, thử khôi phục định kỳ. Dùng SQLite backup khi dữ liệu đang được ghi.
- Kiểm tra phiên bản thư viện, composer audit, npm audit, trạng thái HTTPS và cấu hình reverse proxy. Ứng dụng giới hạn theo REMOTE_ADDR, nhiều người dùng chung IP có thể bị giới hạn chung. Múi giờ báo cáo UTC+7, CSV xuất thời gian UTC. Một tài khoản quản trị. Thông báo email qua SMTP mặc định tắt.

# Danh tính quản trị

- Mở Cài đặt để thay email bằng cách nhập địa chỉ mới và mật khẩu hiện tại. Email dùng để đăng nhập tách biệt với tài khoản SMTP và địa chỉ nhận thư. Hệ thống không gửi mã xác minh.
- Bản nâng cấp từ phiên bản chỉ có mật khẩu cần chạy php bin/admin.php --email=owner@example.org với địa chỉ thực tế trước khi đăng nhập. Lệnh giữ nguyên mật khẩu và không sửa dữ liệu khách hàng. Lệnh --reset dành riêng cho việc đặt lại mật khẩu.
- Khi thay email hoặc mật khẩu, các phiên cũ sẽ phải đăng nhập lại.

# Hướng dẫn quản trị

- Tổng quan hiển thị 30 ngày gần nhất, kể cả hôm nay. Nhấn khoảng ngày để chọn nhanh hôm nay, 7/30/90 ngày, tháng này hoặc tối đa 366 ngày tùy chọn. Kỳ so sánh có số ngày bằng kỳ đã chọn và nằm ngay trước kỳ đó. Đ.% là chênh lệch điểm phần trăm. Dấu gạch ngang thể hiện thiếu mẫu số.
- Báo cáo tính theo ngày tạo đăng ký, UTC+7. Lượt xem là số yêu cầu tải trang chủ gồm cả lần tải lại, không phải người dùng duy nhất. Chỉ lưu bộ đếm theo ngày, nguồn và chiến dịch cho chỉ số này. Lượt xem cũ trước khi có bộ đếm không thể khôi phục. Tỷ lệ gửi form lấy số đăng ký từ form chia cho số lượt xem trong kỳ, không theo dấu từng cá nhân.
- Tỷ lệ chốt là đăng ký đang ở trạng thái Đã chốt chia tổng số đăng ký, gồm cả khách nhập tay. Nếu đổi trạng thái, số liệu của kỳ đăng ký cũng thay đổi. Giá trị giao dịch do quản trị viên nhập và chỉ cộng vào tổng khi đã chốt. Chi phí quảng cáo nhập tay. Chưa có đối soát thanh toán.
- Lịch hẹn dùng giờ Việt Nam, chỉ hiện bản ghi có thời gian hẹn và chưa chốt hoặc từ chối. Nhấn chuông để xem lịch quá hạn. Mở tên khách để thay giờ hẹn hoặc xóa giờ và lưu. Chưa gửi thông báo ra ngoài.
- Ctrl+K mở tìm nhanh. Dùng trang Khách hàng để lọc ngày, trạng thái, nguồn hoặc chiến dịch. CSV xuất toàn bộ kết quả theo bộ lọc, không chỉ trang đang mở. Thùng rác hỗ trợ khôi phục. Cài đặt cho phép đổi mật khẩu.
- Khi cập nhật từ mẫu cũ, sao lưu SQLite trước. Giữ nguyên storage, kiểm tra thay đổi riêng trong config và templates, không thay cả thư mục ứng dụng đang dùng. Lần chạy đầu bổ sung cột và bảng nếu thiếu.

# Email SMTP

1. Bật OpenSSL cho PHP. Truy cập /admin?tab=smtp trong mục Email SMTP sau khi đăng nhập.
2. Điền tên máy chủ, cổng và chế độ theo nhà cung cấp. Chọn STARTTLS (thường là 587) hoặc SMTPS (thường là 465). Dùng thông tin xác thực SMTP hoặc mật khẩu ứng dụng phù hợp với nhà cung cấp. Chưa hỗ trợ đăng nhập OAuth.
3. Điền tên hiển thị, địa chỉ gửi đã được phép và một địa chỉ quản trị viên nhận thông báo. Lưu cấu hình, chọn Gửi email thử và kiểm tra hộp thư. Chỉ bật báo đăng ký mới sau khi đã xác nhận. Khi chỉnh tài khoản, máy chủ, cổng hoặc TLS, nhập lại mật khẩu.
4. Đăng ký mới từ form tạo một thông báo gồm mã đăng ký, không gửi thông tin cá nhân của khách. Thêm khách thủ công và gửi lại cùng form trong thời gian chống trùng không phát sinh thông báo. Ứng dụng ghi dữ liệu trước khi gửi thư. Gửi đồng bộ có thể làm chậm phản hồi khi nhà cung cấp chậm. Khi gửi thất bại, thông báo đăng ký vào hàng đợi. Xem mục Vận hành để đặt lịch thử lại.
5. Nhật ký hiển thị 8 lần gần nhất và lưu tối đa 100 lần. Trạng thái Đã tiếp nhận là phản hồi của máy chủ SMTP, chưa xác nhận thư đến hộp thư. Khi lỗi, kiểm tra cấu hình, chứng chỉ máy chủ và chính sách cho phép gửi thư của hosting.
6. Bảo vệ storage/smtp.key và cơ sở dữ liệu, lưu bản sao khóa riêng khi cần khôi phục. Nếu mất khóa, nhập lại mật khẩu và lưu lại. Không đưa khóa hoặc database vào Git. Chỉ cấu hình qua HTTPS hoặc trên máy cục bộ.

Kiểm thử tùy chọn bằng python tests/smtp.py với thư viện Python cryptography >= 41. Bài thử tạo chứng chỉ và máy chủ giả lập trên loopback, không dùng tài khoản thực.

# Trang đích

1. Vào /admin?tab=studio. Chọn một trong 10 mẫu nội dung, sửa tên thương hiệu, lời mời, nút bấm, quyền riêng tư và câu đồng ý liên hệ. Kiểm tra từng nội dung trước khi công khai.
2. Chọn một trong ba bố cục, màu, kiểu chữ và thứ tự các khối. Ảnh dùng URL HTTPS hoặc tải lên JPEG, PNG, WebP tối đa 4 MB và 12 triệu điểm ảnh. Bật PHP GD có WebP và quyền ghi public/media để tải ảnh. Ảnh đã tải có thể truy cập qua URL ngay cả khi chưa xuất bản.
3. Lưu nháp rồi xem trước. Form xem trước bị khóa và lượt xem không đi vào báo cáo. Xuất bản để cập nhật ngay trang chính. Hệ thống giữ tối đa 20 bản công khai và hiển thị 10 bản gần đây. Khôi phục tạo nháp mới, cần xuất bản lại. Tránh mở nhiều tab sửa cùng lúc.
4. Chỉ nhập tên miền HTTPS khi đã triển khai tại gốc tên miền. Mặc định trang yêu cầu công cụ tìm kiếm bỏ qua. Khi có tên miền, kiểm tra canonical, mô tả, hình chia sẻ, JSON-LD, /robots.txt và /sitemap.xml. Chỉ thị lập chỉ mục không bảo vệ thông tin riêng tư.

# Báo cáo chuyển đổi

Từ lần nâng cấp, theo dõi số phiên mới, lượt mở trang có nhấn CTA, bắt đầu nhập và gửi thành công. Phiên bắt đầu lại sau 30 phút không mở trang. Mỗi loại sự kiện tính một lần trên mỗi lượt mở, theo ngày mở ở Việt Nam. Nếu người dùng chặn JavaScript, một số tương tác có thể thiếu. Không đồng nhất phiên với khách duy nhất.

Trong Báo cáo, nhập tổng chi phí VND theo ngày, nguồn và chiến dịch UTM. Lưu lại cùng bộ khóa sẽ thay thế số tiền, nhập 0 để xóa. Lọc đúng nhóm để xem chi phí trên form, chi phí trên lượt chốt và ROAS ước tính bằng giá trị đã chốt chia chi phí. Chưa đồng bộ tự động với nền tảng quảng cáo.

# Xác thực hai bước

Trong Cài đặt, thêm khóa tạm vào ứng dụng TOTP trong 10 phút. Dùng mã 6 chữ số đổi mỗi 30 giây và mật khẩu hiện tại để bật. Mỗi mã chỉ dùng một lần. Cần mã mới và mật khẩu để tắt. Đồng bộ giờ thiết bị. Khi mất thiết bị, chủ máy chủ có thể chạy php bin/admin.php --reset-2fa rồi đăng ký lại. Bảo vệ storage/security.sqlite như mật khẩu. Đây là tệp riêng, không nằm trong bản sao dữ liệu CRM.

# Vận hành

Xem /admin?tab=operations để theo dõi phiên bản dữ liệu, nhật ký, các lần gửi lại và bản sao lưu. Chạy lệnh từ thư mục dự án bằng tài khoản có quyền ghi storage.

    php bin/maintenance.php backup
    php bin/maintenance.php restore-copy "storage/backups/TEN-BAN-SAO.sqlite"
    php bin/maintenance.php retry-mail

Lệnh đầu tạo bản sao CRM trong storage/backups và kiểm tra tính toàn vẹn. Lệnh thứ hai kiểm tra bản sao rồi tạo storage/restored-*.sqlite, giữ nguyên dữ liệu đang chạy. Thử mở bản khôi phục trên môi trường tách biệt trước khi chuyển đổi. Khi khôi phục thực tế, dừng ghi, sao lưu trạng thái hiện tại và thay bộ SQLite đồng bộ, tránh trộn tệp WAL cũ. Lưu thêm cấu hình, ảnh public/media, thông tin đăng nhập, security.sqlite và khóa smtp.key ở nơi bảo mật ngoài máy chủ. Bảo vệ bản sao như dữ liệu gốc và đặt lịch dọn theo thời hạn lưu trữ.

Lệnh cuối có thể gửi email thật tới quản trị viên nếu thông báo đang bật. Chỉ đặt lịch sau khi kiểm tra cấu hình. Có thể dùng cron hoặc Task Scheduler mỗi 5 phút, tối đa 3 lần thử lại trên thông báo. Tự đặt lịch sao lưu riêng. Bộ cài không tự chạy tác vụ nền.

# Kiểm tra bản phát hành

Từ dự án mới, chạy python tests/smoke.py. Dùng Python có cryptography >= 41 cho tests/smtp.py và Playwright có Chromium cho tests/studio.py. Bài thử trình duyệt cần GD hỗ trợ WebP. Để chạy PHPUnit, dùng composer install rồi composer test trong bản phát triển. Khi triển khai, dùng composer install --no-dev từ tệp khóa hoặc thư viện đóng gói. Các bài thử không cần tài khoản admin thật.

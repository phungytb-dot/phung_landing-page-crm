# Chạy nhanh

Nếu dùng Codex, xem [hướng dẫn viết prompt để chỉnh trang, chạy thử và triển khai](https://github.com/phungytb-dot/phung_landing-page-crm/blob/main/references/PROMPTS.md). Với dự án đã tạo, bắt đầu từ mục chỉnh trang hiện có.

Sau khi đăng nhập, mở **Bắt đầu** để tạo nháp qua [phiếu triển khai](#phiếu-triển-khai) và xem dữ liệu mẫu theo ngành.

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

# VietQR

Mặc định không có QR. Dùng [tài liệu tích hợp VietQR](https://github.com/phungytb-dot/phung_landing-page-crm/blob/main/references/vietqr.md) khi cần nhận cọc hoặc hướng dẫn chuyển khoản. Xem thêm [thông số ảnh](https://developer.sepay.vn/vi/tien-ich-khac/tao-qr-code) và [ngân hàng](https://vietqr.app/banks.json).

1. Tạo storage/vietqr.json từ config/vietqr.example.json nếu chưa có. Giữ enabled=false khi chuẩn bị. Không sao chép tệp thật vào public hoặc Git.
2. Dùng php bin/vietqr.php --banks để tra mã. Điền acc dạng chuỗi, bank bằng mã hoặc BIN, amount là số nguyên VND dương hoặc null nếu người chuyển tự nhập. Kiểm tra quy tắc nội dung des nếu dùng VA. Không đưa dữ liệu cá nhân của khách vào nội dung.
3. Chạy php bin/vietqr.php --check. Để lấy liên kết ảnh hoặc tải, chạy lần lượt với --url hoặc --download. URL chứa thông tin nhận tiền. Không gửi liên kết cho người khác nếu chưa được phép.
4. Dùng ứng dụng ngân hàng đối chiếu người nhận, số tiền và nội dung trước khi bật. Khi enabled=true, API trả thông tin tài khoản sau lần gửi form hợp lệ. Khách bấm Xem mã VietQR mới gửi thông tin chuyển khoản tới vietqr.app để tải ảnh. Đặt enabled=false để tắt. Cấu hình dùng chung cho các lượt đăng ký.
5. Chạy php tests/vietqr.php để kiểm tra cục bộ. Chỉ ghi nhận tiền sau khi đối soát. Bộ kit không tự xác nhận giao dịch.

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

# Thư viện khối V3

Vào Trang đích → Bố cục trang → Thêm khối. Tìm tên có dấu hoặc không dấu. Chọn một khối để thêm vào cuối danh sách. Khối Thông báo được chèn đầu tiên. Khi ở đầu danh sách đang bật, nó xuất hiện phía trên thanh điều hướng.

| Nhóm | Các phần có sẵn |
|---|---|
| Dùng chung | Đầu trang, mở đầu, biểu mẫu, chân trang |
| Thu hút | Thông báo, đối tác và chứng nhận, vấn đề của khách hàng, giải pháp |
| Giới thiệu | Lợi ích, tính năng, quy trình, demo sản phẩm, thư viện ảnh, đối tượng phù hợp, bảng so sánh, trước và sau |
| Tin cậy | Đánh giá, dự án thực tế, số liệu nổi bật, đội ngũ và chuyên gia, cam kết |
| Chuyển đổi | Giá và ưu đãi, câu hỏi thường gặp, lời mời cuối trang |

- Bốn phần dùng chung có lối tắt riêng. Chỉnh hoặc ẩn thanh điều hướng trong Giao diện. Sửa mở đầu ở Nội dung. Trong Biểu mẫu chọn vị trí cạnh lời giới thiệu hoặc cuối trang, trường bắt buộc và thông báo thành công. Chỉnh chân trang ở Liên hệ.
- Có thể thêm tối đa 40 khối nội dung, mỗi khối tối đa 12 mục. Chọn tên để mở, nhập tiêu đề, mô tả và dữ liệu. Tùy chọn nền, bố cục và nhãn nút. Nút mặc định dẫn về cùng biểu mẫu. Nút demo mở liên kết HTTPS.
- Kéo tay nắm hoặc dùng mũi tên để thay đổi thứ tự. Tắt để ẩn nhưng giữ dữ liệu. Nhân bản để tạo bản độc lập rồi sửa. Chọn Xóa khối để loại khỏi bản đang sửa. Áp dụng mẫu ngành sẽ thay các khối đang biên tập, hãy lưu phần cần giữ trước.
- Xem thử cho phép kiểm tra nội dung chưa lưu ở chiều rộng cửa sổ, 768 hoặc 390 px, tối đa bằng màn hình hiện tại. Lưu nháp cho phép để trống mục đang soạn. Muốn xuất bản, điền đủ các dòng đang bật hoặc ẩn khối. Ảnh tải lên là công khai, kể cả khi chỉ lưu nháp. Dùng hai ảnh cùng góc và tỉ lệ cho phần Trước và sau.
- Họ tên và đồng ý liên hệ luôn bắt buộc. Email hoặc điện thoại có thể để tùy chọn tùy cấu hình. Thông báo khi gửi thành công hiển thị trên trang. SMTP gửi thông báo đến quản trị viên. Chỉ xác nhận đã nhận yêu cầu khi chưa giữ chỗ hoặc chưa gửi tài liệu thật.
- Với dự án V2, sao lưu trước khi nâng cấp. Giữ storage, public/media và config/site.json. Đối chiếu thay đổi đã tùy chỉnh, cập nhật đồng bộ src, resources, public và các tệp khóa. Khởi động lại PHP và tải lại tab admin cũ. V3 đọc nội dung cũ trong editions mà không sửa bản đã lưu. Lần lưu tiếp theo dùng mảng sections. Không tự hạ phiên bản sau khi đã lưu khối mới.
- Khi viết mã cho dự án mới, lấy các trường hợp lệ theo Phung\Sections::catalog() trong src/Sections.php. Dùng type, active, heading, body, items và tùy chọn tone (plain, tint, ink), layout (grid, list, aside), button, a và b. Hai trường cuối đặt tiêu đề các cột so sánh. Kiểm tra bằng Sections::validate trước khi lưu. Chỉ công bố dữ liệu, logo và nhận xét được phép dùng.

# Phiếu triển khai

Sau khi đăng nhập, mở /admin?tab=setup. Có 6 bước gồm Mục tiêu, Nội dung, Đăng ký, Thương hiệu, Vận hành và Kiểm tra. Xem [bảy câu hỏi khởi đầu](examples/PHIEU-YEU-CAU.md). Phiếu cho phép lưu thiếu. Bấm Lưu phiếu trước khi rời trang. Bấm Tạo bản nháp để soạn trang từ các câu trả lời. Xem /admin/preview, hoàn thiện các khối trong Trang đích và chỉ xuất bản khi đã kiểm tra.

Nội dung ở bốn bước đầu có thể hiển thị công khai sau khi xuất bản. Phiếu, phần ghi chú nội bộ và các dấu kiểm được lưu ở bảng intake trong storage/database.sqlite. Phiếu chỉ có một bản hiện tại. Tải JSON về nếu cần giữ nhiều bản. Dữ liệu JSON có cả ghi chú nội bộ. Không đưa mật khẩu, khóa API, thông tin SMTP, dữ liệu khách hoặc hồ sơ sức khỏe vào phiếu. Không lưu bản phiếu đã điền trong public hay Git. Phiếu nhập vào thay câu trả lời trên màn hình và bỏ dấu kiểm. Bấm Lưu phiếu để ghi lại.

Có thể nhập một trong 10 tệp ví dụ ở examples. Tệp trống chứa 28 khóa. Bảy khóa cốt lõi gồm industry, brand, product, audience, outcome, cta, mode. Nếu muốn tạo nháp bằng dòng lệnh, lưu bản đã chỉnh trong storage/landing-brief.json và chạy từ thư mục gốc dự án.

    php bin/brief.php --check storage/landing-brief.json
    php bin/brief.php --draft storage/landing-brief.json
    php bin/ready.php

Lệnh kiểm tra phiếu dùng bộ nhớ tạm. Lệnh tạo nháp từ chối khi đã có phiếu hoặc nháp. Nếu cần thay nháp, xem nội dung đã lưu rồi thao tác trong Bắt đầu. Tạo lại từ phiếu sẽ dựng lại toàn bộ nháp và bỏ chỉnh sửa riêng trên bản nháp cũ. Trang đang chạy giữ nguyên đến khi xuất bản. Câu hỏi thường gặp trên trang chỉ lấy từ các cặp câu hỏi và trả lời đã điền.

Trước khi đưa lên hosting, dùng php -v và php --ini để kiểm tra đúng PHP 8.3+ dòng 8.x, chạy bin/ready.php rồi kiểm tra riêng phiên bản và quyền của máy chủ web. Trên Windows khi có nhiều PHP, dùng Get-Command php -All trong PowerShell và chỉ định đường dẫn php.exe phù hợp. Bảy dấu kiểm ở bước cuối là xác nhận thủ công. Hoàn tất phiếu không đồng nghĩa đã kiểm tra máy chủ thật, email hay bàn giao tài liệu.

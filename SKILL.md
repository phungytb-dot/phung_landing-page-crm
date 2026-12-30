---
name: landing-page-crm
description: "Hỏi đáp theo ngành, thu thập dữ liệu triển khai, tạo hoặc nâng cấp landing page thu khách hàng có form và admin xem dữ liệu, Mini CRM, quản lý lead hoặc đăng ký khóa học với PHP Slim, SQLite, Twig, Tailwind và Alpine.js. Dùng khi cần tạo mã VietQR, QR thanh toán chuyển khoản ngân hàng, nhận đặt cọc qua QR, website chạy được, bộ khởi tạo dự án hoặc bài thực hành Vibe Coding có luồng đăng ký tới admin. Không dùng cho yêu cầu chỉ viết quảng cáo, trang tĩnh thuần túy hay CRM độc lập không liên quan landing page."
---

# Landing Page + Mini CRM

Trả lời theo ngôn ngữ người dùng. Với yêu cầu tạo mới, bàn giao mã nguồn chạy được, kiểm thử luồng thật và đưa đường dẫn mở trang. Khi chỉ được hỏi cách làm hoặc đánh giá, trả lời đúng phạm vi. Không tự đăng lên hosting, gửi dữ liệu đi hay cài thêm skill trên máy.

## Cài đặt trọn bộ

Khi được yêu cầu cài đặt skill hoặc các bộ kỹ năng liên quan, chạy python "SKILL/scripts/install.py" từ bản đã giải nén (hoặc python3), sau đó thêm --check để kiểm tra. Thay SKILL bằng đường dẫn tuyệt đối của thư mục chứa file này. Bộ cài tự tải ba repo ở phiên bản xác định, kiểm tra nội dung và chỉ thêm các skill còn thiếu vào ~/.agents/skills. Không sửa bản có sẵn, không cài thêm vào một thư mục skill thứ hai khi đã đủ. Nếu không có mạng, mô tả phần chưa cài và cách thử lại. Người chỉ yêu cầu làm web có thể dùng bản mẫu ngay.

## Xác định phạm vi

- Đọc yêu cầu, chỉ dẫn dự án và cây thư mục. Nếu đã có ứng dụng, giữ stack và dữ liệu hiện có, chỉ sửa phần được yêu cầu. Không chạy bộ khởi tạo lên ứng dụng đã có.
- Khi tạo mới hoặc thu thập yêu cầu, đọc [phiếu hỏi đáp](assets/starter/examples/PHIEU-YEU-CAU.md). Ưu tiên câu trả lời và tài liệu người dùng đã cung cấp. Không hỏi lại dữ liệu đã biết. Nếu chỉ gọi tên skill, bắt đầu bằng câu hỏi ngắn về ngành, thương hiệu và sản phẩm. Nếu người dùng muốn xem ngay hoặc yêu cầu demo, dùng ví dụ phù hợp và ghi rõ phần minh họa.
- Hỏi tối đa ba câu trong một lượt. Lượt tiếp theo làm rõ đối tượng và kết quả. Sau đó hỏi về nút hành động và kênh liên hệ. Dùng câu hỏi gợi ý của ngành trong config/presets.json, khóa guide.hint. Chỉ hỏi thêm điều kiện, giá, hình ảnh và quy trình vận hành khi liên quan. Tránh dồn cả 28 trường vào một lần. Khi chưa có dữ liệu, để trống phần tùy chọn và đề xuất bản nháp ghi rõ giả định. Không đòi mật khẩu, khóa SMTP hay OTP.
- Tóm tắt câu trả lời, dữ liệu còn thiếu và việc xảy ra sau khi gửi form. Phân biệt dữ liệu công khai với thông tin vận hành. Không tự đưa ghi chú, ngân sách hoặc email quản trị lên trang.
- Mặc định một trang và một admin, họ tên và điện thoại bắt buộc, email và lời nhắn tùy chọn, đồng ý liên hệ, UTM, tìm kiếm, lọc, thêm và sửa hồ sơ, ghi chú, trạng thái, lịch gọi lại, giá trị giao dịch, thùng rác, khôi phục, đổi mật khẩu, phân trang và CSV. Điều chỉnh theo yêu cầu. Chỉ thêm tính năng như phân quyền, thanh toán hoặc tích hợp ngoài khi cần.
- Đọc [workflow](references/workflow.md) để chọn phần tương ứng của BMAD, UI UX Pro Max và Superpowers. Nếu thiếu một hoặc cả ba, áp dụng quy trình tại chỗ trong tài liệu đó. Không yêu cầu cài thêm hay chờ thiết lập chỉ để chạy mẫu.

## Tạo dự án mới

Thay SKILL bằng đường dẫn tuyệt đối của thư mục chứa file này, NEW bằng thư mục con mới trong vùng làm việc của người dùng. Không tạo dữ liệu trong thư mục skill. Dùng đường dẫn đã đặt trong dấu nháy kể cả khi có khoảng trắng.

    php "SKILL/scripts/create.php" --check
    php "SKILL/scripts/create.php" "NEW"

Bộ khởi tạo dùng PHP 8.3+ dòng 8.x, pdo_sqlite, mbstring, session và zip. Đã kèm thư viện PHP cùng CSS và JS biên dịch sẵn. Không cần internet cho bản mẫu. Nếu thiếu môi trường đọc mục dự phòng trong workflow. Bộ khởi tạo từ chối thư mục đã tồn tại. Khi người dùng yêu cầu ngay thư mục trống hiện tại, tạo ở thư mục tạm rồi chép vào đích sau khi kiểm tra xung đột kể cả file ẩn.

## Tạo nháp từ dữ liệu đã thu thập

- Khi cần phiếu, dùng NEW/examples/00-phieu-trong.json và 10 ví dụ trong NEW/examples. Điền bản riêng trong NEW/storage/landing-brief.json, giữ nguyên tên khóa. Không sửa ví dụ gốc hoặc đưa dữ liệu cá nhân vào Git.
- Với dự án mới, có thể chạy `php bin/brief.php --check storage/landing-brief.json` rồi `php bin/brief.php --draft storage/landing-brief.json` tại NEW. Lệnh tạo nháp không xuất bản. Khi đã có nháp hoặc phiếu thì chỉnh trong /admin?tab=setup hoặc /admin?tab=studio và giữ dữ liệu tùy chỉnh. Không dùng lệnh ghi đè. Không biến nhập liệu thành điều kiện bắt buộc để xem demo.
- Chạy `php bin/ready.php` và báo đúng phần chưa kiểm tra. Bàn giao đường dẫn Bắt đầu, xem trước, vị trí dữ liệu, việc còn thiếu và cách vận hành. Chỉ đánh dấu checklist sau khi thực sự kiểm tra.

## Đăng nhập quản trị

Bắt buộc kiểm tra cả email quản trị và mật khẩu phía máy chủ. Nếu người dùng đã chọn địa chỉ riêng, truyền --email=địa-chỉ khi chạy create.php. Với bản mẫu chưa có địa chỉ riêng, thông báo email mẫu admin@example.com. Không ghi địa chỉ riêng vào mã nguồn, tài liệu công khai hoặc Git. Email quản trị nằm trong storage/admin.email, độc lập với email SMTP. Khi nâng cấp phiên bản cũ chưa có file này, chạy php bin/admin.php --email=địa-chỉ từ thư mục dự án với email do chủ dự án cung cấp. Không dùng --reset khi chỉ đổi email. Kiểm tra thiếu hoặc sai một trong hai thông tin đều bị từ chối.

## Admin và thống kê

Giữ giao diện admin tiếng Việt trực quan trong assets/starter. Dùng layout có điều hướng, KPI, biểu đồ thời gian và cơ cấu nguồn, bộ lọc ngày, bảng khách hàng và ngăn chi tiết. Đọc assets/starter/HUONG-DAN.md cho công thức. Kiểm tra trang tổng quan, khách hàng, lịch gọi lại, báo cáo, thùng rác và cài đặt ở ít nhất một màn hình nhỏ và một màn hình lớn. Báo cáo phải bám dữ liệu SQLite, phân biệt lượt xem, số điện thoại khác nhau và số đăng ký. Kiểm tra lọc, so sánh kỳ, tỷ lệ gửi form và chốt, UTM, giá trị đã chốt, trạng thái không có dữ liệu và xuất CSV. Khi sửa giao diện, xem cả public/admin.css, public/admin.js và các template Twig. Không chèn dữ liệu demo vào ứng dụng bàn giao.

## Chuyển khoản ngân hàng bằng VietQR

Khi người dùng cần mã QR chuyển khoản, đặt cọc, thanh toán bằng tài khoản ngân hàng hoặc liên kết VietQR, đọc [hướng dẫn VietQR](references/vietqr.md) và dùng công cụ kèm theo. Có thể chỉ tạo liên kết theo yêu cầu mà không tạo website mới. Giữ QR tắt nếu chưa có yêu cầu.

- Làm rõ ngân hàng, số tài khoản hoặc VA, số tiền VND cố định hay khách tự nhập, nội dung và vị trí hiển thị. Để chủ tài khoản nhập dữ liệu trong storage/vietqr.json theo mẫu config/vietqr.example.json. Không đọc, in hay gửi thông tin tài khoản thật ra ngoài nếu không cần. Không hỏi thông tin xác thực ngân hàng.
- Tra [banks.json](https://vietqr.app/banks.json), đối chiếu BIN và dùng [tài liệu SePay](https://developer.sepay.vn/vi/tien-ich-khac/tao-qr-code). Ảnh dùng https://vietqr.app/img. Tại website chạy php bin/vietqr.php --banks và --check. Nếu chỉ tạo mã, có thể dùng assets/starter/src/VietQr.php trực tiếp với cấu hình riêng qua PHP, không ghi cấu hình vào thư mục skill.
- Chỉ bật QR sau form khi chủ tài khoản muốn công khai thông tin nhận tiền. Không đưa dữ liệu khách vào URL. QR là yêu cầu chuyển khoản, không chứng minh đã thu tiền. Không tự ghi doanh thu hoặc đổi trạng thái khách. Kiểm tra bằng php tests/vietqr.php và báo rõ giới hạn đối soát.

## Email SMTP

Giữ trang Email SMTP ở /admin?tab=smtp, dùng nhóm route Slim được bảo vệ bằng xác thực và CSRF, Twig, PHPMailer và TLS. Mặc định tắt thông báo. Không tự gửi email ra ngoài, không hỏi mật khẩu trong trò chuyện. Chủ tài khoản nhập trực tiếp ở admin. Lưu đăng ký trước khi gửi và không gửi lại cho bản ghi trùng. Xem assets/starter/HUONG-DAN.md để cấu hình. Khi thay logic email, chạy python tests/smtp.py trên môi trường có cryptography >= 41, không dùng hộp thư thật.

## Biên tập và vận hành

- Với dự án đã xuất bản, dùng Trang đích (/admin?tab=studio) để chỉnh nháp. Không dùng config/site.json để ghi đè nội dung đã lưu. Có 10 mẫu nội dung, ba bố cục và 24 loại khối. Đọc mục Thư viện khối V3 trong assets/starter/HUONG-DAN.md. Dùng src/Sections.php làm chuẩn kiểu dữ liệu. Chọn khối theo mục tiêu, chỉ thêm đánh giá, chứng nhận, giá hoặc kết quả đã được xác nhận. Không đưa số liệu CRM lên trang công khai. Với ebook qua email, chọn email bắt buộc và xác minh cách giao tài liệu. Không hứa tự gửi sách qua SMTP quản trị. Xác nhận mục đích thu dữ liệu. Chỉ xuất bản khi được yêu cầu, chỉ đặt tên miền khi đã biết địa chỉ HTTPS chính thức.
- Kiểm tra GD có WebP khi tải ảnh, OpenSSL khi cấu hình SMTP. Bảo vệ storage/security.sqlite, khóa SMTP và ảnh của dự án. Không đọc hoặc chụp khóa TOTP. Tùy chọn xác thực hai bước nằm trong Cài đặt. Báo cáo có chi phí nhập tay và ROAS ước tính. Không tự kích hoạt gửi mail, lịch chạy nền hoặc ghi đè bản thật khi thử khôi phục.
- Với nâng cấp skill đã được yêu cầu, chạy bản giải nén mới với --update-kit để cất bản cũ riêng. Việc này không nâng cấp website đã tạo. Khi thay đổi chức năng, chạy bộ kiểm thử tương ứng trong HUONG-DAN.md, gồm tests/studio.py cho thao tác trình duyệt và composer test cho các lớp PHP.

## Hoàn thiện

1. Khi không dùng phiếu hay nháp, chỉnh NEW/config/site.json gồm thương hiệu, tiêu đề, lời hứa cụ thể, CTA, mục đích liên hệ, lợi ích và FAQ. Không bịa đánh giá, bằng chứng, học phí, cam kết hay số liệu. Với sản phẩm mới, tùy biến bố cục, hình ảnh và kiểu chữ theo thương hiệu thay vì chỉ thay tên.
2. Tùy chỉnh resources/*.twig và resources/app.css khi cần. Dùng npm ci và npm run build tại NEW khi đổi class, CSS hay nâng cấp Alpine hoặc SortableJS. Bản đã biên dịch đủ để đổi nội dung JSON. Giữ tài nguyên cục bộ và kiểm tra dấu tiếng Việt. Thay đổi trường form phải đồng bộ validate, schema/migration, hiển thị, CSV và test.
3. Từ NEW chạy python tests/smoke.py và kiểm tra giao diện theo workflow. Thử trên bản sao tạm để không làm mất mật khẩu lần đầu của người dùng hay làm bẩn dữ liệu thật.
4. Khi cần xem ngay, từ NEW chạy php -S 127.0.0.1:8080 -t public public/index.php, chọn cổng trống khác khi cần. Chỉ báo đang chạy khi đã kiểm tra phản hồi. Giữ máy chủ xem trước cục bộ nếu người dùng cần truy cập. Không dùng máy chủ thử nghiệm làm production.
5. Bàn giao liên kết thư mục, URL /, /admin và /admin?tab=setup nếu đang chạy, lệnh khởi động lại, vị trí storage/first-login.txt và HUONG-DAN.md của dự án. Nhắc lưu mật khẩu riêng trước khi đăng nhập lần đầu, không in bí mật vào chat. Nêu các giả định, kết quả đã kiểm tra và phần chưa kiểm tra. Khi triển khai thật, đọc checklist trong HUONG-DAN.md.

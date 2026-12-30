# Viết prompt cho Landing Page CRM

**Mới dùng Codex?** Dán [prompt 1](#cai-dat) để cài bộ kit. Sau đó mở cuộc trò chuyện mới và chọn **một** trong ba cách tạo trang ở [mục 2](#tao-trang). Nếu chỉ muốn chạy trên máy, bạn có thể dừng sau khi xem được bản nháp.

| Bạn đang cần làm gì? | Đi đến |
|---|---|
| Tải và cài trọn bộ lần đầu | [1. Cài đặt](#cai-dat) |
| Tạo trang từ ý tưởng, thông tin có sẵn hoặc tệp JSON | [2. Tạo dự án](#tao-trang) |
| Mở lại website, sửa bố cục hoặc form | [3. Chỉnh trang hiện có](#chinh-sua) |
| Kiểm tra CRM, email và khả năng triển khai | [4. Kiểm thử](#kiem-thu) |
| Tạo mã QR chuyển khoản hoặc nhận cọc | [VietQR](#vietqr) |
| Đưa lên hosting lần đầu hoặc cập nhật trang đang chạy | [5. Triển khai](#trien-khai) |
| Cập nhật skill hoặc xử lý lỗi | [6. Bảo trì](#bao-tri) |

## Viết prompt thế nào để nhận đúng kết quả?

Một prompt hữu ích cho biết **đang làm trên dự án nào, khách cần làm gì, có dữ liệu gì, được phép thay đổi đến đâu và cách kiểm tra kết quả**. Thay nội dung trong ngoặc vuông trước khi gửi. Dán các khối bên dưới vào **ô chat Codex**. Các câu lệnh trong prompt là việc bạn yêu cầu Codex thực hiện.

```text
$landing-page-crm Tôi muốn [tạo mới hoặc sửa dự án ở đường dẫn nào].
Khách hàng là [đối tượng]. Tôi muốn họ [một hành động cụ thể].
Hãy dựa vào [tài liệu, ảnh, phiếu JSON hoặc nội dung đã cung cấp].
Giữ nguyên [dữ liệu, thương hiệu, chức năng cần giữ].
Chỉ thực hiện đến [bản nháp, chạy trên máy, bản thử trên hosting hoặc xuất bản].
Kiểm tra [tình huống cụ thể] và trả lại [liên kết, kết quả, phần chưa kiểm tra].
```

Không dán mật khẩu, mã OTP, khóa SSH, khóa API, mật khẩu SMTP hoặc danh sách khách hàng vào prompt. Dùng kênh đăng nhập của công cụ và nhập bí mật trực tiếp trong giao diện phù hợp.

<a id="cai-dat"></a>
## 1. Cài trọn bộ lần đầu

Mở Codex tại thư mục bạn muốn lưu mã nguồn. Prompt này dùng được khi máy **chưa có** skill. Cần Internet để tải bộ cài và các thành phần còn thiếu.

```text
Hãy cài Landing Page CRM cho Codex trên máy này từ repo chính chủ
https://github.com/phungytb-dot/phung_landing-page-crm.git

1. Xác định hệ điều hành. Nếu đã có bản tải đúng repo, kiểm tra và dùng lại.
   Nếu chưa có, dùng Git hoặc tải ZIP nhánh main vào thư mục mới. Giữ nguyên tệp cũ.
2. Đọc README.md và scripts/install.py. Chọn Python 3.9+ hoặc uv phù hợp.
   Chạy scripts/install.py từ bản đã tải để cài landing-page-crm cùng các thành phần
   của UI UX Pro Max, BMAD Method và Superpowers. Giữ các skill đã tùy chỉnh.
3. Chạy lại scripts/install.py với --check. Nếu phát hiện bản cũ, báo rõ cách nâng cấp.
4. Kiểm tra PHP 8.3+ dòng 8.x và chạy php scripts/create.php --check từ repo.
   Nếu thiếu PHP hoặc extension, chỉ rõ phần thiếu và cách xử lý trên hệ điều hành này.
5. Báo riêng kết quả cài skill và kết quả kiểm tra PHP, đường dẫn đã cài,
   các lỗi còn lại và cách gọi skill trong cuộc trò chuyện mới.
```

**Dấu hiệu hoàn tất.** Với V3.1, bộ cài báo đủ 42 skill và thư mục mô-đun. Kiểm tra PHP cần báo đạt cho SQLite, mbstring, session và ZIP. Hai kết quả độc lập. Bộ cài skill không tự cài PHP. OpenSSL dùng cho SMTP, GD hỗ trợ WebP dùng khi tải ảnh.

Mở cuộc trò chuyện Codex mới trong thư mục làm việc. Nếu chưa thấy `$landing-page-crm`, khởi động lại Codex. Bạn cũng có thể [tải ZIP](https://github.com/phungytb-dot/phung_landing-page-crm/archive/refs/heads/main.zip), giải nén đầy đủ và chạy `Cai-dat-Windows.cmd` trên Windows.

<a id="tao-trang"></a>
## 2. Tạo dự án và chạy trên máy

Chọn **2A, 2B hoặc 2C**. Thư mục chứa `SKILL.md` là bộ công cụ. Thư mục website do bộ khởi tạo tạo mới chứa `public/`, `bin/`, `config/` và `storage/`. Hai thư mục phải tách rời.

### 2A. Tôi muốn AI hỏi từng bước

```text
$landing-page-crm Tôi mới bắt đầu. Hãy hỏi bằng tiếng Việt, tối đa 3 câu mỗi lượt.
Tận dụng thông tin tôi đã cung cấp và chỉ hỏi phần còn thiếu.
Làm rõ ngành, thương hiệu, sản phẩm, khách hàng, kết quả khách nhận được,
nút hành động và kênh liên hệ bắt buộc. Nếu tôi chưa biết, gợi ý theo ngành.
Đừng tự đặt giá, lịch, đánh giá hay cam kết.

Khi đủ dữ liệu, tạo website trong thư mục mới ngoài thư mục skill.
Tạo bản nháp từ câu trả lời. Chạy trên 127.0.0.1 ở cổng trống.
Gửi link trang chính, quản trị, phiếu Bắt đầu và xem trước bản nháp.
Cho tôi biết nơi lấy mật khẩu ban đầu, không đọc hay in mật khẩu. Chưa xuất bản.
```

### 2B. Tôi đã có nội dung

Ví dụ cho workshop. Thay tên dự án, nội dung và email ví dụ bằng thông tin của bạn.

```text
$landing-page-crm Tạo dự án mới tên workshop-vibe trong thư mục làm việc.
Ngành Khóa học. Thương hiệu Xưởng Số. Sản phẩm Workshop Vibe Coding.
Đối tượng là người mới muốn tự làm website nhận đăng ký.
Kết quả là học viên có thể dựng trang, kết nối form và xem dữ liệu trong CRM.
Nút chính là “Nhận lịch học”. Bắt buộc họ tên và điện thoại, email tùy chọn.
Email đăng nhập quản trị là owner@example.org.

Sắp xếp mở đầu, đối tượng, lợi ích, quy trình thực hành, FAQ và form cuối trang.
Ưu tiên màn hình điện thoại. Bỏ qua học phí, lịch cụ thể và nhận xét khi chưa có dữ liệu.
Lưu bản nháp, chạy thử trên máy và kiểm tra bằng dữ liệu giả trong bản sao tạm.
Trả lại link xem trước, hướng dẫn đăng nhập lần đầu và các mục tôi cần bổ sung.
```

### 2C. Tôi đã có phiếu JSON

Dùng [phiếu trống](../assets/starter/examples/00-phieu-trong.json), [10 ví dụ theo ngành](../assets/starter/examples) hoặc tệp tải từ **Quản trị → Bắt đầu → Tải phiếu**. Tệp có thể chứa cả ghi chú nội bộ. Lưu bản đã điền ở vị trí riêng ngoài `public/` và ngoài Git.

```text
$landing-page-crm Tạo một website mới từ phiếu JSON tại [đường dẫn tới phiếu].
Kiểm tra dữ liệu với php bin/brief.php --check "[đường dẫn tới phiếu]" từ thư mục website.
Nếu thiếu mục, hỏi đúng mục đó. Khi hợp lệ, chạy php bin/brief.php --draft
với cùng đường dẫn. Giữ ghi chú vận hành, ngân sách và người phụ trách ở phần nội bộ.
Nếu đã có phiếu hoặc bản nháp, giữ nguyên và chỉ cách tiếp tục trong admin.
Mở máy chủ cục bộ và gửi link /admin/preview. Chưa xuất bản.
```

### Mở đúng trang sau khi chạy

| Đường dẫn trên máy chủ vừa chạy | Cách dùng |
|---|---|
| `/admin` | Đăng nhập bằng email đã chọn. Nếu tạo mẫu mặc định, email là `admin@example.com`. |
| `/admin?tab=setup` | Điền 7 mục có dấu *, lưu phiếu hoặc nhập JSON. |
| `/admin/preview` | Sau khi đăng nhập, xem nháp đã lưu. Form xem trước bị khóa. |
| `/admin?tab=studio` | Chỉnh nội dung, sắp xếp khối, xem thử và xuất bản khi sẵn sàng. |
| `/` | Xem trang đang hiển thị. Trang có thể vẫn hiện nội dung mẫu khi bạn mới lưu nháp. |

Tự mở `storage/first-login.txt` trong thư mục website và lưu mật khẩu vào trình quản lý mật khẩu trước lần đăng nhập thành công đầu tiên. Ứng dụng sẽ xóa tệp sau lần đó. Nếu cần hướng dẫn thêm, xem [phiếu 7 câu hỏi](../assets/starter/examples/PHIEU-YEU-CAU.md).

<a id="chinh-sua"></a>
## 3. Chạy lại hoặc chỉnh trang hiện có

Mở Codex tại **thư mục website**. Khi đang dùng đúng thư mục, bạn có thể sao chép trực tiếp các prompt sau.

### Chạy lại sau khi tắt máy

```text
$landing-page-crm Đây là dự án đã có. Kiểm tra php bin/ready.php,
tìm máy chủ cục bộ của dự án hoặc khởi chạy bằng PHP tại 127.0.0.1 ở cổng trống,
với public làm thư mục web và public/index.php làm router.
Xác minh trang chủ và màn hình đăng nhập phản hồi rồi gửi link thực tế.
Giữ nguyên tài khoản, SQLite, ảnh và nội dung. Không chạy lại bộ khởi tạo.
```

### Chỉnh bố cục và biểu mẫu

```text
$landing-page-crm Chỉnh bản nháp hiện có cho chiến dịch nhận tư vấn.
Giữ nhận diện, dữ liệu CRM và các khối tôi đã biên tập.
Đưa lợi ích lên trước bảng giá, thêm FAQ từ tài liệu tôi cung cấp,
đặt nút “Nhận tư vấn” dẫn về cùng biểu mẫu và kiểm tra ở 390 px và 1440 px.
Nếu nội dung đã được quản lý trong SQLite, làm việc với bản nháp ở Trang đích.
Không tạo lại nháp từ phiếu cũ. Cho tôi xem thay đổi trước khi xuất bản.
```

Trong admin, chọn **Trang đích → Bố cục trang → Thêm khối** để tự chỉnh. Khi cần cấp quyền, tự đăng nhập trên máy của bạn. **Tạo bản nháp** từ phiếu sẽ dựng lại nội dung và có thể làm mất các chỉnh sửa riêng trong nháp.

<a id="kiem-thu"></a>
## 4. Kiểm tra trước khi triển khai

### Form, CRM và báo cáo

```text
$landing-page-crm Kiểm tra dự án hiện tại trên bản sao tạm, dùng tài khoản và dữ liệu giả.
Chạy php bin/ready.php và tests/smoke.py bằng Python. Nếu có Playwright và Chromium,
chạy thêm tests/studio.py. Kiểm tra gửi form có utm_source=demo và utm_campaign=launch,
chống gửi trùng, xem hồ sơ trong CRM, lọc báo cáo và xuất CSV.
Không ghi khách thử vào dữ liệu thật. Báo mục đạt, mục lỗi và mục chưa chạy.
```

### Email SMTP

```text
$landing-page-crm Kiểm tra OpenSSL và chạy tests/smtp.py với máy chủ giả lập
nếu đủ phụ thuộc. Hướng dẫn tôi nhập cấu hình ở Quản trị → Email SMTP.
Giải thích sự khác nhau giữa email đăng nhập admin, tài khoản gửi và địa chỉ nhận.
Để tôi tự nhập mật khẩu và bấm gửi thử. Không gửi thư thật hoặc bật thông báo thay tôi.
```

SMTP có sẵn dùng để thông báo cho quản trị viên. Nếu trang hứa giao ebook, gửi vé hoặc xác nhận lịch cho khách, hãy kiểm tra riêng quy trình đó.

<a id="vietqr"></a>

### Thanh toán chuyển khoản bằng VietQR

Tính năng mặc định tắt. Có thể tạo liên kết QR riêng hoặc hiện nút xem mã sau khi khách gửi form. [Hướng dẫn tham số và cách dùng](vietqr.md) · [Danh sách ngân hàng](https://vietqr.app/banks.json) · [Tài liệu SePay](https://developer.sepay.vn/vi/tien-ich-khac/tao-qr-code).

```text
$landing-page-crm Hãy tích hợp VietQR để nhận cọc sau khi khách đăng ký.
Dùng vietqr.app/img và kiểm tra đúng ngân hàng trong vietqr.app/banks.json.
Hỏi tôi mức cọc VND, nội dung và mẫu ảnh nếu chưa rõ. Hướng dẫn tôi tự nhập
tài khoản nhận tiền trong storage/vietqr.json. Giữ enabled=false cho tới khi tôi bật.
Chỉ tải ảnh khi khách chọn xem mã. Thêm nút tải ảnh và thông tin để đối chiếu.
Dùng dữ liệu giả để kiểm tra, không thực hiện giao dịch hoặc tự đánh dấu đã thu tiền.
```

Trong thư mục website, sao chép `config/vietqr.example.json` thành `storage/vietqr.json` nếu chưa có. Nhập thông tin nhận tiền, chạy `php bin/vietqr.php --banks` để tra ngân hàng và `php bin/vietqr.php --check` để kiểm tra định dạng. Dùng `php bin/vietqr.php --url` nếu chỉ cần liên kết ảnh. Khi đã xác minh và muốn hiển thị sau form, đặt `enabled` thành `true`. Lúc đó khách gửi form thành công sẽ thấy thông tin nhận tiền. Việc xác nhận tiền về cần đối soát riêng.

<a id="trien-khai"></a>
## 5. Triển khai lên hosting

**Chọn đúng môi trường.** GitHub lưu mã nguồn. Website này cần máy chủ chạy PHP và SQLite. Đưa mã lên GitHub không tự chạy ứng dụng. Thư mục `public/` của **website đã tạo** là phần được phép truy cập từ web.

### 5A. Kiểm tra hosting trước khi tải lên

```text
$landing-page-crm Tôi muốn triển khai dự án tại [thư mục website] lên [tên miền].
Tôi dùng [hosting có bảng điều khiển hoặc VPS] với [Apache, Nginx hoặc chưa rõ].
Kiểm tra khả năng dùng PHP 8.3+ dòng 8.x, pdo_sqlite, mbstring, session, HTTPS,
quyền ghi storage và public/media, rewrite URL và document root trỏ đúng public/.
Phân biệt PHP dòng lệnh với PHP phục vụ web. Xác định cách chuyển nội dung đã duyệt
và ảnh mà không mang theo khách thử, mật khẩu hoặc cấu hình SMTP thử nghiệm.
Lập kế hoạch sao lưu, chuyển phiên bản và quay lại bản cũ. Chưa tải lên hoặc đổi DNS.
```

### 5B. Triển khai lần đầu sau khi đã kiểm tra

Chỉ dùng prompt này khi đã xác định đúng máy chủ, thư mục đích, tên miền và nội dung sẽ công khai. Dùng kết nối đã cấp quyền. Nếu chỉ có bảng điều khiển, yêu cầu Codex hướng dẫn thao tác tương ứng.

```text
$landing-page-crm Tôi cho phép triển khai lần đầu website [đường dẫn dự án]
lên [máy chủ và thư mục đích] tại https://[tên miền] theo kế hoạch đã kiểm tra.
Nếu đích đã có website hoặc dữ liệu, dừng trước khi ghi đè và báo tình trạng.
Chỉ công khai public/. Dùng dữ liệu sạch và nội dung đã duyệt ở [nguồn nội dung].
Không chuyển nguyên storage từ máy phát triển. Tạo tài khoản quản trị riêng
với email [email quản trị] và chỉ cho tôi nơi lấy mật khẩu qua kênh riêng.
Kiểm tra HTTPS, trang chủ, đăng nhập, ảnh, robots và sitemap.
Không đổi DNS, gửi thư thật hoặc ghi khách thử nếu chưa được tôi yêu cầu.
Trả lại URL hoạt động, kết quả kiểm tra, mục còn thiếu và cách quay lại bản trước.
```

**Lưu ý về nội dung.** Nháp và lịch sử xuất bản nằm trong SQLite. Nếu chỉ tải mã nguồn, trang có thể hiện nội dung ban đầu từ `config/site.json`. Tệp JSON của phiếu cũng không chứa toàn bộ chỉnh sửa trong trình dựng trang. Đối chiếu phiên bản đã duyệt và ảnh trước khi mở cho khách.

### 5C. Cập nhật website đã có khách hàng

```text
$landing-page-crm Lên phương án cập nhật website đang chạy tại [tên miền]
từ phiên bản [hiện tại] lên [bản đích]. So sánh mã tùy chỉnh và các phụ thuộc.
Sao lưu SQLite bằng php bin/maintenance.php backup và kiểm tra restore-copy
trên bản sao. Bảo toàn ảnh, tài khoản, khóa SMTP, cấu hình và các phiên bản nội dung.
Thử nâng cấp ở môi trường tách biệt, tắt gửi thư ra ngoài.
Báo kết quả và cách quay lui. Chưa thay đổi website công khai.
```

Xem thêm [hướng dẫn vận hành, SMTP và sao lưu](../assets/starter/HUONG-DAN.md).

<a id="bao-tri"></a>
## 6. Cập nhật skill hoặc xử lý khi gặp lỗi

### Cập nhật riêng bộ kit

```text
Tải bản mới từ https://github.com/phungytb-dot/phung_landing-page-crm.git
vào thư mục riêng. Xác định đúng thư mục skill đang dùng và kiểm tra tùy chỉnh cũ.
Chạy scripts/install.py --update-kit từ bản mới, rồi chạy --check với cùng thư mục đích.
Nếu lần đầu dùng --skills-dir, dùng đúng đường dẫn đó cho cả hai lần chạy.
Cho tôi biết vị trí bản sao cũ và kết quả kiểm tra. Giữ nguyên các website đã tạo.
```

### Prompt chẩn đoán

```text
Tôi đang ở bước [cài skill, tạo dự án, chạy local hoặc triển khai].
Tôi dùng [hệ điều hành hoặc loại hosting]. Lỗi đã bỏ thông tin nhạy cảm là [nội dung lỗi].
Kiểm tra thư mục làm việc, đường dẫn PHP đang dùng, php -v, php --ini và extension.
Đối chiếu với README và HUONG-DAN.md. Sửa trong phạm vi dự án nếu có thể,
giữ nguyên tài khoản và dữ liệu, chạy lại bước bị lỗi rồi báo kết quả.
```

| Triệu chứng | Kiểm tra trước |
|---|---|
| Codex chưa nhận skill | Chạy bộ cài với `--check`, kiểm tra đường dẫn cài, mở cuộc trò chuyện mới. |
| Bộ khởi tạo từ chối thư mục | Chọn đường dẫn chưa tồn tại bên ngoài thư mục skill, ví dụ `../du-an-moi` từ gốc repo. |
| Máy có PHP mới nhưng vẫn báo phiên bản cũ | Trên Windows dùng `Get-Command php -All`. Trên macOS hoặc Linux dùng `which -a php`. So sánh với phiên bản PHP của hosting. |
| Trang chủ chưa đổi sau khi tạo nháp | Đăng nhập và mở `/admin/preview`. Chỉ xuất bản khi nội dung đã được duyệt. |
| Trang chủ mở được nhưng `/admin` báo 404 | Kiểm tra document root và quy tắc chuyển URL về `public/index.php`. |

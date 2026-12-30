# Landing Page CRM · Hướng dẫn dùng với Codex

Tạo landing page tiếng Việt, thu đăng ký và quản lý khách hàng trong trang quản trị. Bộ kit dùng PHP Slim 4, Twig, SQLite, Tailwind CSS 4 và Alpine.js 3.

**Lần đầu sử dụng?** Sao chép [prompt cài đặt](#cai-dat) vào Codex. Cài xong, mở cuộc trò chuyện mới và dùng [prompt 2A](#hoi-tung-buoc) để Codex hỏi bạn từng bước. Bạn có thể dừng ở bản nháp trên máy hoặc tiếp tục đến phần triển khai.

[Tải bộ kit ZIP](https://github.com/phungytb-dot/phung_landing-page-crm/archive/refs/heads/main.zip) · [Xem giao diện quản trị](#quan-tri) · [Xem 10 phiếu theo ngành](#phieu-mau) · [Mẫu tự viết prompt](#viet-prompt)

| Bạn đang cần làm gì? | Đi đến |
|---|---|
| Tải và cài trọn bộ lần đầu | [1. Cài đặt](#cai-dat) |
| Tạo trang từ ý tưởng, thông tin có sẵn hoặc tệp JSON | [2. Tạo dự án](#tao-trang) |
| Mở lại website, sửa bố cục hoặc form | [3. Chỉnh trang hiện có](#chinh-sua) |
| Kiểm tra CRM, email và khả năng triển khai | [4. Kiểm thử](#kiem-thu) |
| Tạo mã QR chuyển khoản hoặc nhận cọc | [VietQR](#vietqr) |
| Đưa lên hosting lần đầu hoặc cập nhật trang đang chạy | [5. Triển khai](#trien-khai) |
| Cập nhật skill hoặc xử lý lỗi | [6. Bảo trì](#bao-tri) |

Hướng dẫn này có **15 khối prompt**. Chọn khối phù hợp, thay phần trong ngoặc vuông rồi dán vào ô chat Codex. Chỉ dán lệnh vào terminal khi bạn chọn cách làm thủ công.

> Không đưa mật khẩu, OTP, khóa SSH, thông tin xác thực SMTP hay danh sách khách hàng vào prompt hoặc Git. Hãy nhập thông tin đăng nhập trực tiếp trong công cụ đang sử dụng.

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

<details>
<summary><strong>Cài thủ công trên Windows, macOS hoặc Linux và kiểm tra các thành phần đi kèm</strong></summary>

Máy cần internet trong lần tải đầu và Python 3.9 trở lên hoặc uv. Bộ cài lấy ba repo từ GitHub ở commit cố định, đối chiếu SHA-256 của cây tệp và cài các thư mục cần thiết vào `~/.agents/skills`. Không cần tải từng repo bằng tay.

**Windows** — [Tải ZIP](https://github.com/phungytb-dot/phung_landing-page-crm/archive/refs/heads/main.zip), giải nén toàn bộ, mở thư mục có README rồi nhấp đúp `Cai-dat-Windows.cmd`.

**macOS / Linux** — Giải nén rồi mở terminal trong thư mục có README và chạy `python3 scripts/install.py`. Nếu dùng Git, có thể cài bằng các lệnh sau.

```sh
git clone https://github.com/phungytb-dot/phung_landing-page-crm.git
cd phung_landing-page-crm
python3 scripts/install.py
python3 scripts/install.py --check
```

Trên Windows dùng `py -3` thay cho `python3`. Nếu dùng uv, chạy `uv run --no-project --python 3.11 scripts/install.py`. Để giới hạn cài đặt cho một dự án, truyền `--skills-dir /duong/dan/du-an/.agents/skills` cho cả hai lệnh. Chép riêng SKILL.md sẽ bỏ qua bộ cài tự động.

| Thành phần | Phần được cài | Mục đích |
|---|---|---|
| Landing Page CRM | 1 skill và bộ khởi tạo | Dựng dự án PHP, website và quản trị |
| [UI UX Pro Max](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill) | 1 skill, dữ liệu và script | Thiết kế, đánh giá giao diện |
| [BMAD Method](https://github.com/bmad-code-org/BMAD-METHOD) | 25 thư mục Core Tools và Method | Phân tích yêu cầu, kiến trúc, kế hoạch |
| [Superpowers](https://github.com/obra/superpowers) | 15 skill | Lập trình, kiểm thử, sửa lỗi và review |

Bộ cài giữ nguyên các skill đã có, kể cả phiên bản đã tùy chỉnh. Nếu một thư mục trùng tên thiếu tệp cần thiết, kiểm tra thông báo và sao lưu trước khi thay thế. Chạy lại để bổ sung phần còn thiếu. Xem phiên bản đã ghim trong [scripts/install.py](scripts/install.py). Không cài hook toàn máy. BMAD cần [uv](https://docs.astral.sh/uv/) khi chạy các công cụ riêng và có thể cần `$bmad setup` trong dự án cụ thể. Bản mẫu PHP chạy độc lập sau khi đã cài.

Trên Windows, nếu dùng PowerShell, chạy các lệnh dưới đây tại thư mục chứa README sau khi giải nén.

```powershell
py -3 scripts/install.py
py -3 scripts/install.py --check
php scripts/create.php --check
```

</details>

<a id="tao-trang"></a>

## 2. Tạo dự án và chạy trên máy

Chọn **2A, 2B hoặc 2C**. Thư mục chứa `SKILL.md` là bộ công cụ. Thư mục website do bộ khởi tạo tạo mới chứa `public/`, `bin/`, `config/` và `storage/`. Hai thư mục phải tách rời.

<a id="hoi-tung-buoc"></a>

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

<details>
<summary><strong>Xem 7 câu hỏi và một câu trả lời mẫu</strong></summary>

1. Ngành nghề của bạn là gì?
2. Tên thương hiệu hiển thị trên trang là gì?
3. Bạn muốn giới thiệu sản phẩm, dịch vụ hay sự kiện nào?
4. Trang này dành cho ai, họ đang gặp khó khăn gì?
5. Người đăng ký sẽ nhận được gì?
6. Bạn muốn khách bấm nút nào, chẳng hạn Nhận lịch học hay Yêu cầu báo giá?
7. Để phản hồi, bạn cần điện thoại, email hay cả hai?

Ví dụ trả lời gọn

> Khóa học. Xưởng Số. Workshop Vibe Coding. Dành cho người mới muốn làm website. Học viên thực hành dựng trang thu đăng ký và kiểm tra dữ liệu trong CRM. Nút Nhận lịch học. Liên hệ qua điện thoại.

</details>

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

<a id="phieu-mau"></a>

### 2C. Tôi đã có phiếu JSON

Dùng [phiếu trống](assets/starter/examples/00-phieu-trong.json), [10 ví dụ theo ngành](assets/starter/examples) hoặc tệp tải từ **Quản trị → Bắt đầu → Tải phiếu**. Tệp có thể chứa cả ghi chú nội bộ. Lưu bản đã điền ở vị trí riêng ngoài `public/` và ngoài Git.

```text
$landing-page-crm Tạo một website mới từ phiếu JSON tại [đường dẫn tới phiếu].
Kiểm tra dữ liệu với php bin/brief.php --check "[đường dẫn tới phiếu]" từ thư mục website.
Nếu thiếu mục, hỏi đúng mục đó. Khi hợp lệ, chạy php bin/brief.php --draft
với cùng đường dẫn. Giữ ghi chú vận hành, ngân sách và người phụ trách ở phần nội bộ.
Nếu đã có phiếu hoặc bản nháp, giữ nguyên và chỉ cách tiếp tục trong admin.
Mở máy chủ cục bộ và gửi link /admin/preview. Chưa xuất bản.
```

**Chọn một phiếu mẫu theo ngành** rồi lưu bản sao để chỉnh sửa. Nếu đã cài bộ kit, bạn cũng có thể chọn trực tiếp trong thư mục `examples/` của website.

[Khóa học](assets/starter/examples/01-khoa-hoc.json) · [Bất động sản](assets/starter/examples/02-bat-dong-san.json) · [Spa](assets/starter/examples/03-spa.json) · [Phòng khám](assets/starter/examples/04-phong-kham.json) · [Phần mềm](assets/starter/examples/05-phan-mem.json) · [Sản phẩm](assets/starter/examples/06-san-pham.json) · [Chuyên gia](assets/starter/examples/07-chuyen-gia.json) · [Sự kiện](assets/starter/examples/08-su-kien.json) · [Dịch vụ](assets/starter/examples/09-dich-vu.json) · [Ebook](assets/starter/examples/10-ebook.json)

### Mở đúng trang sau khi chạy

Dùng địa chỉ Codex trả về, ví dụ `http://127.0.0.1:8080`. Thêm đường dẫn trong bảng phía sau địa chỉ này. Nếu cổng 8080 đã được sử dụng, thay bằng cổng thực tế.

| Đường dẫn trên máy chủ vừa chạy | Cách dùng |
|---|---|
| `/admin` | Đăng nhập bằng email đã chọn. Nếu tạo mẫu mặc định, email là `admin@example.com`. |
| `/admin?tab=setup` | Điền 7 mục có dấu *, lưu phiếu hoặc nhập JSON. |
| `/admin/preview` | Sau khi đăng nhập, xem nháp đã lưu. Form xem trước bị khóa. |
| `/admin?tab=studio` | Chỉnh nội dung, sắp xếp khối, xem thử và xuất bản khi sẵn sàng. |
| `/` | Xem trang đang hiển thị. Trang có thể vẫn hiện nội dung mẫu khi bạn mới lưu nháp. |

Tự mở `storage/first-login.txt` trong thư mục website và lưu mật khẩu vào trình quản lý mật khẩu trước lần đăng nhập thành công đầu tiên. Ứng dụng sẽ xóa tệp sau lần đó. Nếu cần hướng dẫn thêm, xem [phiếu 7 câu hỏi](assets/starter/examples/PHIEU-YEU-CAU.md).

Sau khi cài và tạo dự án, mở **Quản trị → Bắt đầu**. Chọn ngành, bấm **Điền ví dụ theo ngành** để xem mẫu hoặc điền bảy mục có dấu *. Lưu phiếu để làm tiếp sau. Tạo bản nháp, xem thử và chỉnh lại ở Trang đích. Chỉ xuất bản khi đã kiểm tra nội dung.

![Phiếu hỏi đáp và tiến độ tạo nháp](docs/setup.png)

- [Phiếu 7 câu hỏi để gửi cho chủ dự án](assets/starter/examples/PHIEU-YEU-CAU.md) và [phiếu JSON trống](assets/starter/examples/00-phieu-trong.json).
- [10 phiếu mẫu theo ngành](assets/starter/examples) có thể nhập bằng nút **Nhập JSON**. Chỉ dùng dữ liệu minh họa. Phiếu thực tế và bản sao SQLite chứa cả ghi chú nội bộ, cần được giữ riêng tư.
- Từ thư mục dự án chạy `php bin/ready.php` để kiểm tra môi trường CLI, tệp thư viện, trạng thái thiết lập và quyền ghi. Xem [hướng dẫn](assets/starter/HUONG-DAN.md#phiếu-triển-khai) trước khi triển khai.

<details>
<summary><strong>Tự tạo website bằng terminal, chọn email admin và chạy trên máy</strong></summary>

Cần PHP 8.3 trở lên trong dòng 8.x, bật pdo_sqlite, mbstring, session và zip. Trình cài skill không cài PHP, Node.js hoặc thay cấu hình máy. Thư viện Composer và CSS, JS, font đã có sẵn. Chỉ cần npm khi biên dịch lại Tailwind.

Chạy từ thư mục repo chứa `scripts/`. Ví dụ tạo `du-an-moi` **ngang cấp** với repo. Chọn tên khác nếu thư mục đã tồn tại. Trên Windows thay `python3` bằng `py -3`.

```sh
php scripts/create.php --check
php scripts/create.php ../du-an-moi
cd ../du-an-moi
php bin/ready.php
python3 tests/smoke.py
php -S 127.0.0.1:8080 -t public public/index.php
```

Mở [landing page](http://127.0.0.1:8080/) hoặc [quản trị](http://127.0.0.1:8080/admin). Đăng nhập bằng **email quản trị và mật khẩu**. Email mẫu là `admin@example.com`. Lưu mật khẩu ở `storage/first-login.txt` vào nơi riêng trước lần đăng nhập thành công đầu tiên. File tự xóa sau lần đăng nhập đó. Dừng máy chủ bằng Ctrl+C. Biên tập nội dung trong **Trang đích**. Tệp `config/site.json` cung cấp dữ liệu ban đầu. Chỉ dùng máy chủ PHP tích hợp để thử cục bộ.

### Tài khoản quản trị

Dùng email riêng ngay khi tạo dự án bằng cách thay lệnh tạo ở trên bằng lệnh sau. Thay địa chỉ ví dụ bằng địa chỉ bạn quản lý.

    php scripts/create.php ../du-an-moi --email=owner@example.org

Email được lưu riêng trong storage/admin.email và độc lập với cấu hình SMTP. Để đổi địa chỉ trong Cài đặt, nhập email mới và xác nhận mật khẩu hiện tại. Hệ thống kiểm tra định dạng và thông tin đăng nhập, không gửi mã xác minh hộp thư.

Khi nâng cấp từ phiên bản chỉ có mật khẩu, chạy lệnh sau trong thư mục dự án. Lệnh bổ sung email, giữ nguyên mật khẩu và dữ liệu khách hàng. Phiên đăng nhập cũ sẽ hết hiệu lực.

    php bin/admin.php --email=owner@example.org

</details>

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

Khi cần cấp quyền, tự đăng nhập trên máy của bạn. **Tạo bản nháp** từ phiếu sẽ dựng lại nội dung và có thể làm mất các chỉnh sửa riêng trong nháp.

### Dựng trang từ 24 loại khối

![Chỉnh bố cục, bật tắt và sắp xếp khối](docs/builder.png)

Sau khi tải về và giải nén, mở [docs/24-sections.html](docs/24-sections.html) bằng trình duyệt để xem đủ các khối. Giữ nguyên cấu trúc thư mục để tải ảnh, CSS và JavaScript. Biểu mẫu minh họa bị khóa. [Xem thư viện trong admin](docs/library.png).

- Vào **Trang đích → Bố cục trang → Thêm khối**. Chọn trong 20 loại khối có thể lặp, kéo thả hoặc dùng mũi tên, bật tắt và nhân bản. Bốn phần dùng chung là đầu trang, mở đầu, biểu mẫu và chân trang.
- Đặt form ở phần mở đầu hoặc cuối trang. Chọn yêu cầu email, điện thoại hoặc cả hai. Tùy chỉnh thông báo sau khi gửi. Mẫu Ebook ưu tiên email. Việc gửi tài liệu cho khách cần quy trình riêng.
- Chọn **Xem thử** trước khi lưu, chuyển giữa kích thước máy tính, tablet và điện thoại. Nháp và các phiên bản V2 giữ thứ tự khối khi được mở lại. [Hướng dẫn sử dụng](assets/starter/HUONG-DAN.md#thư-viện-khối-v3).

<a id="quan-tri"></a>

### Quản lý khách hàng và theo dõi chuyển đổi

![Tổng quan quản trị với dữ liệu minh họa](docs/admin.png)

*Ảnh dùng dữ liệu giả lập để minh họa các biểu đồ.* [Xem giao diện điện thoại](docs/mobile.png)

- **Tổng quan** có lượt xem, lượt đăng ký, số đã chốt, tỷ lệ chốt, so sánh kỳ, biểu đồ ngày, tỷ trọng từng nguồn và đăng ký gần đây.
- **Khách hàng** hỗ trợ thêm, sửa, tìm kiếm, lọc, sắp xếp, phân trang, ghi chú, giá trị giao dịch, gọi điện, email và xuất CSV theo bộ lọc.
- **Lịch gọi lại** có danh sách hôm nay và quá hạn. Biểu tượng chuông dẫn đến cuộc gọi trễ hạn.
- **Báo cáo** có số điện thoại khác nhau, số lần gửi form, tỷ lệ gửi trên lượt xem, trạng thái, giá trị đã chốt, phân tích theo nguồn, chiến dịch, kênh, mẫu quảng cáo và từng ngày.
- **Email SMTP** hỗ trợ STARTTLS và SMTPS, lưu cấu hình, gửi thử, bật thông báo đăng ký mới cho quản trị viên và xem lịch sử gửi. [Xem giao diện SMTP](docs/smtp.png).
- **Thùng rác** hỗ trợ khôi phục. **Cài đặt** cho phép đổi email và mật khẩu đăng nhập.

Lượt xem tính cả tải lại. Tỷ lệ chốt tính theo trạng thái hiện tại của đăng ký tạo trong kỳ, theo giờ Việt Nam. Giá trị do admin nhập, không đối soát giao dịch. Xem [định nghĩa chỉ số và lưu ý triển khai](assets/starter/HUONG-DAN.md). Khi triển khai, chỉ phục vụ thư mục `public/` qua HTTPS. Không đưa dữ liệu khách hàng, bản sao lưu hoặc mật khẩu lên Git.

<details>
<summary><strong>Tùy chỉnh SEO, số liệu chiến dịch, bảo mật và vận hành</strong></summary>

![Trình biên tập trang đích](docs/studio.png)

- Chọn từ 10 mẫu nội dung và 3 bố cục. Thay màu, font, ảnh WebP và thứ tự các khối. Lưu nháp, xem trước, xuất bản và khôi phục.
- Cấu hình tiêu đề, mô tả, ảnh chia sẻ, canonical, JSON-LD, robots và sitemap theo tên miền HTTPS.
- Theo dõi từ lượt xem tới gửi form, chi phí theo UTM và ROAS ước tính. Nhập chi phí thủ công.
- Bật xác thực hai bước TOTP trong Cài đặt. Theo dõi nhật ký, sao lưu SQLite và hàng đợi thử lại SMTP trong Vận hành. Chủ máy tự đặt lịch chạy lệnh.
- Slim 4 dùng PHP-DI để cấp dịch vụ cho controller, middleware PSR-15 ghi nhật ký bằng Monolog. Xem [cách chạy kiểm thử](assets/starter/HUONG-DAN.md#kiểm-tra-bản-phát-hành).

</details>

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

Bật OpenSSL cho PHP rồi mở mục **Email SMTP** trong admin. Điền cấu hình theo nhà cung cấp, lưu và bấm **Gửi email thử**. Sau khi kiểm tra hộp thư, bật thông báo và lưu lại. Không đưa thông tin xác thực lên GitHub. Xem [hướng dẫn SMTP](assets/starter/HUONG-DAN.md#email-smtp).

PHPMailer gửi thư qua TLS. Slim quản lý các route, middleware và kiểm tra phiên. Twig hiển thị form và tạo nội dung thư. Nếu gửi thất bại, dữ liệu khách hàng vẫn được giữ trong SQLite. Chạy `python tests/smtp.py` trong dự án đã khởi tạo để thử hai chế độ TLS cục bộ với thư viện Python cryptography >= 41.

<a id="vietqr"></a>

### Thanh toán chuyển khoản bằng VietQR

Tính năng mặc định tắt. Có thể tạo liên kết QR riêng hoặc hiện nút xem mã sau khi khách gửi form. [Hướng dẫn tham số và cách dùng](references/vietqr.md) · [Danh sách ngân hàng](https://vietqr.app/banks.json) · [Tài liệu SePay](https://developer.sepay.vn/vi/tien-ich-khac/tao-qr-code).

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

### Kiểm tra sau khi đưa trang lên mạng

1. Mở tên miền qua HTTPS trên điện thoại và máy tính. Đối chiếu tiêu đề, ảnh, giá, nút đăng ký và thông tin liên hệ với bản đã duyệt.
2. Kiểm tra máy chủ chỉ phục vụ thư mục `public/`, các URL của Slim hoạt động và PHP trên máy chủ web ghi được vào `storage/`. Nếu dùng ảnh tải lên, kiểm tra quyền ghi `public/media/`.
3. Đăng nhập `/admin` bằng tài khoản riêng, kiểm tra quyền truy cập và lưu mật khẩu lần đầu ở nơi an toàn. Chỉ nhập tên miền HTTPS chính thức trong **Trang đích → SEO** khi đã sẵn sàng cho phép lập chỉ mục.
4. Thử đăng ký trên môi trường thử nghiệm. Đối chiếu nguồn UTM trong CRM và kiểm tra email với người nhận đã đồng ý. Nếu chưa kiểm tra trên môi trường thật, ghi rõ việc đó khi bàn giao.
5. Trong **Bắt đầu → Kiểm tra**, đánh dấu những việc đã xác minh. Kiểm tra bản sao lưu, nơi lưu ảnh và cách quay lại phiên bản trước.

### 5C. Cập nhật website đã có khách hàng

```text
$landing-page-crm Lên phương án cập nhật website đang chạy tại [tên miền]
từ phiên bản [hiện tại] lên [bản đích]. So sánh mã tùy chỉnh và các phụ thuộc.
Sao lưu SQLite bằng php bin/maintenance.php backup và kiểm tra restore-copy
trên bản sao. Bảo toàn ảnh, tài khoản, khóa SMTP, cấu hình và các phiên bản nội dung.
Thử nâng cấp ở môi trường tách biệt, tắt gửi thư ra ngoài.
Báo kết quả và cách quay lui. Chưa thay đổi website công khai.
```

Xem thêm [hướng dẫn vận hành, SMTP và sao lưu](assets/starter/HUONG-DAN.md).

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

<details>
<summary><strong>Nâng cấp skill bằng terminal</strong></summary>

Từ bản mới giải nén, chạy `python3 scripts/install.py --update-kit` rồi `python3 scripts/install.py --check`. Trên Windows dùng `py -3`. Bộ cài chuyển bản skill cũ sang thư mục lpcrm-backup-* cạnh thư mục skills, giữ nguyên các bộ kỹ năng đã có và bổ sung phần thiếu. Lệnh cài mặc định vẫn giữ bản hiện có. Để cập nhật website đã tạo, sao lưu dữ liệu và đối chiếu mã tùy chỉnh theo [hướng dẫn vận hành](assets/starter/HUONG-DAN.md#vận-hành).

</details>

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

<a id="viet-prompt"></a>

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

Bạn có thể mở [bản chỉ gồm các prompt và hướng dẫn ngắn](references/PROMPTS.md) nếu muốn dùng riêng khi làm việc với Codex.

## Thư viện đi kèm

Giấy phép của SortableJS, Alpine, Vue, Tailwind, Inter và Lucide nằm trong [licenses](assets/starter/licenses). Thư viện PHP kèm giấy phép tương ứng trong `assets/vendor.zip`. Mỗi bộ skill tải về giữ thông tin giấy phép của repo gốc.

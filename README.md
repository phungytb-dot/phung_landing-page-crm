# phung_landing-page-crm

Skill Codex tạo landing page tiếng Việt có form đăng ký, trang quản trị và báo cáo. Website dùng PHP Slim 4, Twig, SQLite, Tailwind CSS 4 và Alpine.js 3. Mỗi dự án bắt đầu với một tài khoản quản trị riêng và danh sách khách hàng trống.

**[Hướng dẫn viết prompt cho Codex · Cài đặt, sử dụng và triển khai hosting](references/PROMPTS.md)**

Lần đầu dùng, mở Codex trong thư mục làm việc và dán [prompt cài đặt](references/PROMPTS.md#cai-dat). Sau khi cài, mở cuộc trò chuyện mới và thử ngay với prompt sau.

```text
$landing-page-crm Hãy giúp tôi tạo một trang thu đăng ký.
Hỏi tôi từng nhóm tối đa 3 câu để làm rõ 7 thông tin cần thiết.
Tạo dự án mới ngoài thư mục skill, lưu nội dung thành bản nháp và chạy thử trên máy.
Gửi tôi link xem trước, trang quản trị và cách đăng nhập lần đầu. Chưa đưa lên mạng.
```

Đã có website? Chuyển thẳng đến [chỉnh trang hiện có](references/PROMPTS.md#chinh-sua) hoặc [triển khai lên hosting](references/PROMPTS.md#trien-khai).

![Tổng quan quản trị với dữ liệu minh họa](docs/admin.png)

*Ảnh dùng dữ liệu giả lập để minh họa các biểu đồ.* [Xem giao diện điện thoại](docs/mobile.png)

## Cài trọn bộ một lần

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

## Bắt đầu với V3.1

Sau khi cài và tạo dự án, mở **Quản trị → Bắt đầu**. Chọn ngành, bấm **Điền ví dụ theo ngành** để xem mẫu hoặc điền bảy mục có dấu *. Lưu phiếu để làm tiếp sau. Tạo bản nháp, xem thử và chỉnh lại ở Trang đích. Chỉ xuất bản khi đã kiểm tra nội dung.

![Phiếu hỏi đáp và tiến độ tạo nháp](docs/setup.png)

- [Phiếu 7 câu hỏi để gửi cho chủ dự án](assets/starter/examples/PHIEU-YEU-CAU.md) và [phiếu JSON trống](assets/starter/examples/00-phieu-trong.json).
- [10 phiếu mẫu theo ngành](assets/starter/examples) có thể nhập bằng nút **Nhập JSON**. Chỉ dùng dữ liệu minh họa. Phiếu thực tế và bản sao SQLite chứa cả ghi chú nội bộ, cần được giữ riêng tư.
- Từ thư mục dự án chạy `php bin/ready.php` để kiểm tra môi trường CLI, tệp thư viện, trạng thái thiết lập và quyền ghi. Xem [hướng dẫn](assets/starter/HUONG-DAN.md#phiếu-triển-khai) trước khi triển khai.

## V3 · Trình dựng trang với 24 loại khối

![Chỉnh bố cục, bật tắt và sắp xếp khối](docs/builder.png)

Sau khi tải về và giải nén, mở [docs/24-sections.html](docs/24-sections.html) bằng trình duyệt để xem đủ các khối. Giữ nguyên cấu trúc thư mục để tải ảnh, CSS và JavaScript. Biểu mẫu minh họa bị khóa. [Xem thư viện trong admin](docs/library.png).

- Vào **Trang đích → Bố cục trang → Thêm khối**. Chọn trong 20 loại khối có thể lặp, kéo thả hoặc dùng mũi tên, bật tắt và nhân bản. Bốn phần dùng chung là đầu trang, mở đầu, biểu mẫu và chân trang.
- Đặt form ở phần mở đầu hoặc cuối trang. Chọn yêu cầu email, điện thoại hoặc cả hai. Tùy chỉnh thông báo sau khi gửi. Mẫu Ebook ưu tiên email. Việc gửi tài liệu cho khách cần quy trình riêng.
- Chọn **Xem thử** trước khi lưu, chuyển giữa kích thước máy tính, tablet và điện thoại. Nháp và các phiên bản V2 giữ thứ tự khối khi được mở lại. [Hướng dẫn sử dụng](assets/starter/HUONG-DAN.md#thư-viện-khối-v3).

## Nâng cấp lên V3.1

Từ bản mới giải nén, chạy `python3 scripts/install.py --update-kit` rồi `python3 scripts/install.py --check`. Trên Windows dùng `py -3`. Bộ cài chuyển bản skill cũ sang thư mục lpcrm-backup-* cạnh thư mục skills, giữ nguyên các bộ kỹ năng đã có và bổ sung phần thiếu. Lệnh cài mặc định vẫn giữ bản hiện có. Để cập nhật website đã tạo, sao lưu dữ liệu và đối chiếu mã tùy chỉnh theo [hướng dẫn vận hành](assets/starter/HUONG-DAN.md#vận-hành).

## Dùng trong Codex

Mở một cuộc trò chuyện Codex mới trong thư mục làm việc. Nếu chưa thấy skill, khởi động lại Codex.

```text
$landing-page-crm Tạo trang đăng ký học tiếng Anh giao tiếp cho người đi làm.
Dùng thương hiệu An Nhiên. Thu tên, điện thoại và lời nhắn.
Cho admin lọc theo nguồn quảng cáo, hẹn gọi lại và xuất CSV.
Chạy thử trên máy và kiểm tra từ lúc gửi form đến lúc xem trong admin.
```

## Chạy mẫu trực tiếp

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

## Tài khoản quản trị

Dùng email riêng ngay khi tạo dự án bằng cách thay lệnh tạo ở trên bằng lệnh sau. Thay địa chỉ ví dụ bằng địa chỉ bạn quản lý.

    php scripts/create.php ../du-an-moi --email=owner@example.org

Email được lưu riêng trong storage/admin.email và độc lập với cấu hình SMTP. Để đổi địa chỉ trong Cài đặt, nhập email mới và xác nhận mật khẩu hiện tại. Hệ thống kiểm tra định dạng và thông tin đăng nhập, không gửi mã xác minh hộp thư.

Khi nâng cấp từ phiên bản chỉ có mật khẩu, chạy lệnh sau trong thư mục dự án. Lệnh bổ sung email, giữ nguyên mật khẩu và dữ liệu khách hàng. Phiên đăng nhập cũ sẽ hết hiệu lực.

    php bin/admin.php --email=owner@example.org

## Tính năng V2

![Trình biên tập trang đích](docs/studio.png)

- Chọn từ 10 mẫu nội dung và 3 bố cục. Thay màu, font, ảnh WebP và thứ tự các khối. Lưu nháp, xem trước, xuất bản và khôi phục.
- Cấu hình tiêu đề, mô tả, ảnh chia sẻ, canonical, JSON-LD, robots và sitemap theo tên miền HTTPS.
- Theo dõi từ lượt xem tới gửi form, chi phí theo UTM và ROAS ước tính. Nhập chi phí thủ công.
- Bật xác thực hai bước TOTP trong Cài đặt. Theo dõi nhật ký, sao lưu SQLite và hàng đợi thử lại SMTP trong Vận hành. Chủ máy tự đặt lịch chạy lệnh.
- Slim 4 dùng PHP-DI để cấp dịch vụ cho controller, middleware PSR-15 ghi nhật ký bằng Monolog. Xem [cách chạy kiểm thử](assets/starter/HUONG-DAN.md#kiểm-tra-bản-phát-hành).

## Làm việc trong admin

- **Tổng quan** có lượt xem, lượt đăng ký, số đã chốt, tỷ lệ chốt, so sánh kỳ, biểu đồ ngày, tỷ trọng từng nguồn và đăng ký gần đây.
- **Khách hàng** hỗ trợ thêm, sửa, tìm kiếm, lọc, sắp xếp, phân trang, ghi chú, giá trị giao dịch, gọi điện, email và xuất CSV theo bộ lọc.
- **Lịch gọi lại** có danh sách hôm nay và quá hạn. Biểu tượng chuông dẫn đến cuộc gọi trễ hạn.
- **Báo cáo** có số điện thoại khác nhau, số lần gửi form, tỷ lệ gửi trên lượt xem, trạng thái, giá trị đã chốt, phân tích theo nguồn, chiến dịch, kênh, mẫu quảng cáo và từng ngày.
- **Email SMTP** hỗ trợ STARTTLS và SMTPS, lưu cấu hình, gửi thử, bật thông báo đăng ký mới cho quản trị viên và xem lịch sử gửi. [Xem giao diện SMTP](docs/smtp.png).
- **Thùng rác** hỗ trợ khôi phục. **Cài đặt** cho phép đổi email và mật khẩu đăng nhập.

Lượt xem tính cả tải lại. Tỷ lệ chốt tính theo trạng thái hiện tại của đăng ký tạo trong kỳ, theo giờ Việt Nam. Giá trị do admin nhập, không đối soát giao dịch. Xem [định nghĩa chỉ số và lưu ý triển khai](assets/starter/HUONG-DAN.md). Khi triển khai, chỉ phục vụ thư mục `public/` qua HTTPS. Không đưa dữ liệu khách hàng, bản sao lưu hoặc mật khẩu lên Git.

## Kết nối email

Bật OpenSSL cho PHP rồi mở mục **Email SMTP** trong admin. Điền cấu hình theo nhà cung cấp, lưu và bấm **Gửi email thử**. Sau khi kiểm tra hộp thư, bật thông báo và lưu lại. Không đưa thông tin xác thực lên GitHub. Xem [hướng dẫn SMTP](assets/starter/HUONG-DAN.md#email-smtp).

PHPMailer gửi thư qua TLS. Slim quản lý các route, middleware và kiểm tra phiên. Twig hiển thị form và tạo nội dung thư. Nếu gửi thất bại, dữ liệu khách hàng vẫn được giữ trong SQLite. Chạy `python tests/smtp.py` trong dự án đã khởi tạo để thử hai chế độ TLS cục bộ với thư viện Python cryptography >= 41.

## Thư viện đi kèm

Giấy phép của SortableJS, Alpine, Vue, Tailwind, Inter và Lucide nằm trong [licenses](assets/starter/licenses). Thư viện PHP kèm giấy phép tương ứng trong `assets/vendor.zip`. Mỗi bộ skill tải về giữ thông tin giấy phép của repo gốc.

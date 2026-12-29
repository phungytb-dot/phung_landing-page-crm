# Điều phối theo phạm vi

Trình cài scripts/install.py tự tải các bộ kỹ năng khi cài trọn gói. Mẫu PHP vẫn dùng được độc lập. Tra cứu danh sách skill đang dùng của môi trường. Khi phù hợp và có sẵn, đọc SKILL.md tương ứng rồi áp dụng phần chuyên môn của bộ đó. Không giả định máy có một đường dẫn cài đặt cụ thể. Chưa cấu hình BMAD tại dự án thì dùng cách tại chỗ trừ khi có yêu cầu cấu hình. Khi thực hiện yêu cầu làm web không tự clone các repo, nhân đôi tài liệu hay tự tạo nhóm agent chỉ vì có nhiều công cụ.

## Một nguồn yêu cầu

[BMAD Method](https://github.com/bmad-code-org/BMAD-METHOD) phụ trách yêu cầu và tiêu chí nghiệm thu. Dùng bmad-agent-pm khi cần làm rõ phạm vi nhiều tính năng, bmad-agent-architect khi đổi kiến trúc hoặc dữ liệu, bmad-agent-po khi cần chia việc. Dùng tài liệu đã duyệt nếu có. Với demo nhỏ, thay bằng mô tả ngắn ngay trong kế hoạch. Mỗi tính năng cần nêu người dùng, hành động, kết quả kiểm chứng được và trường hợp lỗi.

Ví dụ khách đăng ký từ quảng cáo. Khi gửi thông tin hợp lệ kèm utm_source, bản ghi xuất hiện trong admin với đúng nguồn. Lặp cùng thông tin trong 2 phút chỉ ghi một lần. Số điện thoại sai phải bị từ chối cả khi bỏ qua JavaScript. Khách ẩn danh không đọc được danh sách hay CSV.

## Giao diện

[UI UX Pro Max](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill) phụ trách thiết kế, dùng html-tailwind cho template Twig. Khi có script tương thích có thể chạy trong thư mục skill đó

    python scripts/search.py "education workshop registration" --design-system -p "Workshop"
    python scripts/search.py "form labels mobile" --stack html-tailwind

Thay chủ đề ví dụ bằng ngành thực tế. Chọn một hệ màu, chữ, khoảng cách và trạng thái dùng chung. Ưu tiên design-system/MASTER.md sẵn có. Chỉ lưu thêm hướng dẫn thiết kế nếu hữu ích. Nếu không có skill, tự kiểm tra cấu trúc, bố cục, tương phản và phản hồi thao tác. Landing nêu lợi ích cụ thể ngay phần đầu, một CTA nhất quán, form gọn có nhãn, thông báo đang gửi, thành công, lỗi và khả năng thử lại. Admin ưu tiên đọc nhanh, tìm/lọc, trạng thái bằng chữ, dữ liệu dài và danh sách rỗng.

## Triển khai và xác minh

[Superpowers](https://github.com/obra/superpowers) phụ trách triển khai. Dùng test-driven-development cho logic mới, systematic-debugging cho lỗi tái hiện được và verification-before-completion trước bàn giao. Chỉ dùng writing-plans nếu thiếu kế hoạch kỹ thuật cho thay đổi lớn. Khi không có skill, viết ca tái hiện, kiểm tra lỗi đúng lý do, sửa nhỏ, chạy lại và đối chiếu tiêu chí. Không chạy lại khâu khám phá sản phẩm nếu phạm vi đã chốt.

- Luồng mặc định đi qua public/index.php, src/leads.php, src/db.php, src/admin.php và resources/*.twig. PDO dùng tham số, Twig tự escape, các thao tác POST có CSRF, nhóm admin bắt buộc xác thực. Giữ nguyên các bảo vệ này. Dùng migration bổ sung cho DB đã tồn tại, sao lưu trước thay đổi. Không khởi tạo lại DB hoặc đổi mật khẩu thật để thử.
- php -l trên các file PHP đã thay. python tests/smoke.py dùng Python 3.9+ và thư viện chuẩn, tự tạo bản sao trong thư mục tạm, khởi tạo admin thử, mở cổng loopback và dừng khi xong. Nếu đổi trường, route hoặc tiêu chí hãy cập nhật cả bài test. Nếu thiếu Python, thực hiện luồng tương đương bằng HTTP hoặc trình duyệt trên bản sao riêng.
- Dùng Playwright hoặc trình duyệt khả dụng ở 390px và 1360px. Kiểm tra tràn ngang, dấu tiếng Việt, tab bàn phím, đăng ký có UTM, đăng nhập, chi tiết, cập nhật trạng thái và CSV. Chỉ dùng dữ liệu giả. Khi thử bằng trình duyệt trên bản sao, loại storage và tạo mật khẩu thử bằng php bin/admin.php. Không mở file chứa bí mật người dùng. Kiểm tra CSV không biến nội dung khách nhập thành công thức. Báo rõ kiểm tra bị thiếu.
- Không bật tracking bên thứ ba hoặc gửi email mặc định. Khi cần bài giảng, kèm prompt, bước thực hiện, kết quả quan sát được và bài tập sửa một trường từ form tới CSV. Không yêu cầu học viên chia sẻ mật khẩu.

## Dự phòng môi trường

- Tìm PHP CLI đã cài qua PATH hoặc XAMPP/Laragon. Kiểm tra php --ini và php -m với đúng binary. Khi thiếu zip, có thể chép toàn bộ assets/starter kể cả file ẩn sang thư mục mới và giải nén assets/vendor.zip tại đó bằng công cụ ZIP có sẵn sau khi đối chiếu SHA-256 với assets/vendor.sha256. Hoặc khôi phục dependency bằng composer install --no-dev --no-interaction --no-plugins --no-scripts từ composer.lock. Sau đó chạy php bin/admin.php một lần trong dự án.
- Nếu không có PHP, vẫn tạo bản sao mã nguồn, tùy chỉnh nội dung và giao diện trong phạm vi khả thi. Nêu chính xác phần cần bổ sung và lệnh còn thiếu để chạy. Không báo website đã chạy. Không thay đổi cấu hình toàn máy khi chưa được phép.
- assets/vendor.zip chứa các phụ thuộc Composer được khóa phiên bản kèm giấy phép của chúng. Thư mục licenses của starter chứa giấy phép cho Alpine, Vue và Tailwind. Bộ cài lấy các skill từ bản tải đã kiểm tra theo commit. Dự án do người dùng tạo không chứa các repo này.

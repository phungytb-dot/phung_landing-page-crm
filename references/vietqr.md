# VietQR · Chuyển khoản theo yêu cầu

Chỉ dùng khi người dùng yêu cầu thanh toán bằng mã QR ngân hàng, nhận cọc, tạo ảnh VietQR hoặc liên kết chuyển khoản. Nguồn thông số là [hướng dẫn tạo VietQR của SePay](https://developer.sepay.vn/vi/tien-ich-khac/tao-qr-code) và [danh mục ngân hàng](https://vietqr.app/banks.json).

## Hỏi trước khi cấu hình

1. Cần ảnh hay liên kết riêng, hoặc muốn hiện nút xem mã sau khi khách gửi form thành công? Dùng một khoản cố định hay cho người chuyển tự nhập?
2. Ngân hàng, số tài khoản nhận tiền hoặc VA và tên người nhận đã được kiểm tra chưa? Cho phép chủ tài khoản tự điền trong tệp riêng. Không hỏi OTP, PIN, thông tin thẻ, khóa API hay mật khẩu ngân hàng.
3. Dùng nội dung chuyển khoản nào? Có cần tên cửa hàng, mẫu ảnh, hiện số tài khoản trên ảnh hoặc liên kết tải ảnh không? Với VA hay SePay hãy kiểm tra quy tắc riêng theo ngân hàng và loại tài khoản với người quản lý tài khoản.

Không đoán số tài khoản, người nhận hay số tiền từ bảng giá. Nếu còn thiếu, để tính năng tắt, chuẩn bị cấu hình trống và báo phần cần hoàn thiện. Không tự gửi dữ liệu thật sang nhà cung cấp để thử.

## Chọn đúng ngân hàng

Chạy `php bin/vietqr.php --banks` trong website đã tạo. Bộ kit kèm [danh mục cục bộ](../assets/starter/config/vietqr-banks.json) trích từ trường `data` của [banks.json](https://vietqr.app/banks.json). Đối chiếu danh mục hiện hành trước khi đưa vào sử dụng. Nếu có khác biệt về ngân hàng đích, dừng và xác minh lại mã. Khi không có mạng, báo rõ đang dùng bản kèm theo.

Nhập `short_name`, `code`, một giá trị trong `alias` hoặc `bin`. Ví dụ `VCB` và `Vietcombank` đều tra được BIN `970436`. Mã gửi tới nhà cung cấp là BIN. Tên có nhiều kết quả như `IBK Bank` phải được phân biệt bằng mã chi nhánh hoặc BIN. Giữ cờ `supported` theo nguồn, không dùng cờ này để khẳng định tài khoản nhận tiền hợp lệ hoặc có thông báo biến động số dư.

## Cấu hình trong website

Tạo **bản sao** [config/vietqr.example.json](../assets/starter/config/vietqr.example.json) tại `storage/vietqr.json` nếu chưa có tệp. Không ghi đè cấu hình có sẵn. Tệp thật nằm ngoài `public/`, không đưa lên Git, vào phiếu dự án hoặc gói phát hành. Đây là ví dụ chưa bật, với chỗ trống để chủ tài khoản tự điền.

```json
{
  "enabled": false,
  "acc": "",
  "bank": "",
  "amount": null,
  "des": "",
  "template": "compact",
  "showinfo": true,
  "fullacc": false,
  "holder": "",
  "store": ""
}
```

| Tham số | Cách dùng |
|---|---|
| `acc` | Bắt buộc. Chuỗi số tài khoản hoặc mã VA, giữ nguyên số 0 đầu. Bộ kit nhận chữ cái ASCII và chữ số. |
| `bank` | Bắt buộc. Kiểm tra ngân hàng như trên. |
| `amount` | Số nguyên VND dương, ví dụ `150000`. Chỉ đặt `null` nếu khách tự nhập. Khi đó URL bỏ tham số này. |
| `des` | Nội dung chuyển khoản một dòng. Không đưa tên khách, email, điện thoại hay dữ liệu nhạy cảm vào đây. |
| `template` | Chuỗi rỗng dùng mẫu mặc định. `compact` gọn, `qronly` chỉ mã, `standee` dùng cho biển in. |
| `showinfo` | Boolean hiển thị thông tin trên ảnh. Mẫu standee có sẵn phần thông tin. |
| `fullacc` | Boolean hiển thị đủ tài khoản trên ảnh khi `showinfo=true`. Không ẩn được tài khoản trong URL hay thông tin chuyển khoản. |
| `download` | Do bộ kit đặt theo mục đích. Ảnh dùng `false`, nút tải dùng `true`. Không thêm khóa này vào JSON. |
| `holder` | Tên chủ tài khoản không dấu để hiển thị. Không dùng làm bằng chứng xác minh danh tính. |
| `store` | Tên cửa hàng hiển thị, có thể để trống. |

Nếu dùng SePay, xem [quy tắc VA, tài khoản và nội dung](https://developer.sepay.vn/vi/tien-ich-khac/tao-qr-code) trước khi điền. Ví dụ một số luồng VietinBank cần `SEVQR`, VA theo nội dung có thể yêu cầu `TKP` kèm mã VA. Không tự thêm tiền tố nếu chưa xác định đúng trường hợp.

## Tạo mã và tích hợp

Chạy từ thư mục website có `bin/` và `storage/`. Các lệnh sau chỉ xử lý cục bộ. Hai lệnh cuối in URL có thông tin tài khoản, chỉ chạy khi chủ tài khoản muốn lấy liên kết và tránh ghi vào nhật ký chia sẻ.

```sh
php bin/vietqr.php --banks
php bin/vietqr.php --check
php bin/vietqr.php --url
php bin/vietqr.php --download
```

- **Chỉ lấy liên kết hoặc ảnh.** Giữ `enabled=false`. Lệnh `--url` in đường dẫn ảnh và `--download` in đường dẫn tải. Mở liên kết sẽ gửi các tham số thanh toán tới vietqr.app.
- **Sau khi gửi form.** Sau khi chủ tài khoản xác nhận thông tin và đồng ý công khai, đặt `enabled` thành `true`. API đăng ký thành công trả thông tin cho giao diện. Khách bấm **Xem mã VietQR** mới tải ảnh và có thể tải về. Số tài khoản đầy đủ hiển thị dưới dạng chữ để khách đối chiếu, kể cả khi ảnh được che một phần. Form xem nháp bị khóa. Đặt lại `false` để ngừng trả mã cho lượt gửi mới.
- **Trang thanh toán riêng hoặc theo đơn.** Dùng `Phung\VietQr::build($config)` sau khi nạp Composer. Lấy `image` và `download` từ kết quả, để Twig tự escape, dùng `referrerpolicy="no-referrer"`. Lấy số tiền và mã đơn từ dữ liệu máy chủ được phép truy cập, không lấy từ trình duyệt. Bản tích hợp sau form dùng chung một cấu hình và nội dung chuyển khoản cho mọi lượt đăng ký. Luồng từng đơn cần bổ sung nguồn dữ liệu đơn hàng riêng.

Mẫu cú pháp khi người dùng cần Markdown. Thay giá trị bằng tham số đã mã hóa URL, không xuất nguyên placeholder. Chỉ nhúng ảnh nếu người dùng đồng ý tải trực tiếp từ nhà cung cấp.

```markdown
![QR thanh toán VietQR](https://vietqr.app/img?acc=SO_TAI_KHOAN&bank=NGAN_HANG&amount=SO_TIEN&des=NOI_DUNG&template=TEMPLATE&showinfo=SHOW_INFO&download=DOWNLOAD&fullacc=FULLACC&holder=TEN_CHU_TK&store=TEN_CUA_HANG)
```

## Kiểm tra và bàn giao

- Chạy `php tests/vietqr.php`, `python tests/smoke.py` và `python tests/studio.py` khi thay đổi tích hợp. Dùng dữ liệu giả và mô phỏng dịch vụ ảnh cho kiểm thử trình duyệt.
- Chạy `php bin/vietqr.php --check` để kiểm tra định dạng. Chủ tài khoản nên quét thử bằng ứng dụng ngân hàng, đối chiếu tên người nhận, ngân hàng, số tài khoản, số tiền và nội dung rồi dừng trước khi xác nhận giao dịch.
- Tạo ảnh, quét QR, gửi form hoặc tải mã không xác nhận đã nhận tiền. Không tự chuyển CRM sang Đã chốt, ghi doanh thu hay giao hàng. Chỉ xác nhận sau khi đối soát thực tế. Thông báo giao dịch tự động cần tích hợp riêng và được người dùng yêu cầu.

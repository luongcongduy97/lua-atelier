# Kế hoạch mở rộng: bán bản vẽ tải về bằng tín dụng

Trạng thái: **đã duyệt ngày 2/1/2027. Giai đoạn 6 đã duyệt. Giai đoạn 7 đã làm xong, chờ duyệt.** Kế hoạch gốc vẫn ở [PLAN.md](PLAN.md), file này chỉ thêm vào, không thay phần đã làm.

## 1. Thêm gì

Mục **Bản vẽ**: thư viện bản vẽ phom áo và rập may. Mỗi bản vẽ có hai file:

- **Bản miễn phí:** có tài khoản là tải được.
- **Bản đầy đủ:** tốn tín dụng. Khách mua gói tín dụng trước, rồi dùng dần.

File tải về được đóng dấu tên, email, mã tài khoản và giờ tải.

```mermaid
flowchart LR
    K([Khách]) -->|đăng ký| TK[Tài khoản]
    TK -->|mua gói| WC[WooCommerce<br/>thanh toán]
    WC -->|đơn hoàn tất| SO[(Sổ tín dụng)]
    TK -->|mở khóa bản vẽ| SO
    SO -->|đủ tín dụng| MK[(Đã mở khóa)]
    MK -->|mỗi lần tải| DD[Đóng dấu]
    KHO[(Kho file riêng<br/>không có link trực tiếp)] --> DD
    DD -->|file có dấu| K
    DD --> NK[(Nhật ký tải)]
```

### Chỉ để demo, không tốn phí

Phần này chỉ để trình bày. Không bán thật, không nhận tiền thật, không có khoản nào phải trả.

| Thứ dùng | Chi phí |
|---|---|
| WordPress, WooCommerce, Elementor | Miễn phí. Chỉ dùng bản trên WordPress.org, không mua Elementor Pro hay tiện ích trả phí |
| Thanh toán | Cổng giả tự viết. Không cần tài khoản ngân hàng, Stripe hay PayPal |
| Docker Desktop | [Miễn phí](https://docs.docker.com/subscription-billing/desktop-license/) cho cá nhân, học tập và công ty nhỏ |
| Máy chủ, tên miền | Không thuê. Chạy trên máy bạn |
| Shopify | Phần mở rộng này không đụng tới. Dev store vẫn như cũ |

Các chốt chặn nằm ngay trong mã, không chỉ là lời hứa:

- Cổng giả là cách trả tiền **duy nhất**. Ba cách có sẵn của WooCommerce (chuyển khoản, séc, trả khi nhận hàng) đều tắt.
- Trang thanh toán không có ô nhập số thẻ, và ghi rõ "Bản demo, không trừ tiền thật".
- Cổng giả chỉ chạy khi WordPress khai là môi trường `local`. Lỡ chép sang trang thật thì cổng tự biến mất, không ai lấy được tín dụng miễn phí.
- Không nối tài khoản WooCommerce.com, tắt gửi số liệu sử dụng và tắt gợi ý mua tiện ích.

## 2. Hiện có gì, thiếu gì

| Phần | Hiện trạng | Việc cần làm |
|---|---|---|
| Giao diện gọn, hợp mọi màn hình | Có: block theme riêng, kiểm ở cỡ điện thoại và máy tính sau mỗi giai đoạn | Áp dụng cho các trang mới |
| Trang dựng bằng Elementor | Thiếu | Giai đoạn 9 |
| Đăng ký, đăng nhập, trang tài khoản | Thiếu. [PLAN.md mục 6](PLAN.md#6-ngoài-phạm-vi) đang để ngoài phạm vi | Giai đoạn 6 |
| Bán gói tín dụng trong WordPress | Thiếu. Mọi thanh toán đang ở Shopify | Giai đoạn 6 |
| Số dư, trừ tín dụng, hoàn tiền | Thiếu | Giai đoạn 6 và 7 |
| Sản phẩm số có hai file, đổi được miễn phí hay tốn tín dụng | Thiếu. Cách đăng ký loại nội dung và ô nhập liệu thì đã có mẫu | Giai đoạn 7 |
| Cất file để không ai tải thẳng bằng link | Thiếu. Mọi ảnh đang ở thư mục công khai | Giai đoạn 7 |
| Đóng dấu lên ảnh, truy ngược người tải | Thiếu | Giai đoạn 8 |
| Kiểm thử | Có một phần: test PHP và JavaScript chạy tách khỏi database. Chưa có test trên database thật, chưa có test trình duyệt lưu trong repo | Giai đoạn 6 đến 10 |
| Cho khách xem mà không phải cài gì | Có kịch bản video cho phần cũ | Giai đoạn 10 |

## 3. Bảy quyết định đã duyệt

Quyết định 1 đổi phạm vi đã duyệt trước đây.

| # | Đề xuất | Lý do | Cái giá phải trả |
|---|---|---|---|
| 1 | **WooCommerce chỉ bán gói tín dụng.** Quần áo và mỹ phẩm vẫn bán ở Shopify. | Tín dụng phải cộng vào đúng tài khoản WordPress. Mua qua Shopify thì chỉ có email để dò, khách gõ email khác là mất tín dụng. | Thêm một plugin lớn. Trang có hai nơi trả tiền, nên phải tách rõ trên giao diện. |
| 2 | **Viết plugin riêng** `wordpress/credits`, không gộp vào `wordpress/plugin`. | Cài được cho trang khác. Tắt đi thì tạp chí vẫn chạy. | Hai plugin phải giữ cùng cách viết. |
| 3 | **Tự viết sổ tín dụng**, không dùng plugin điểm thưởng có sẵn. | Đây là phần đáng học nhất: giao dịch, chống trừ hai lần, hoàn tiền. | Nhiều việc hơn. Với trang của khách hàng thật thì nên xét plugin có sẵn trước. |
| 4 | **Trả một lần, tải lại không tốn thêm.** Mỗi lần tải đóng dấu giờ mới. Tối đa 20 lượt tải mỗi ngày. | Khách đổi máy hay rớt mạng không mất tiền lần hai. | Một tài khoản có thể cho bạn bè dùng chung, chỉ bị chặn bớt bởi giới hạn ngày. |
| 5 | **Nội dung là bản vẽ phom áo và rập may**, tự vẽ bằng script như ảnh giữ chỗ hiện nay. | Hợp với Lụa Atelier, không vướng bản quyền. | Người xem phải tự liên hệ sang ngành của họ. |
| 6 | **Elementor chỉ dùng cho một trang đích**, kèm hai widget. Tạp chí giữ block theme. | Cho thấy plugin chạy được trong Elementor mà không phải dựng lại giao diện. | Thêm một plugin trong môi trường chạy thử. |
| 7 | **Phần mới có hai thứ tiếng:** chữ gốc trong plugin là tiếng Anh, kèm bản dịch tiếng Việt. Trang đích Elementor bằng tiếng Anh. | Khách nước ngoài đọc hiểu được demo. Tạp chí vẫn là tiếng Việt. | Phải giữ bản dịch khớp với mã. |

## 4. Cách làm

### Đường dẫn

| Đường dẫn | Nội dung |
|---|---|
| `/ban-ve/` và `/ban-ve/{slug}/` | Thư viện và trang từng bản vẽ |
| `/mua-tin-dung/` | Ba gói mẫu: 5, 12 và 30 tín dụng |
| `/thanh-toan/` | Thanh toán của WooCommerce, kiểu shortcode: 99 điểm Lighthouse, trong khi kiểu khối được 73 |
| `/tai-khoan/` | Trang tài khoản của WooCommerce, mở thẳng vào mục Tín dụng. Giai đoạn 7 thêm mục Bản vẽ của tôi |

Bấm chọn gói là đi thẳng tới thanh toán, không qua giỏ của WooCommerce. Nhờ vậy khách không gặp thêm một giỏ hàng nữa.

### Bảng dữ liệu

| Bảng | Giữ gì | Ràng buộc |
|---|---|---|
| `lua_credit_accounts` | Số dư, mã tài khoản dạng `LA-7F3K-92QM` | Mỗi người một dòng, mã không trùng |
| `lua_credit_entries` | Mỗi lần cộng hoặc trừ: số tín dụng, số dư sau đó, lý do, `ref` | `ref` không trùng, ví dụ `order:123`. Chỉ thêm, không sửa |
| `lua_credit_unlocks` | Ai đã mở khóa file nào, tốn bao nhiêu | Bộ ba người, bản vẽ và loại file không trùng. Có loại file vì bản cơ bản sau này cũng có thể tốn tín dụng |
| `lua_credit_downloads` | Ai tải file nào, lúc nào | |

Không lưu số dư trong `user_meta`. Hai yêu cầu cùng lúc sẽ cùng đọc thấy "còn 3" và cùng trừ.

### Trừ tín dụng

Cả bốn bước nằm trong một giao dịch database, hỏng bước nào thì hủy hết:

1. `SELECT balance … FOR UPDATE` khóa dòng số dư. Sổ đã có `ref` của file này nghĩa là đã mở khóa rồi: dừng, không trừ.
2. Không đủ tín dụng thì dừng. Giai đoạn 6 dùng cách này thay cho `UPDATE … WHERE balance >= n`, vì hoàn tiền cần biết số dư trước khi quyết định lấy lại bao nhiêu.
3. Đổi số dư, ghi một dòng vào sổ và một dòng vào `lua_credit_unlocks`.
4. Xác nhận giao dịch.

Mở khóa và tải về là hai việc tách rời. Ảnh xử lý lỗi thì khách bấm tải lại, không bị trừ lần nữa.

### Cộng tín dụng và hoàn tiền

- Cộng khi đơn sang trạng thái **hoàn tất**. Cùng một chỗ xử lý cho cả thẻ lẫn chuyển khoản được duyệt tay.
- Số tín dụng của gói được chép vào đơn lúc mua. Sau này đổi gói thì đơn cũ không đổi theo.
- Hoàn tiền thì trừ lại theo tỉ lệ số tiền hoàn. Khách đã dùng hết thì chỉ trừ tới 0 và ghi chú vào đơn cho người quản trị biết.
- Người quản trị cộng trừ tay được, bắt buộc ghi lý do.

### Cất file và đóng dấu

- File gốc nằm trong thư mục riêng, khai bằng hằng số `LUA_PRIVATE_DIR`. Trên máy bạn, đó là `.wp-private`, được gắn ra ngoài thư mục web. File `.htaccess` chỉ có tác dụng với Apache, nên mục Tình trạng website có một phép thử gọi từ bên ngoài.
- Trên trang chỉ hiện ảnh xem thử cỡ nhỏ, có chữ "Xem thử".
- Nút tải là biểu mẫu POST có nonce, chạy được khi không có JavaScript.
- Dấu gồm một dòng rõ ở mép dưới và các dòng mờ lặp chéo khắp ảnh, để cắt mép không mất dấu. Chữ tối có viền sáng, vì chữ một màu chìm mất ở chỗ hình dày nét.
- Khách được báo trước là tên và email sẽ nằm trên ảnh.
- Trang quản trị có ô tra mã tài khoản ra người tải.

Dấu chỉ làm việc chia sẻ khó hơn và truy được nguồn. Người cố tình vẫn xóa được bằng công cụ sửa ảnh, nên không hứa là chống sao chép.

## 5. Các giai đoạn

Cách làm như cũ: chạy thử, kiểm tra trên trình duyệt, cập nhật `LEARNING.md`, commit, báo cáo rồi dừng chờ duyệt.

| Giai đoạn | Sản phẩm bàn giao | Xong khi | Cần bạn làm trước |
|---|---|---|---|
| **6. Tài khoản và gói tín dụng** | WooCommerce trong `.wp-env.json`; cổng thanh toán giả chỉ bật ở máy cá nhân; đăng ký, đăng nhập; sổ tín dụng; cộng, hoàn, chỉnh tay | Mua gói xong số dư tăng đúng; chạy lại cùng một đơn không cộng hai lần; hoàn tiền trừ đúng; trang chủ và bài viết không tải file của WooCommerce | Duyệt kế hoạch này |
| **7. Thư viện bản vẽ** | Loại nội dung `lua_drawing` với sáu bản mẫu; kho file riêng; mở khóa và tải về | 20 yêu cầu cùng lúc với số dư đủ cho một bản thì chỉ trừ một lần; mở thẳng link file gốc bị chặn; đổi bản miễn phí thành tốn tín dụng chỉ bằng một ô trong trang sửa | Không |
| **8. Đóng dấu** | Đóng dấu lúc tải cho PNG, JPG và WebP; nhật ký tải; tra mã; xuất và xóa dữ liệu cá nhân theo công cụ có sẵn của WordPress | Tên tiếng Việt nhiều dấu hiện đúng; dấu đọc được trên nền sáng, nền tối và hình dày nét; ảnh 5000px không hết bộ nhớ | Không |
| **9. Trang đích bằng Elementor** | Hai widget: Bản vẽ, Gói tín dụng; một trang đích cho người bấm link từ mạng xã hội trên điện thoại | Xem link một bản vẽ, đăng ký xong quay lại đúng bản vẽ đó; đẹp ở 390, 768, 1024, 1280 và 1440px | Không |
| **10. Kiểm tra cuối và bộ trình bày** | Test trình duyệt cho trọn luồng mua, mở khóa, tải; rà bảo mật; ảnh chụp, kịch bản video ngắn và một trang giới thiệu tiếng Anh; thử làm link chạy ngay trong trình duyệt | Bản tải mới từ GitHub làm theo README chạy được; Lighthouse mobile từ 90 | Quay video theo kịch bản |

Link chạy trong trình duyệt dùng [WordPress Playground](https://wordpress.github.io/wordpress-playground/), miễn phí và không cần máy chủ. Mới kiểm là bản chạy bằng dòng lệnh có đủ Imagick và GD. Chưa thử bản trong trình duyệt, và nó dùng SQLite thay MySQL, nên có thể không làm được. Không được thì vẫn còn video và ảnh.

Test của sổ tín dụng phải chạy trên MySQL thật, vì thứ cần kiểm là khóa và giao dịch. Các test hiện có không đụng database, vẫn giữ nguyên.

## 6. Đã thử ngày 2/1/2027

Chạy trên một bản WordPress 7.2, PHP 8.3 dựng tạm rồi xóa, có plugin, theme và nội dung mẫu của dự án.

| Đã thử | Kết quả | Việc phải làm |
|---|---|---|
| WooCommerce 11.4.2 và Elementor 4.4.6 | Bật được cùng dự án. WordPress.org ghi cả hai đã kiểm với 7.2 | Ghi đúng số phiên bản trong `.wp-env.json` |
| WP-CLI khi bật WooCommerce | **Hết bộ nhớ 128MB** ngay ở lệnh liệt kê trang, nên `npm run seed` nhiều khả năng cũng hỏng | Đặt `WP_MEMORY_LIMIT` là `256M`. Đã thử, hết lỗi |
| Trang chủ và bài viết khi bật WooCommerce | **Tải thêm 13 file** CSS và JavaScript, có cả jQuery | Bỏ các file này ở trang không bán hàng, rồi đo lại Lighthouse |
| Gói tiếng Việt của WooCommerce | Trang giỏ hàng có đường dẫn `gio-hang`, **trùng trang đang có** | Tạo và gán sẵn các trang trước khi WooCommerce tự tạo |
| Cài đặt mặc định của WooCommerce | Cho mua không cần tài khoản, tắt đăng ký | Đổi ngược cả hai |
| Gói là sản phẩm ảo nhưng không có file tải | Theo mã nguồn WooCommerce, đơn dừng ở "đang xử lý" chứ không tự hoàn tất | Dùng bộ lọc `woocommerce_order_item_needs_processing` |
| Đóng dấu ảnh 2000px | GD 0,2 giây, Imagick 0,5 giây, dấu tiếng Việt hiện đúng | |
| Đóng dấu ảnh 6000px | GD **hết bộ nhớ**. Imagick 2,9 giây, tốn 589MB RAM | Dùng Imagick, giới hạn ảnh gốc 5000px |
| Tên khách chứa `@/đường/dẫn` hoặc `%[…]` | Imagick in nguyên văn, không đọc file | Vẫn giới hạn độ dài và bỏ ký tự điều khiển |
| Trang Elementor trên block theme | Mẫu mặc định giữ đầu trang. Mẫu Full Width và Canvas **mất đầu trang** | Dùng mẫu mặc định |

Giai đoạn 6 đã thử thêm gói tiếng Việt khi cài thật, và Lighthouse sau khi bỏ bớt file (99 đến 100). Chưa thử: trình soạn thảo của Elementor, Playground trong trình duyệt.

## 7. Rủi ro

1. **Demo bị hiểu nhầm là trang bán thật.** Vì vậy câu "Bản demo, không trừ tiền thật" có ở trang mua gói, trang thanh toán và trong video.
2. **Menu chính không còn chỗ.** Năm mục đã cần 1260px. Đề xuất: đặt link Bản vẽ ở trang chủ và chân trang, link Tài khoản cạnh nút giỏ.
3. **Đăng ký ảo để lấy file miễn phí.** Giai đoạn 6 có giới hạn số lần đăng ký. Xác nhận email cần dịch vụ gửi thư nên demo không có; khi làm cho khách thật thì thêm.
4. **Trình duyệt bên trong ứng dụng mạng xã hội** có thể không tải được file. Phải thử trên điện thoại thật, máy ảo không thay được.
5. **Chính sách hoàn tiền, thuế và hạn dùng tín dụng** tùy nước. Demo chỉ có nội dung mẫu. Làm cho khách thật thì khách phải tự quyết phần này.

## 8. Ngoài phạm vi

Đóng dấu PDF và video, gói thuê bao theo tháng, tặng tín dụng cho người khác, khóa file bằng DRM. Mọi thứ cần trả phí hoặc dùng tiền thật: cổng thanh toán thật, máy chủ, tên miền, dịch vụ gửi thư.

## 9. Nguồn đã tra

- [WooCommerce](https://wordpress.org/plugins/woocommerce/) và [Elementor](https://wordpress.org/plugins/elementor/) trên WordPress.org, [ghi chú phát hành WooCommerce](https://developer.woocommerce.com/category/changelog/)
- [Hướng dẫn HPOS](https://developer.woocommerce.com/docs/features/high-performance-order-storage/recipe-book/): đọc đơn bằng `wc_get_order()`, không đọc như bài viết
- [Hàm xử lý đơn và hoàn tiền của WooCommerce](https://woocommerce.github.io/code-reference/files/woocommerce-includes-wc-order-functions.html), đối chiếu với mã nguồn 11.4.2
- [Xuất](https://developer.wordpress.org/plugins/privacy/adding-the-personal-data-exporter-to-your-plugin/) và [xóa](https://developer.wordpress.org/plugins/privacy/adding-the-personal-data-eraser-to-your-plugin/) dữ liệu cá nhân trong plugin

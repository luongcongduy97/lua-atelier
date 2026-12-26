# Nhật ký học tập

Mỗi giai đoạn có ba phần: đã làm gì, vì sao, câu hỏi phỏng vấn. Hãy tự trả lời trước khi mở đáp án.

## Giai đoạn 0: Lên kế hoạch

### Đã làm gì

- Chia vai: WordPress giữ nội dung, Shopify giữ sản phẩm, tồn kho và thanh toán.
- Vẽ ba luồng: hiện sản phẩm, giỏ hàng, đồng bộ bằng webhook.
- Thiết kế mô hình dữ liệu, chọn handle làm khóa nối hai hệ thống.
- Tra tài liệu và chạy thử công cụ trước khi quyết định.

### Vì sao

**Kiểm tra tài liệu trước đã đổi bốn quyết định:**

| Điều hay gặp trong hướng dẫn cũ | Tài liệu hiện tại | Ảnh hưởng |
|---|---|---|
| Tạo custom app trong Shopify admin, chép token `shpat_` | Tạo app ở Dev Dashboard, tự đổi client ID và secret lấy token 24 giờ | Plugin phải biết tự lấy lại token |
| Skeleton dùng section và template JSON | Skeleton v2 dùng `{% block %}` trong template `.liquid` | Trang sản phẩm phải làm khác các trang còn lại để nhận app block |
| Thành phần lưu bằng danh sách chữ | CSV không nhập được kiểu đó | Chuyển sang metaobject |
| Gửi link dev store cho người xem | Dev store không tắt mật khẩu được | Cần video demo và chế độ dữ liệu giả |

**Vì sao không chép sản phẩm sang WordPress?** Chép thì phải giữ hai bản luôn khớp nhau, và giá sai là lỗi nghiêm trọng. Chỉ cache có hạn thì nếu webhook lỗi, dữ liệu vẫn tự đúng lại sau tối đa 10 phút.

**Vì sao cần dữ liệu giả?** Người khác chạy được dự án mà không cần tài khoản Shopify, test không phụ thuộc mạng, và bạn làm giao diện được trước khi có store.

### Câu hỏi phỏng vấn

<details>
<summary>1. Vì sao dùng cả WordPress và Shopify, thay vì WooCommerce hoặc blog có sẵn của Shopify?</summary>

WordPress mạnh về biên tập: block editor, custom post type, taxonomy. Shopify lo thanh toán, bảo mật thẻ và tồn kho. WooCommerce gom về một chỗ nhưng mình phải tự chịu trách nhiệm phần thanh toán và bảo trì. Blog của Shopify thì hạn chế về cấu trúc nội dung. Cái giá là phải tự nối hai hệ thống và có hai giỏ hàng. Nếu nội dung ít, tôi sẽ chỉ dùng Shopify.
</details>

<details>
<summary>2. Storefront API và Admin API khác nhau thế nào?</summary>

Storefront API dành cho phía người mua: đọc sản phẩm đã công khai, tạo giỏ hàng. Admin API dành cho phía quản trị: sửa sản phẩm, metafield, đơn hàng. Token Admin lộ ra thì người khác sửa được cửa hàng, nên chỉ dùng ở server và xin ít quyền nhất có thể.
</details>

<details>
<summary>3. Storefront API gọi được không cần token. Vậy sao dự án vẫn dùng token?</summary>

Không có token thì đọc được sản phẩm, bộ sưu tập và giỏ hàng, nhưng không đọc được metafield, metaobject và tag. Dự án cần metafield cho thành phần, loại da và bảng size.
</details>

<details>
<summary>4. Đã có webhook, sao vẫn đặt hạn cho cache?</summary>

Webhook có thể mất: server tắt, tunnel đứt, Shopify thử lại 8 lần trong 4 giờ rồi thôi. Hạn cache là lưới an toàn. Webhook giúp dữ liệu đúng nhanh, hạn cache bảo đảm dữ liệu cuối cùng sẽ đúng.
</details>

<details>
<summary>5. Vì sao đăng ký custom post type trong plugin chứ không trong theme?</summary>

Theme lo hiển thị, plugin lo dữ liệu và chức năng. Đăng ký trong theme thì khi đổi theme, từ điển và lookbook biến mất khỏi trang quản trị, dù dữ liệu vẫn còn trong database.
</details>

<details>
<summary>6. HMAC trong webhook giải quyết vấn đề gì?</summary>

Địa chỉ nhận webhook là công khai, ai cũng gửi được. Shopify ký nội dung bằng client secret mà chỉ hai bên biết. Mình tính lại chữ ký trên nội dung gốc rồi so sánh: khớp thì biết đúng là Shopify gửi và nội dung không bị sửa. Phải dùng `hash_equals` để thời gian so sánh không làm lộ chữ ký.
</details>

### Tự luyện

1. Mở `ARCHITECTURE.md`, che phần chữ, nhìn sơ đồ và tự kể lại luồng giỏ hàng.
2. Giải thích cho một người không biết lập trình: vì sao trang này cần hai hệ thống?

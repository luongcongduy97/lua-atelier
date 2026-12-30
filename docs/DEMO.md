# Kịch bản demo

Dùng để quay video hoặc trình bày lúc phỏng vấn. Nên gói trong khoảng bốn phút: người xem nhớ ba điều đã là nhiều.

Dev store luôn hỏi mật khẩu nên nhà tuyển dụng khó tự vào xem. Video là thứ họ xem đầu tiên.

**Ba điều muốn họ nhớ:**

1. Tạp chí WordPress bán được hàng của Shopify, ngay trong bài viết.
2. Đổi giá một bên, bên kia đổi theo ngay.
3. Shopify sập thì tạp chí vẫn chạy.

## Chuẩn bị trước khi quay

**Che thông tin cá nhân**

- [ ] Mở một cửa sổ Chrome mới ở chế độ Khách (Guest), để không lộ tên, dấu trang và các tab khác.
- [ ] Trang quản trị Shopify, mục **Đơn hàng**: đừng mở lúc quay. Đơn thử có thể chứa địa chỉ và số điện thoại thật.
- [ ] Đóng file `.env` và mọi trang có Client secret hoặc token.
- [ ] Tắt thông báo trên máy.

**Bật mọi thứ**

- [ ] Docker Desktop đang mở. Trong Terminal, ở thư mục dự án:

```bash
npm start
```

```bash
npm run sync
```

- [ ] Vào <https://lua-atelier-dev.myshopify.com>, nhập mật khẩu xem cửa hàng trước, để lúc quay không bị hỏi.
- [ ] Đăng nhập sẵn <https://admin.shopify.com/store/lua-atelier-dev/products>.
- [ ] Giỏ hàng trống ở cả hai trang.
- [ ] Phóng to trình duyệt và chữ Terminal để người xem trên điện thoại đọc được.

Quay màn hình trên Mac: bấm **Cmd + Shift + 5**, chọn **Quay phần được chọn**.

## Kịch bản

### 1. Mở đầu

**Trang:** <http://localhost:8888>

**Làm:** cuộn chậm hết trang chủ.

**Nói:** "Đây là Lụa Atelier, một tạp chí mà mua hàng được. Phần nội dung chạy bằng WordPress, tôi viết theme và plugin riêng. Sản phẩm và thanh toán nằm ở Shopify."

### 2. Sản phẩm trong bài viết

**Trang:** <http://localhost:8888/bai-viet/mac-lua-giua-mua-nom/>

**Làm:** cuộn tới hai món đồ giữa bài. Chọn size **M / Kem** cho Áo lụa cổ đổ, bấm **Thêm vào giỏ**. Ngăn kéo giỏ hàng mở ra, bấm **Đóng**.

**Nói:** "Giá và tồn kho lấy từ Shopify, WordPress chỉ nhớ tạm mười phút. Mã giỏ hàng nằm trong cookie mà JavaScript không đọc được."

### 3. Shop the look

**Trang:** <http://localhost:8888/lookbook/gac-tra/>

**Làm:** bấm từng điểm trên ảnh. Bấm **Mua trọn bộ** khi chưa chọn size để thấy lời nhắc. Chọn size cả ba món rồi bấm lại.

**Nói:** "Cả bộ vào giỏ trong một lần gọi. Tôi không chọn sẵn size, vì mua nhiều món một lúc rất dễ nhầm."

### 4. Trắc nghiệm da

**Trang:** <http://localhost:8888/trac-nghiem-da/>

**Làm:** trả lời năm câu, bấm **Xem kết quả**.

**Nói:** "Phần này không cần JavaScript, server chấm điểm. Test chạy hết 324 cách trả lời."

### 5. Thanh toán

**Trang:** <http://localhost:8888/gio-hang/>

**Làm:** bấm **Thanh toán**, dừng ở trang thanh toán của Shopify. Không điền gì.

**Nói:** "Từ đây là Shopify lo. WordPress không bao giờ thấy địa chỉ hay thẻ của khách."

### 6. Cửa hàng

**Trang:** <https://lua-atelier-dev.myshopify.com/products/vay-lua-hai-day>

**Làm:** bấm **Tìm size của tôi**, điền ngực `82`, eo `68`, mông `97`, bấm **Xem size**, rồi **Chọn size L**. Kéo xuống mục **Đọc trước khi mua**.

**Nói:** "Theme này tôi viết bằng Liquid. Số đo tính ngay trên máy khách, không gửi đi đâu. Các bài viết ở đây do WordPress tự gửi sang."

### 7. Đồng bộ, phần hay nhất

**Trang:** ba cửa sổ cạnh nhau: Terminal đang chạy `npm run sync`, trang quản trị sản phẩm, và <http://localhost:8888/bai-viet/tui-coi-di-het-mua-he/>

**Làm:** đổi giá **Túi cói đan tay** thành `1.500.000`, bấm **Lưu**. Chỉ vào dòng `products/update  đã làm mới` trong Terminal. Tải lại bài viết.

**Nói:** "Shopify gửi tin báo kèm chữ ký. Plugin kiểm tra chữ ký rồi mới làm mới đúng món đó. Tin giả thì bị từ chối."

### 8. Kết

**Chỗ làm:** Terminal

```bash
npm test
```

**Nói:** "Có 63 test PHP và 14 test JavaScript. Mã nguồn và tài liệu nằm trên GitHub, bạn chạy thử được mà không cần tài khoản Shopify."

## Sau khi quay

- [ ] Đổi giá **Túi cói đan tay** về `1.450.000`.
- [ ] Bấm **Ctrl + C** ở cửa sổ `npm run sync`.
- [ ] Xem lại video một lượt, tìm tên, email, địa chỉ hoặc mã bí mật lọt vào hình.
- [ ] Đăng lên YouTube ở chế độ **Không công khai** (Unlisted), rồi thêm link vào đầu `README.md`.

## Khi có sự cố lúc trình bày trực tiếp

| Sự cố | Cách xử lý |
|---|---|
| Mất mạng hoặc Shopify lỗi | Nói thẳng, rồi biến nó thành phần demo: tải lại một bài viết, giá cũ vẫn hiện |
| `npm run sync` không chạy | Bỏ phần 7, mở `webhook.php` và chạy `npm test` để giải thích thay |
| Không có Docker | Chiếu video đã quay |

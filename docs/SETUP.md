# Cài đặt và những việc bạn phải tự làm

Tôi không tạo tài khoản, đăng nhập hay lấy token thay bạn được. Bạn không cần làm hết ngay: mỗi mục ghi rõ cần trước giai đoạn nào.

**Không dán token hay secret vào khung chat.** Chỉ điền vào file `.env` trên máy bạn.

## Trước giai đoạn 1

Để tự chạy dự án trên máy mình:

- [ ] Cài [Docker Desktop](https://www.docker.com/products/docker-desktop/) và mở nó lên.
- [ ] Cài [Node.js](https://nodejs.org/) bản 24 (LTS). Bản 22 cũng được nếu từ 22.22.2 trở lên.
- [ ] Cài [Git](https://git-scm.com/).
- [ ] Có tài khoản GitHub để lưu dự án.

Chưa cần gì từ Shopify.

### Chạy phần WordPress trên Mac

Mở Docker Desktop và đợi biểu tượng cá voi đứng yên. Mở Terminal, làm lần lượt. Chưa có mã trên máy thì tải về trước:

```bash
git clone https://github.com/luongcongduy97/lua-atelier.git
```

```bash
cd lua-atelier
```

Cài công cụ `wp-env` vào đúng thư mục dự án (không cài vào cả máy):

```bash
npm install
```

Khởi động WordPress. Lần đầu mất vài phút vì Docker phải tải ảnh nền:

```bash
npm start
```

Nạp nội dung mẫu. Chạy lại bao nhiêu lần cũng không tạo trùng:

```bash
npm run seed
```

Xong thì mở <http://localhost:8888>. Trang quản trị ở <http://localhost:8888/wp-admin>, tài khoản `admin`, mật khẩu `password`. Đây là tài khoản mặc định của `wp-env`, chỉ dùng trên máy bạn.

| Lệnh | Việc |
|---|---|
| `npm start` | Bật WordPress, tự bật plugin và theme |
| `npm stop` | Tắt, dữ liệu vẫn còn |
| `npm run seed` | Nạp nội dung mẫu, giữ nguyên thứ đã có |
| `npm run seed:force` | Đưa các mục mẫu về nội dung gốc, **mất sửa đổi của bạn trên các mục đó** |
| `npm test` | Chạy test PHP |
| `npm run wp -- <lệnh>` | Chạy WP-CLI, ví dụ `npm run wp -- post list` |

### Khi gặp lỗi

| Hiện tượng | Cách xử lý |
|---|---|
| `Cannot connect to the Docker daemon` hoặc `failed to connect to the docker API` | Docker Desktop chưa mở |
| Cổng 8888 đang bận | `WP_ENV_PORT=8890 npm start` rồi mở `localhost:8890` |
| `/lookbook/` báo 404 | `npm run wp -- rewrite flush` |
| Trang tiếng Anh | Chạy lại `npm run seed` khi có mạng để tải gói tiếng Việt |
| Muốn làm lại từ đầu | `npx wp-env destroy` (xóa hết dữ liệu WordPress của dự án), rồi `npm start` và `npm run seed` |

Đừng chạy bằng `sudo`: Apache trong Docker từ chối chạy với user root.

## Trước giai đoạn 2: dev store

- [ ] Đăng ký tài khoản Shopify Partner (miễn phí), rồi vào [Dev Dashboard](https://dev.shopify.com/dashboard/).
- [ ] Chọn **Stores → Create store → Dev**. Đặt tên `lua-atelier-dev`, gói **Basic**. Tên miền `myshopify.com` **không đổi được** về sau.

  Phải tạo store từ Dev Dashboard. Store tạo ở nơi khác có thể không thuộc tổ chức của bạn, và app ở giai đoạn 5 sẽ báo lỗi `shop_not_permitted`.
- [ ] Trong trang quản trị của store, vào **Settings → General**, đặt tiền tệ là **VND** trước khi nhập sản phẩm.
- [ ] Vào **Settings → Payments**, bật cổng thanh toán thử nghiệm để đặt đơn thử.
- [ ] Đăng nhập Shopify CLI. Lệnh này mở trình duyệt để bạn xác nhận:

```bash
npx @shopify/cli@latest theme dev --store lua-atelier-dev
```

- [ ] Đặt repo GitHub ở chế độ công khai trước khi nhập CSV, vì Shopify tải ảnh sản phẩm từ URL công khai.

Thứ tự nạp dữ liệu, tôi sẽ viết sẵn script và hướng dẫn chi tiết ở giai đoạn 2:

1. Chạy script tạo metaobject và định nghĩa metafield.
2. Nhập `products.csv` ở **Products → Import**.
3. Chạy script tạo bộ sưu tập cha.

Làm ngược thứ tự thì các cột metafield sẽ không khớp.

## Trước giai đoạn 3: token Storefront API

- [ ] Cài kênh [Headless](https://apps.shopify.com/headless) vào store, tạo một storefront.
- [ ] Bật quyền đọc sản phẩm, đọc metaobject, đọc và ghi giỏ hàng.
- [ ] **Đưa 24 sản phẩm lên kênh Headless**: chọn tất cả ở trang Products rồi thêm kênh bán. Quên bước này thì API trả về rỗng dù token đúng.
- [ ] Chép `.env.example` thành `.env`, điền `SHOPIFY_STORE_DOMAIN` và `SHOPIFY_STOREFRONT_PRIVATE_TOKEN` (lấy **private** token, không phải public).

## Trước giai đoạn 5: app và webhook

Shopify admin không còn cho tạo custom app mới. Các hướng dẫn cũ kiểu "Settings → Develop apps → lấy token `shpat_`" không dùng được nữa.

- [ ] Trong Dev Dashboard, chọn **Apps → Create app**, đặt tên `lua-atelier-sync`.
- [ ] Tạo một version với quyền `read_products` và `write_products`, bấm **Release**.
- [ ] Bấm **Install app**, chọn dev store.
- [ ] Vào **Settings** của app, chép **Client ID** và **Client secret** vào `.env`.
- [ ] Cài một công cụ tunnel, ví dụ [cloudflared](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/). WordPress chạy ở `localhost`, Shopify cần một địa chỉ HTTPS công khai để gửi webhook.

## Xem cửa hàng sau khi có dev store

Dev store luôn hỏi mật khẩu và không tắt được. Xem hoặc đổi mật khẩu ở **Online Store → Preferences**. Khi phỏng vấn, đưa mật khẩu này cho người xem hoặc cho họ xem video demo. Đây chỉ là mật khẩu xem trang, không phải mật khẩu quản trị.

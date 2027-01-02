# Lụa Atelier

Một tạp chí làm đẹp và thời trang mà mua hàng được. **WordPress** lo nội dung, **Shopify** lo sản phẩm và thanh toán, hai bên tự đồng bộ với nhau.

Đây là dự án học tập và portfolio. Lụa Atelier là thương hiệu hư cấu, mọi sản phẩm và giá đều là dữ liệu mẫu.

> **In English:** a content-commerce portfolio project. A custom WordPress block theme and plugin render live Shopify products inside articles, handle the cart, and hand off to Shopify checkout. HMAC-verified webhooks keep prices fresh; related articles flow back to Shopify product pages through a theme app extension. Runs locally with mock data, no Shopify account needed: `npm install && npm start && npm run seed`.

![Trang chủ tạp chí: ảnh lụa cánh sen bên trái, tên bài Mặc lụa giữa mùa nồm bên phải](docs/images/trang-chu.webp)

## Làm được gì

| | |
|---|---|
| ![Ngăn kéo giỏ hàng mở trên một bài viết](docs/images/gio-hang.webp) **Sản phẩm trong bài viết.** Giá và tồn kho lấy từ Shopify. Thêm vào giỏ ngay trong bài, thanh toán trên Shopify. | ![Ảnh lookbook có điểm bấm và danh sách ba món đồ](docs/images/shop-the-look.webp) **Shop the look.** Bấm điểm trên ảnh, chọn size từng món, mua trọn bộ trong một lần bấm. |
| ![Kết quả trắc nghiệm da và chu trình bốn bước](docs/images/trac-nghiem-da.webp) **Trắc nghiệm da.** Năm câu hỏi, ra loại da và chu trình bốn bước. Chạy được khi không có JavaScript. | ![Trang sản phẩm Áo lụa cổ đổ với ô chọn size và màu](docs/images/san-pham.webp) **Cửa hàng Shopify.** Theme Liquid riêng, có gợi ý size theo số đo và các bài viết liên quan. |

![Ba màn hình điện thoại: sản phẩm trong bài, điểm bấm trên ảnh, tìm size](docs/images/dien-thoai.webp)

<sub>Ảnh tạp chí chụp khi chạy bằng dữ liệu giả. Ảnh cửa hàng chụp trên máy chủ mô phỏng theme. Dự án đã chạy thật với một dev store của Shopify, nhưng dev store luôn hỏi mật khẩu nên không có link xem trực tiếp.</sub>

## Hai bên nói chuyện với nhau thế nào

```mermaid
flowchart LR
    K([Khách])
    subgraph WP["WordPress: tạp chí"]
        T[Block theme]
        P[Plugin]
        C[(Cache 10 phút,<br/>giữ bản cũ 24 giờ)]
    end
    subgraph SH["Shopify: cửa hàng"]
        SF[Storefront API]
        TH[Theme Liquid<br/>và app extension]
        CO[Thanh toán]
    end
    K -->|đọc bài, thêm vào giỏ| T --> P <--> C
    P -->|sản phẩm, giỏ hàng| SF
    K -->|trả tiền| CO
    SH -->|webhook có chữ ký HMAC| P
    P -->|bài viết liên quan| TH
```

Vài chỗ đáng xem trong mã:

- **Shopify sập thì bài viết vẫn hiện:** [`products.php`](wordpress/plugin/includes/shopify/products.php) dùng bản cũ, và chỉ để một lượt xem phải chờ.
- **Kiểm tra webhook:** [`webhook.php`](wordpress/plugin/includes/shopify/webhook.php) tính HMAC trên nội dung gốc, bỏ qua tin trùng.
- **Giỏ hàng:** [`cart.php`](wordpress/plugin/includes/shopify/cart.php) giữ mã giỏ trong cookie `HttpOnly`, kiểm tra cả nonce lẫn `Origin`.
- **Hai nguồn dữ liệu, một hợp đồng:** [`interfaces.php`](wordpress/plugin/includes/shopify/interfaces.php) cho phép chạy bằng file JSON hoặc Shopify mà không sửa gì ở nơi khác.
- **Vẽ sợi chỉ trên ảnh:** [`look.php`](wordpress/plugin/includes/look.php) tính chỗ đặt nhãn ở server, trình duyệt không phải đo đạc.

## Chạy thử

Cần [Docker Desktop](https://www.docker.com/products/docker-desktop/) đang mở, [Node.js](https://nodejs.org/) từ 24.15 (hoặc 22.22.2) và Git. **Không cần tài khoản Shopify.**

```bash
git clone https://github.com/luongcongduy97/lua-atelier.git
```

```bash
cd lua-atelier
```

```bash
npm install
```

Bật WordPress. Lần đầu mất vài phút để Docker tải ảnh nền:

```bash
npm start
```

Nạp nội dung mẫu:

```bash
npm run seed
```

Mở <http://localhost:8888>. Vài chỗ nên xem trước:

- [Mặc lụa giữa mùa nồm](http://localhost:8888/bai-viet/mac-lua-giua-mua-nom/): bài viết có sản phẩm
- [Gác trà](http://localhost:8888/lookbook/gac-tra/): Shop the look
- [Trắc nghiệm da](http://localhost:8888/trac-nghiem-da/)
- [Trang quản trị](http://localhost:8888/wp-admin), tài khoản `admin`, mật khẩu `password` (mặc định của `wp-env`, chỉ dùng trên máy bạn)

Ở chế độ này nút Thanh toán mở một trang ghi rõ là bản demo. Muốn nối với cửa hàng Shopify của bạn thì làm theo [docs/SETUP.md](docs/SETUP.md), trong đó có cả bảng xử lý lỗi.

## Kiểm thử

```bash
npm test
```

```bash
npm run test:js
```

- 63 test PHP và 14 test JavaScript: cache, giỏ hàng, chữ ký webhook, chấm điểm trắc nghiệm, gợi ý size.
- 31 test cho phần tín dụng, chạy trên MySQL thật, gồm 20 tiến trình cùng tiêu một tín dụng.
- Lighthouse mobile: 100 ở cả bốn hạng mục cho trang chủ, bài viết, bộ ảnh và trắc nghiệm, đo trên máy cá nhân.
- Dùng được bằng bàn phím, không có lỗi axe ở các trang đã kiểm tra, tôn trọng `prefers-reduced-motion`.

## Hạn chế đã biết

- Chưa đưa lên máy chủ thật. Dev store luôn có mật khẩu, và chỉ thanh toán thử được.
- Giỏ ở tạp chí và giỏ ở cửa hàng là hai giỏ riêng. Mang giỏ từ tạp chí sang thì giỏ cũ bên cửa hàng bị thay.
- Ảnh sản phẩm và lookbook là ảnh giữ chỗ vẽ bằng thuật toán.
- Chưa kiểm tra bằng trình đọc màn hình và chưa thử kỹ trên Safari.

## Tài liệu

| Tài liệu | Nội dung |
|---|---|
| [docs/SETUP.md](docs/SETUP.md) | Cài đặt, nối Shopify, xử lý lỗi |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Luồng dữ liệu, mô hình dữ liệu, bảo mật |
| [docs/PLAN.md](docs/PLAN.md) | Sitemap, các quyết định, rủi ro |
| [docs/LEARNING.md](docs/LEARNING.md) | Nhật ký học: vì sao làm vậy, lỗi đã gặp, câu hỏi phỏng vấn |
| [docs/DEMO.md](docs/DEMO.md) | Kịch bản trình bày và quay video |

```
wordpress/theme    block theme: theme.json, template, pattern, phông chữ
wordpress/plugin   custom post type, từ điển, nối Shopify, giỏ hàng, nội dung mẫu
wordpress/credits  bán gói tín dụng bằng WooCommerce (thanh toán giả), đang làm tiếp phần bản vẽ
wordpress/scripts  chuẩn bị cấu hình trước khi bật WordPress
shopify/theme      theme Liquid, dựng từ Skeleton
shopify/app        cấu hình webhook và theme app extension
shopify/data       catalog.json (nguồn của 24 sản phẩm), products.csv, ảnh giữ chỗ
shopify/scripts    sinh CSV, chuẩn bị dev store, bật đồng bộ
docs/              tài liệu
```

Dự án được làm cùng trợ lý AI (Claude).

## Giấy phép

Mã trong `wordpress/` theo [GPL-2.0-or-later](wordpress/LICENSE). Theme Shopify dựng từ [Skeleton](https://github.com/Shopify/skeleton-theme), theo [`shopify/theme/LICENSE.md`](shopify/theme/LICENSE.md): chỉ dùng cho theme chạy với Shopify. Phông Be Vietnam Pro và Noto Serif Display theo SIL OFL 1.1, giấy phép nằm trong `wordpress/theme/assets/fonts`. Ảnh hiện vật từ kho ảnh mở của The Metropolitan Museum of Art (CC0), danh sách đầy đủ ở trang `/nguon-anh/`.

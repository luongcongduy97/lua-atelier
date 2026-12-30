# Lụa Atelier

Tạp chí làm đẹp và thời trang mà mua hàng được. WordPress lo nội dung, Shopify lo sản phẩm và thanh toán.

Dự án học tập và portfolio. Lụa Atelier là thương hiệu hư cấu, mọi sản phẩm và giá đều là dữ liệu mẫu.

**Trạng thái:** xong giai đoạn 1 (WordPress) và 2 (Shopify). Xong giai đoạn 3 (nối hai bên): sản phẩm trong bài viết, giỏ hàng, chuyển sang thanh toán. Xong giai đoạn 4: Shop the look, mua trọn bộ, trắc nghiệm da, gợi ý size. Giai đoạn 5 (đồng bộ bằng webhook, bài viết liên quan trên trang sản phẩm) đã viết xong, chờ thử trên dev store.

## Chạy thử

Cần Docker Desktop đang mở và Node 24.15 trở lên (hoặc 22.22.2 trở lên).

```bash
npm install
```

```bash
npm start
```

```bash
npm run seed
```

Mở <http://localhost:8888>. Không cần tài khoản Shopify: chưa có token thì trang dùng dữ liệu giả, giỏ hàng vẫn chạy, nút Thanh toán mở một trang ghi rõ là bản demo. Hướng dẫn chi tiết, cách xử lý lỗi và các bước đưa cửa hàng lên Shopify ở [docs/SETUP.md](docs/SETUP.md).

## Tài liệu

| Tài liệu | Nội dung |
|---|---|
| [docs/PLAN.md](docs/PLAN.md) | Sitemap, giai đoạn, thiết kế, rủi ro |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Sơ đồ, mô hình dữ liệu, bảo mật |
| [docs/SETUP.md](docs/SETUP.md) | Việc cần tự làm: tài khoản, dev store, token |
| [docs/LEARNING.md](docs/LEARNING.md) | Nhật ký học và câu hỏi phỏng vấn |

```
wordpress/theme    block theme: theme.json, template, pattern, phông chữ
wordpress/plugin   custom post type, từ điển, nối Shopify, giỏ hàng, nội dung mẫu (seed)
wordpress/scripts  chuẩn bị cấu hình trước khi bật WordPress
shopify/theme      theme Liquid, dựng từ Skeleton
shopify/data       catalog.json (nguồn của 24 sản phẩm), products.csv, ảnh giữ chỗ
shopify/scripts    sinh CSV, chuẩn bị dev store, bật đồng bộ
shopify/app        cấu hình webhook và theme app extension
docs/              tài liệu
```

## Giấy phép

Mã WordPress theo GPL-2.0-or-later. Theme Shopify dựng từ [Skeleton](https://github.com/Shopify/skeleton-theme), theo `shopify/theme/LICENSE.md`: chỉ dùng cho theme chạy với Shopify. Phông Be Vietnam Pro và Noto Serif Display theo SIL OFL 1.1, giấy phép nằm trong `wordpress/theme/assets/fonts`. Ảnh hiện vật từ kho ảnh mở của The Metropolitan Museum of Art (CC0), danh sách đầy đủ ở trang `/nguon-anh/`.

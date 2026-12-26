# Lụa Atelier

Tạp chí làm đẹp và thời trang mà mua hàng được. WordPress lo nội dung, Shopify lo sản phẩm và thanh toán.

Dự án học tập và portfolio. Lụa Atelier là thương hiệu hư cấu, mọi sản phẩm và giá đều là dữ liệu mẫu.

**Trạng thái:** đã làm xong giai đoạn 1 (WordPress), đang chờ duyệt. Chưa có phần Shopify, giỏ hàng, trắc nghiệm da và điểm bấm Shop the look.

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

Mở <http://localhost:8888>. Hướng dẫn chi tiết và cách xử lý lỗi ở [docs/SETUP.md](docs/SETUP.md).

## Tài liệu

| Tài liệu | Nội dung |
|---|---|
| [docs/PLAN.md](docs/PLAN.md) | Sitemap, giai đoạn, thiết kế, rủi ro |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Sơ đồ, mô hình dữ liệu, bảo mật |
| [docs/SETUP.md](docs/SETUP.md) | Việc cần tự làm: tài khoản, dev store, token |
| [docs/LEARNING.md](docs/LEARNING.md) | Nhật ký học và câu hỏi phỏng vấn |

```
wordpress/theme    block theme: theme.json, template, pattern, phông chữ
wordpress/plugin   custom post type, từ điển, khối riêng, nội dung mẫu (seed)
shopify/theme      theme Liquid, dựng từ Skeleton
shopify/app        cấu hình webhook và theme app extension
docs/              tài liệu
```

## Giấy phép

Mã WordPress theo GPL-2.0-or-later. Phông Be Vietnam Pro và Noto Serif Display theo SIL OFL 1.1, giấy phép nằm trong `wordpress/theme/assets/fonts`. Ảnh hiện vật từ kho ảnh mở của The Metropolitan Museum of Art (CC0), danh sách đầy đủ ở trang `/nguon-anh/`.

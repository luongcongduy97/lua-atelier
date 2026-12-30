# Lụa Atelier: hướng dẫn cho Claude

Dự án portfolio để chủ dự án **học** WordPress và Shopify rồi đưa vào CV. Trả lời bằng tiếng Việt, giải thích vì sao, không chỉ đưa mã.

Lụa Atelier là thương hiệu hư cấu, cao cấp, về làm đẹp và thời trang cho phụ nữ: một tạp chí mà mua hàng được. Giao diện tiếng Việt, tiền tệ VND.

## Đọc trước khi làm

- `docs/PLAN.md`: sitemap, sáu quyết định đã duyệt, các giai đoạn, rủi ro.
- `docs/ARCHITECTURE.md`: luồng dữ liệu, tên kỹ thuật của CPT, taxonomy, metafield, 24 sản phẩm, bảo mật.
- `docs/design/style-tile.html`: hướng thiết kế đã duyệt. Font và giấy phép OFL nằm trong `docs/design/fonts`.
- `docs/SETUP.md`: việc chủ dự án phải tự làm.

Muốn làm khác một quyết định đã duyệt thì hỏi trước.

## Cách làm việc

- Làm từng giai đoạn. Xong một giai đoạn: chạy thử, kiểm tra trên trình duyệt (điện thoại và máy tính), cập nhật `docs/LEARNING.md`, commit, báo cáo rồi **dừng lại chờ duyệt**.
- `docs/LEARNING.md` mỗi giai đoạn có: đã làm gì, vì sao, vài câu hỏi phỏng vấn kèm đáp án.
- Tra tài liệu chính thức mới nhất trước khi dùng API hoặc lệnh, không dựa vào trí nhớ.
- Báo cáo đúng sự thật: việc nào chưa kiểm tra thì nói là chưa.

## Yêu cầu kỹ thuật

- Token và secret chỉ nằm trong `.env`, không commit, không yêu cầu dán vào khung chat. Có biến mới thì thêm vào `.env.example`.
- PHP: sanitize đầu vào, escape đầu ra, dùng nonce và kiểm tra quyền.
- Webhook phải xác thực HMAC.
- Không có token Shopify thì vẫn chạy được bằng dữ liệu giả.
- Dùng được bằng bàn phím, ảnh có alt, tôn trọng `prefers-reduced-motion`. Lighthouse mobile từ 90.
- Chỉ dùng ảnh được phép và ghi nguồn, hoặc ảnh giữ chỗ. Không sao chép thương hiệu thật.
- Custom post type và taxonomy đăng ký trong `wordpress/plugin`, không trong theme.

## Điều đã kiểm chứng, đỡ phải dò lại

- `@wordpress/env` 12.4.1 chạy WordPress 7.2 với PHP 8.3 trên Docker. Không chạy bằng root: Apache sẽ từ chối khởi động.
- Đặt `"testsEnvironment": false` trong `.wp-env.json`. Mặc định bật môi trường test đã bị khai tử.
- `wp-env start --runtime=php` không cần Docker nhưng dùng SQLite và không có `wp-env run`.
- `@wordpress/scripts` 38 cần Node ≥ 22.22.2 hoặc ≥ 24.15.
- Skeleton v2 không có `sections/` và không dùng template JSON. Giữ nguyên `LICENSE.md` của nó trong `shopify/theme`.
- Noto Serif Display chỉ dùng từ 24px. Giá tiền dùng Be Vietnam Pro.
- Slug cỡ chữ trong `theme.json` không đặt có số (`h2`): WordPress đổi tên biến CSS thành `h-2`.
- Cỡ chữ ghi thẳng trong `styles` của `theme.json` cũng bị co giãn theo màn hình. Muốn giữ cố định thì tạo preset có `"fluid": false`.
- Khối `core/post-terms` không in taxonomy có `publicly_queryable => false`.
- Khai báo `@font-face`: file `latin-ext` đứng trước `vietnamese`, nếu không trang tiếng Việt sẽ tải thêm 174KB.
- Khối chỉ đọc dữ liệu thì viết bằng PHP với `autoRegister`, không cần build.
- Lệnh thường dùng: `npm start`, `npm run seed`, `npm test`, `npm run wp -- <lệnh>`.
- `shopify store auth` và `shopify store execute` chạy Admin GraphQL bằng phiên đăng nhập, không cần token. Dùng qua `npm run shopify:login` và `npm run shopify:setup`.
- Admin API 2026-10: bộ sưu tập dùng `sources`, không dùng `ruleSet`. Lược đồ để kiểm tra truy vấn: `https://shopify.dev/admin-graphql-direct-proxy/2026-10`, không cần đăng nhập.
- Sửa sản phẩm trong `shopify/data/catalog.json` rồi chạy `npm run shopify:csv`. Không sửa tay `products.csv`.
- Khi kiểm tra giao diện, thử cả 1024 và 1280px, không chỉ 390 và 1440px. Menu ngang cần từ 1260px ở Shopify (năm mục) và 1100px ở WordPress (bốn mục; thêm "Cửa hàng" thì nâng lên 1260px).
- `{% doc %}` không dùng được trong section, chỉ trong block và snippet. Sửa theme xong chạy `npm run shopify:check`.
- Metafield trỏ tới metaobject phải khai `metaobject_definition_id`. Tài liệu có ghi `metaobject_definition_type`, nhưng dev store thật từ chối với lỗi "Validations require that you select a metaobject" (28/12/2026).

# Lụa Atelier: hướng dẫn cho Claude

Dự án portfolio để chủ dự án **học** WordPress và Shopify rồi đưa vào CV. Trả lời bằng tiếng Việt, giải thích vì sao, không chỉ đưa mã.

Lụa Atelier là thương hiệu hư cấu, cao cấp, về làm đẹp và thời trang cho phụ nữ: một tạp chí mà mua hàng được. Giao diện tiếng Việt, tiền tệ VND.

## Đọc trước khi làm

- `docs/PLAN.md`: sitemap, sáu quyết định đã duyệt, các giai đoạn, rủi ro.
- `docs/ARCHITECTURE.md`: luồng dữ liệu, tên kỹ thuật của CPT, taxonomy, metafield, 24 sản phẩm, bảo mật.
- `docs/design/style-tile.html`: hướng thiết kế đã duyệt. Font và giấy phép OFL nằm trong `docs/design/fonts`.
- `docs/SETUP.md`: việc chủ dự án phải tự làm.
- `docs/PLAN-BAN-VE.md`: phần mở rộng, giai đoạn 6 đến 10. Chỉ để demo và không được tốn phí.

Muốn làm khác một quyết định đã duyệt thì hỏi trước.

## Cách làm việc

- Làm từng giai đoạn. Xong một giai đoạn: chạy thử, kiểm tra trên trình duyệt (điện thoại và máy tính), cập nhật `docs/LEARNING.md`, commit, báo cáo rồi **dừng lại chờ duyệt**.
- `docs/LEARNING.md` mỗi giai đoạn có: đã làm gì, vì sao, vài câu hỏi phỏng vấn kèm đáp án.
- Tra tài liệu chính thức mới nhất trước khi dùng API hoặc lệnh, không dựa vào trí nhớ.
- Báo cáo đúng sự thật: việc nào chưa kiểm tra thì nói là chưa.
- Khi chỉ chủ dự án thao tác, mỗi bước ghi rõ đang ở **trang nào** (kèm địa chỉ), bấm **nút nào, ở vị trí nào**, và thấy gì thì là đúng. Đừng viết tắt kiểu "vào Settings của app".

## Yêu cầu kỹ thuật

- Token và secret chỉ nằm trong `.env`, không commit, không yêu cầu dán vào khung chat. Có biến mới thì thêm vào `.env.example`.
- PHP: sanitize đầu vào, escape đầu ra, dùng nonce và kiểm tra quyền.
- Webhook phải xác thực HMAC.
- Không có token Shopify thì vẫn chạy được bằng dữ liệu giả.
- Dùng được bằng bàn phím, ảnh có alt, tôn trọng `prefers-reduced-motion`. Lighthouse mobile từ 90.
- Chỉ dùng ảnh được phép và ghi nguồn, hoặc ảnh giữ chỗ. Không sao chép thương hiệu thật.
- Custom post type và taxonomy của tạp chí đăng ký trong `wordpress/plugin`, không trong theme. Riêng `lua_drawing` nằm trong `wordpress/credits`.
- `wordpress/credits` đứng riêng: không gọi plugin tạp chí hay theme. Chữ gốc tiếng Anh, dịch trong `languages/`. Mọi thay đổi số dư đi qua `record()`.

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
- Cấu hình wp-env đổi (kể cả `.wp-env.override.json`) thì wp-env **xóa thư mục WordPress rồi tải lại** và đặt lại đường dẫn. Vì vậy `uploads` và `languages` nằm trong `.wp-data`, và `npm start` chạy `wp lua permalinks`. Cài plugin bằng trang quản trị sẽ mất, phải khai trong `.wp-env.json`.
- Không gắn (map) thẳng `wp-content/languages`: WordPress xóa thư mục này trước khi cài gói ngôn ngữ, mà thư mục đang gắn thì không xóa được. Gắn `.wp-data` vào `wp-content/lua-data` rồi trỏ `WP_LANG_DIR` vào trong đó.
- Script chạy ở trang ngoài (`assets/cart.js`) là ES module dùng Interactivity API, không cần build. Chỉ `src/` mới cần.
- Đổi dạng dữ liệu sản phẩm thì tăng `VERSION` trong `lua-atelier.php`: phiên bản nằm trong khóa cache, không tăng thì trang đọc bản cũ thiếu trường.
- SVG có `vector-effect: non-scaling-stroke` thì `pathLength` và nét đứt tính theo pixel màn hình, hiệu ứng vẽ nét sẽ đứt đoạn. Dùng `viewBox` đúng tỉ lệ ảnh.
- Trong Liquid, `value.available` của lựa chọn đầu tiên (Size) chỉ sai khi size đó hết ở mọi màu.
- WordPress nhúng thẳng CSS vào trang khi tổng dưới 40KB. Theme nới lên 80KB bằng `styles_inline_size_limit`.
- Lệnh thường dùng: `npm start`, `npm run seed`, `npm test`, `npm run test:credits`, `npm run i18n`, `npm run test:js`, `npm run lint`, `npm run shop:check`, `npm run sync`, `npm run shop:sync`, `npm run wp -- <lệnh>`.
- `shopify store auth` và `shopify store execute` chạy Admin GraphQL bằng phiên đăng nhập, không cần token. Dùng qua `npm run shopify:login` và `npm run shopify:setup`.
- Admin API 2026-10: bộ sưu tập dùng `sources`, không dùng `ruleSet`. Lược đồ để kiểm tra truy vấn: `https://shopify.dev/admin-graphql-direct-proxy/2026-10`, không cần đăng nhập.
- Sửa sản phẩm trong `shopify/data/catalog.json` rồi chạy `npm run shopify:csv`: lệnh sinh cả `products.csv` lẫn dữ liệu giả của WordPress. Không sửa tay hai file đó. Sản phẩm mới cần thêm ảnh webp 600×750 trong `wordpress/plugin/data/images`.
- Khi kiểm tra giao diện, thử cả 1024 và 1280px, không chỉ 390 và 1440px. Menu ngang năm mục cần từ 1260px ở cả hai trang.
- `{% doc %}` không dùng được trong section, chỉ trong block và snippet. Sửa theme xong chạy `npm run shopify:check`.
- Gọi Storefront API không kèm token vào dev store thì bị từ chối: "Online Store channel is locked". Phải dùng private token của kênh Headless.
- `shopify app build --path <thư mục>` kiểm tra cấu hình app và extension mà không cần đăng nhập. `[auth]` là mục bắt buộc trong `shopify.app.toml`. CLI đọc mọi file tên `shopify.app*.toml`, nên file mẫu đặt tên `app.template.toml`.
- Đẩy theme bằng `npm run shopify:update`: đẩy cả `templates/product.json` sẽ xóa khối app đã thêm trên cửa hàng.
- Không mở thẳng wp-env ra internet (tài khoản mặc định là admin/password). Dùng `npm run sync`, có cổng gác.
- Metafield trỏ tới metaobject phải khai `metaobject_definition_id`. Tài liệu có ghi `metaobject_definition_type`, nhưng dev store thật từ chối với lỗi "Validations require that you select a metaobject" (28/12/2026).
- WooCommerce 11.4.2 cần hơn 128MB, nếu không WP-CLI hết bộ nhớ. Mức 256MB đặt trong `wordpress/mu-plugins`, không đặt trong `.wp-env.json`: wp-env tạo lại `wp-config.php` rồi mới ghi hằng số, quá muộn khi WooCommerce đã bật. Nó nạp CSS và jQuery ở mọi trang, tự chèn giỏ hàng vào đầu trang, và bật chế độ "sắp mở". Theme xử lý hai việc đầu trong `inc/woocommerce.php`, lệnh `wp lua-credits setup` xử lý việc cuối.
- Trang thanh toán dùng shortcode: 99 điểm Lighthouse mobile, kiểu khối chỉ được 73. Sửa phần thanh toán thì thử cả hai kiểu.
- Trong `woocommerce_order_refunded` phải tự bắt mọi lỗi: lỗi thoát ra thì WooCommerce xóa bản ghi hoàn tiền dù tiền đã trả.
- Cổng WooCommerce không gọi `wc_add_notice()` khi `WC()->is_store_api_request()`: câu báo kẹt trong phiên và chặn lần thử sau.
- Test cần khóa hoặc giao dịch thì chạy trên MySQL thật với tiền tố `luatest_`, xem `wordpress/credits/tests/bootstrap.php`.
- Thử đăng ký nhiều lần sẽ bị chặn sau năm tài khoản mỗi giờ: `npm run wp -- transient delete --all`.
- File trả phí nằm trong `.wp-private`, gắn ra ngoài thư mục web bằng đường dẫn `../lua-private` trong `.wp-env.json`. Không để trong `.wp-data`: thư mục đó mở được bằng link.
- Imagick trong máy WP-CLI của wp-env không đọc được PNG, máy web thì được. Dùng `wp_get_image_editor()` thay vì gọi thẳng Imagick.
- Đổi cấu hình wp-env xong thì thử cả `npm start` trên bản đã có dữ liệu, không chỉ bản cài mới.
- Bản vẽ mẫu vẽ bằng `node wordpress/credits/samples/draw.mjs <thư mục ra>`, rồi chụp SVG bằng Chromium thành PNG.

# Đưa dự án vào CV

Mọi con số dưới đây đều kiểm chứng được trong repo. Chỉ giữ những dòng bạn giải thích được khi bị hỏi sâu.

## Bản ngắn, một dòng

**Tiếng Việt**

> Lụa Atelier: tạp chí WordPress bán hàng qua Shopify, tự viết theme, plugin và phần đồng bộ hai chiều. github.com/luongcongduy97/lua-atelier

**English**

> Lụa Atelier: a WordPress magazine that sells through Shopify, with a custom theme, plugin and two-way sync. github.com/luongcongduy97/lua-atelier

## Bản đầy đủ

**Tiếng Việt**

**Lụa Atelier**, dự án cá nhân, 12/2026
*WordPress 7.2, PHP 8.3, Shopify (Liquid, Storefront API, Admin API), JavaScript, Docker*

- Viết block theme và plugin WordPress cho một tạp chí có bán hàng: 2 custom post type, 14 khối riêng, trong đó có khối chèn sản phẩm Shopify với ô tìm kiếm trong trình soạn thảo.
- Nối Shopify Storefront API bằng GraphQL từ phía server, có cache và bản dự phòng, nên bài viết vẫn hiện khi Shopify không phản hồi.
- Làm giỏ hàng qua REST API: mã giỏ trong cookie HttpOnly, kiểm tra nonce và Origin, chuyển sang trang thanh toán của Shopify.
- Đồng bộ hai chiều: webhook xác thực bằng HMAC, và bài viết liên quan hiện trên trang sản phẩm qua theme app extension.
- Dựng theme Shopify bằng Liquid cho 24 sản phẩm, 75 biến thể, dùng metafield và metaobject, có gợi ý size theo số đo.
- 63 test PHP, 14 test JavaScript, Lighthouse mobile 100 trên bốn trang chính (đo trên máy cá nhân), dùng được bằng bàn phím.

**English**

**Lụa Atelier**, personal project, Dec 2026
*WordPress 7.2, PHP 8.3, Shopify (Liquid, Storefront API, Admin API), JavaScript, Docker*

- Built a WordPress block theme and plugin for a shoppable magazine: 2 custom post types and 14 custom blocks, including a Shopify product block with a searchable picker in the editor.
- Integrated the Shopify Storefront API (GraphQL) server-side with caching and stale fallback, so articles still render when Shopify is unavailable.
- Implemented a REST-based cart with an HttpOnly cart cookie, nonce and Origin checks, and handoff to Shopify checkout.
- Added two-way sync: HMAC-verified webhooks refresh prices, and related articles appear on product pages through a theme app extension.
- Developed a Liquid theme for 24 products and 75 variants using metafields and metaobjects, with a measurement-based size finder.
- Covered by 63 PHPUnit and 14 Node tests; Lighthouse mobile score of 100 on four key pages (measured locally); keyboard accessible.

## Kỹ năng ghi được vào CV

| Nhóm | Từ khóa |
|---|---|
| WordPress | Block theme, theme.json, Gutenberg block, Interactivity API, REST API, WP-CLI, PHPUnit |
| Shopify | Liquid, metafield và metaobject, Storefront API, Admin API, webhook, theme app extension, Shopify CLI |
| Chung | PHP, JavaScript, GraphQL, Docker, Git, kiểm thử, khả năng truy cập (accessibility) |

## Đừng ghi

- **"Website thương mại điện tử đang hoạt động"**: đây là dự án mẫu trên dev store, chưa có khách thật.
- **"Tăng doanh thu", "tăng tốc độ X%"**: không có số liệu thật để so.
- **"Lighthouse 100" mà không nói rõ đo ở đâu**: máy chủ thật sẽ cho kết quả khác.
- **"Thành thạo" WordPress hay Shopify** nếu đây là dự án đầu tiên. "Đã làm dự án với" nghe thật hơn, và ít bị hỏi khó hơn.

## Về việc dùng AI

Dự án được làm cùng trợ lý AI, README có ghi. Khi được hỏi, cứ nói thẳng. Một câu trả lời gợi ý, bạn sửa lại cho đúng với mình:

> "Tôi dùng Claude để viết phần lớn mã. Tôi là người chốt hướng làm, duyệt từng giai đoạn, tự dựng cửa hàng Shopify, thử trên cửa hàng thật và báo lại lỗi. Tôi học bằng cách đọc lại mã và ghi chép vì sao làm vậy."

Người phỏng vấn sẽ kiểm tra bạn có hiểu không. Vì vậy phần dưới quan trọng hơn mọi dòng trong CV.

## Tự kiểm tra trước khi nộp

Trả lời thành lời, không nhìn tài liệu. Câu nào vấp thì mở lại [LEARNING.md](LEARNING.md) ở giai đoạn ghi bên cạnh.

- [ ] Vì sao custom post type nằm trong plugin mà không nằm trong theme? (giai đoạn 1)
- [ ] Metafield và metaobject khác nhau thế nào? (2)
- [ ] Shopify sập thì trang của bạn ra sao? (3)
- [ ] Vì sao nonce chưa đủ để bảo vệ giỏ hàng? (3)
- [ ] Mua trọn bộ mà một món hết hàng thì sao? (4)
- [ ] HMAC là gì, vì sao phải tính trên nội dung gốc? (5)
- [ ] Mở `webhook.php` và giải thích từng dòng của `is_valid_signature()`. (5)
- [ ] Tự sửa một thứ nhỏ, ví dụ đổi số bài liên quan từ ba thành bốn, rồi chạy lại test. (5)

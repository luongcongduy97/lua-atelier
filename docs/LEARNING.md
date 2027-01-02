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

## Giai đoạn 1: WordPress

### Đã làm gì

- Dựng WordPress 7.2 trên máy bằng `wp-env`: một file `.wp-env.json`, ba lệnh là chạy.
- Viết **plugin** `lua-atelier`: hai custom post type, hai taxonomy, các trường riêng, khung nhập liệu, từ điển lọc được, tám khối viết bằng PHP, lệnh `wp lua seed`.
- Viết **theme** `lua-atelier`: `theme.json`, 12 template, các pattern, một file CSS.
- Nội dung mẫu: 17 bài viết, 4 bộ ảnh, 25 thành phần, 2 trang, 21 ảnh có alt và nguồn.

### Nên đọc mã theo thứ tự này

1. `.wp-env.json`: môi trường gồm những gì.
2. `wordpress/plugin/includes/post-types.php` rồi `meta.php`: dữ liệu có hình dạng gì.
3. `wordpress/plugin/includes/dictionary.php`: bộ lọc hoạt động ra sao. File này có nhiều kiến thức WordPress nhất.
4. `wordpress/theme/theme.json`: màu và chữ.
5. `wordpress/theme/templates/front-page.html` rồi các file nó gọi trong `patterns/`.

### Vì sao

**Block theme hoạt động thế nào?** Template là file HTML chứa các khối, ví dụ `<!-- wp:post-title /-->`. WordPress đọc file, chạy từng khối rồi in ra HTML. File HTML không chạy được PHP, nên chỗ nào cần link động hoặc câu chữ dịch được thì gọi một **pattern** (file PHP) vào.

**`theme.json` thay cho phần lớn CSS.** Khai màu một lần, WordPress sinh biến CSS, bảng màu trong trình soạn thảo và style cho khối. Người viết bài chỉ chọn được màu của thương hiệu. File `theme.css` chỉ giữ thứ `theme.json` không làm được: lưới, vị trí, trạng thái focus.

**Bộ lọc từ điển là link, không phải JavaScript.** `/thanh-phan/?chu=r&loai-da=kho` gửi cho người khác được, nút Quay lại chạy đúng, máy tìm kiếm đọc được. Link có thêm `#bo-loc` để sau khi tải trang, phím Tab đi tiếp từ thanh lọc chứ không phải từ đầu trang.

**Không để MySQL xếp chữ tiếng Việt.** Tùy bảng mã, MySQL có thể coi "Đ" là "D". Plugin đổi mỗi chữ cái thành hai chữ số và lưu sẵn: "Đ" thành `07`, "D" thành `06`. So sánh số thì ở đâu cũng ra kết quả giống nhau. Phần này tách riêng, không phụ thuộc WordPress, nên có test.

**Khối chỉ viết bằng PHP.** Từ WordPress 7.0, khai báo `autoRegister` là khối hiện trong trình soạn thảo mà không cần JavaScript hay bước build. Khối ở giai đoạn này chỉ đọc dữ liệu rồi in ra, nên vậy là đủ. Khối Sản phẩm ở giai đoạn 3 cần ô chọn sản phẩm nên mới phải dùng JavaScript.

**Lệnh nạp nội dung không tạo trùng nhờ một dấu riêng.** Mỗi mục có trường ẩn `_lua_seed_key`. Lần sau tìm theo dấu đó. Nếu tìm theo slug thì chỉ cần bạn đổi slug một lần là lệnh sẽ tạo thêm bản nữa.

**Vì sao trang nhanh.** Ảnh WebP nhiều cỡ, `sizes` khai đúng bố cục để điện thoại không tải ảnh to. Ảnh bìa có `fetchpriority="high"`, ảnh dưới trang tải khi cuộn tới. Phông chữ nằm trong dự án và được tải sớm. CSS nhỏ được nhúng thẳng vào trang.

### Lỗi đã gặp, đáng nhớ hơn phần làm đúng

| Hiện tượng | Nguyên nhân | Bài học |
|---|---|---|
| Tiêu đề mục nhỏ xíu | Slug cỡ chữ `h2` bị WordPress đổi thành biến `--h-2` | Mở DevTools xem biến có thật không, đừng đoán |
| Chữ "Menu" trên điện thoại chỉ còn 14px | Cỡ chữ ghi trong `styles` cũng bị co giãn | Kiểm tra bằng số đo, không chỉ bằng mắt |
| Trang tiếng Việt tải thêm 174KB phông | Hai file phông cùng chứa chữ "Đ", trình duyệt chọn file khai báo sau | Thứ tự `@font-face` có ý nghĩa |
| Loại da không hiện | Khối Post Terms bỏ qua taxonomy không có trang riêng | Đọc mã nguồn WordPress khi tài liệu không nói |
| Lưu trường riêng "không ăn" khi test tự động | Bài test điền vào khung đang gập, không giống người dùng thật | Test hỏng thì nghi cả bài test |

### Câu hỏi phỏng vấn

<details>
<summary>1. Block theme khác classic theme ở đâu?</summary>

Classic theme dùng file PHP (`single.php`, `header.php`) và người dùng sửa giao diện qua Customizer. Block theme dùng file HTML chứa khối, `theme.json` cho thiết kế, và người dùng sửa cả đầu trang, chân trang bằng Site Editor. Thứ tự chọn template thì giống nhau: `single-lua_look.html` được ưu tiên trước `single.html`, cuối cùng là `index.html`.
</details>

<details>
<summary>2. Nonce là gì? Có nonce rồi sao còn kiểm tra quyền?</summary>

Nonce là mã ngắn hạn gắn với người dùng và một hành động, chứng minh yêu cầu đến từ form của mình. Nó chống CSRF: trang lạ lừa trình duyệt của quản trị viên gửi yêu cầu. Nhưng nonce không nói người đó được phép làm gì. Một tài khoản subscriber vẫn có thể có nonce hợp lệ, nên phải gọi `current_user_can( 'edit_post', $post_id )`.
</details>

<details>
<summary>3. Sanitize và escape khác nhau thế nào?</summary>

Sanitize là làm sạch lúc nhận, trước khi lưu: `sanitize_text_field`, `esc_url_raw`. Escape là biến ký tự đặc biệt thành vô hại lúc in ra, tùy chỗ in: `esc_html` cho nội dung, `esc_attr` cho thuộc tính, `esc_url` cho link. Cần cả hai, vì dữ liệu trong database có thể đến từ plugin khác hoặc từ bản mã cũ.
</details>

<details>
<summary>4. pre_get_posts dùng để làm gì? Vì sao không gọi query_posts() hay tạo WP_Query mới?</summary>

`pre_get_posts` sửa truy vấn chính trước khi nó chạy, nên số trang và số kết quả vẫn đúng, và chỉ có một truy vấn. `query_posts()` chạy truy vấn thứ hai rồi ghi đè, làm hỏng phân trang. Khi dùng hook này phải kiểm tra `! is_admin()`, `is_main_query()` và đúng loại trang, nếu không sẽ sửa nhầm mọi truy vấn khác.
</details>

<details>
<summary>5. Vì sao phải flush rewrite rules, và vì sao không gọi ở hook init?</summary>

WordPress lưu bảng đường dẫn trong database. Đăng ký custom post type mới mà không dựng lại bảng thì đường dẫn của nó báo 404. Dựng lại bảng tốn thời gian và ghi database, nên chỉ làm khi bật plugin, không làm ở `init` vì hook đó chạy mỗi lượt tải trang.
</details>

<details>
<summary>6. register_post_meta có ích gì, khi update_post_meta chạy được mà không cần đăng ký?</summary>

Đăng ký thì có kiểu dữ liệu, giá trị mặc định, hàm làm sạch và hàm kiểm tra quyền ở một chỗ. Hàm làm sạch chạy với mọi đường ghi: form, REST API, WP-CLI. Đăng ký kèm schema thì REST API tự từ chối dữ liệu sai, ví dụ tọa độ x bằng 999 bị trả 400.
</details>

<details>
<summary>7. Bạn kiểm tra khả năng dùng bằng bàn phím như thế nào?</summary>

Bỏ chuột ra, bấm Tab từ đầu đến cuối trang. Mỗi điểm dừng phải thấy viền focus, đúng thứ tự đọc, không bị kẹt. Menu điện thoại phải giữ Tab ở bên trong, Esc phải đóng menu và trả focus về nút đã mở nó. Công cụ tự động như axe hay Lighthouse chỉ bắt được một phần, không thay được việc tự thử.
</details>

<details>
<summary>8. Lighthouse 100 có nghĩa là trang nhanh với mọi người dùng không?</summary>

Không. Đó là số đo trong điều kiện giả lập, ở đây còn chạy trên localhost nên máy chủ trả lời gần như ngay. Trang thật phụ thuộc hosting, khoảng cách và máy của khách. Muốn biết thật thì xem dữ liệu người dùng thật (Core Web Vitals). Lighthouse hữu ích để so sánh trước và sau khi sửa.
</details>

### Tự luyện

1. Thêm một thành phần mới trong trang quản trị, tên bắt đầu bằng chữ "M". Xem chữ M trên thanh lọc đổi màu thế nào, rồi tìm dòng mã làm việc đó.
2. Trong `theme.json`, đổi màu `canh-sen` sang màu khác. Có bao nhiêu chỗ đổi theo? Đổi lại sau khi thử.
3. Tắt plugin rồi mở `/thanh-phan/`. Giải thích vì sao trang mất mà dữ liệu vẫn còn. Bật lại để kiểm chứng.
4. Trong `save_fields()`, tự kể xem điều gì xảy ra nếu bỏ từng lớp kiểm tra một.

## Giai đoạn 2: Shopify

Trạng thái: đã chạy trên dev store thật ngày 30/12/2026. Script tạo đủ dữ liệu, CSV nhập đủ 24 sản phẩm, theme đã đăng, giỏ hàng và thanh toán thử chạy đúng.

### Đã làm gì

- Theme Liquid dựng từ Skeleton v2: trang chủ, bộ sưu tập, sản phẩm, giỏ hàng, tìm kiếm, 404, trang mật khẩu.
- `catalog.json` chứa 24 sản phẩm, 75 biến thể, 6 bảng size. Một script sinh `products.csv` từ đó.
- Script `setup-store.mjs` tạo metaobject, metafield, bộ sưu tập, menu và chính sách mẫu.
- 34 ảnh giữ chỗ vẽ bằng thuật toán, mỗi chất liệu một kiểu.

### Nên đọc mã theo thứ tự này

1. `shopify/theme/templates/index.liquid`: một trang được ghép từ các khối ra sao.
2. `shopify/theme/sections/main-product.liquid`: đọc metafield, chọn biến thể, chỗ gắn app.
3. `shopify/theme/assets/product.js`: chuyện gì xảy ra khi khách đổi size.
4. `shopify/data/catalog.json` rồi `shopify/scripts/build-csv.mjs`.
5. `shopify/scripts/setup-store.mjs`: đọc từ cuối file lên, sáu bước nằm ở đó.

### Vì sao

**Metafield và metaobject khác nhau ở đâu?** Metafield là một ô thêm vào sản phẩm, ví dụ "Chất liệu". Metaobject là một loại bản ghi riêng, ví dụ thành phần "Glycerin" có tên, tên INCI, mô tả. Glycerin nằm trong bảy sản phẩm. Lưu thành metaobject thì sửa mô tả một chỗ, bảy trang cùng đổi. Metafield của sản phẩm chỉ giữ link tới nó.

**Vì sao trình duyệt không tự tính giá khi đổi size?** Có thể in sẵn mọi biến thể vào trang rồi để JavaScript tra. Nhưng khi đó logic giá và tồn kho nằm ở hai nơi. Ở đây JavaScript chỉ gửi lựa chọn, Shopify trả về HTML của section, JavaScript thay vào. Đây cũng là cách tài liệu Shopify khuyên cho sản phẩm có nhiều biến thể. Cái giá là mỗi lần đổi phải chờ mạng, nên nút mua bị khóa trong lúc chờ để không thêm nhầm size cũ vào giỏ.

**Vì sao script không cần token?** `shopify store auth` mở trình duyệt cho bạn đồng ý, rồi CLI tự giữ phiên. Script chỉ gọi CLI. Không có token trong `.env` thì không có token để lộ.

**Vì sao script hỏi trước khi tạo?** Chạy giữa chừng mà mất mạng là chuyện thường. Script kiểm tra thứ gì đã có rồi mới tạo phần còn thiếu, nên cứ chạy lại là xong. Tính chất này gọi là *idempotent*.

**Vì sao CSV được sinh ra chứ không viết tay?** Giai đoạn 3 cần dữ liệu giả cho WordPress. Nếu CSV và dữ liệu giả là hai file viết tay, sớm muộn cũng lệch giá. Sinh từ một nguồn thì không lệch được.

### Kiểm tra theme khi chưa có cửa hàng

Liquid của Shopify chỉ chạy trên máy chủ của họ. Trước khi có dev store, tôi kiểm tra bốn lớp, mỗi lớp bắt một loại lỗi khác nhau:

| Cách | Bắt được | Không bắt được |
|---|---|---|
| `shopify theme check` | Sai cú pháp, thiếu file, thiếu bản dịch | Trang nhìn sai, bấm sai |
| Đối chiếu 55 yêu cầu GraphQL với lược đồ API thật | Sai tên trường, trường lỗi thời | Thiếu quyền, giới hạn của gói |
| Chạy script với cửa hàng giả có trạng thái | Sai thứ tự, tạo trùng | Khác biệt so với cửa hàng thật |
| Máy chủ mô phỏng bằng thư viện Liquid của Shopify | Bố cục, bàn phím, đổi biến thể, giỏ hàng | Thanh toán, trình sửa theme, tốc độ thật |

Không lớp nào thay được việc chạy trên cửa hàng thật. Lần chạy thật đầu tiên lộ ngay ba lỗi mà cả bốn lớp trên đều bỏ sót, nằm ở ba dòng đầu của bảng dưới.

### Lỗi đã gặp

| Hiện tượng | Nguyên nhân | Bài học |
|---|---|---|
| Menu gãy thành hai dòng ở màn hình 900 đến 1300px | Chỉ thử ở 820 và 1440px, bỏ qua khoảng giữa | Kéo cửa sổ từ hẹp tới rộng để tìm chỗ vỡ. Đặt mốc chuyển bố cục theo nội dung, không theo tên thiết bị |
| Script dừng ở `custom.ingredients` khi chạy trên cửa hàng thật | Tài liệu cho phép chỉ định metaobject bằng tên kiểu, cửa hàng thật chỉ nhận ID | Đúng lược đồ chưa chắc chạy được. Script chạy lại được nên chỉ cần sửa rồi chạy tiếp |
| Script dừng vì không sửa được chính sách bảo mật | Shopify bật sẵn chính sách tự động ở cửa hàng mới | Phân biệt việc bắt buộc và việc phụ. Việc phụ hỏng thì báo rồi đi tiếp |
| `theme check` báo lỗi thẻ `doc` | `{% doc %}` chỉ dùng trong block và snippet, không dùng trong section | Đọc thông báo lỗi trước khi tìm trên mạng |
| Link Tìm kiếm chen vỡ đầu trang điện thoại | Hai luật CSS cùng nhắm một phần tử, luật cụ thể hơn thắng | Hiểu độ ưu tiên (specificity) trước khi thêm `!important` |
| Ô tìm kiếm tràn ngang ở màn hình 320px | Cột của grid không tự hẹp hơn nội dung | Dùng `minmax(0, 1fr)` thay cho cột mặc định |
| Hướng dẫn trên mạng dùng `ruleSet` cho bộ sưu tập | API đã đổi sang `sources` | API có phiên bản thì tài liệu cũng phải đúng phiên bản |

### Câu hỏi phỏng vấn

<details>
<summary>1. Liquid chạy ở đâu và khi nào?</summary>

Chạy trên máy chủ Shopify, trước khi HTML tới trình duyệt. Vì vậy Liquid không biết khách đang bấm gì. Muốn cập nhật sau khi bấm thì JavaScript phải xin máy chủ dựng lại HTML, ví dụ qua Section Rendering API.
</details>

<details>
<summary>2. Section, block và snippet khác nhau thế nào?</summary>

Section là một dải của trang, có phần cài đặt trong trình sửa theme và gắn được app block. Block là một khối nhỏ hơn, dùng lại được, cũng có cài đặt. Snippet là đoạn mã dùng chung, không có cài đặt, nhận dữ liệu qua tham số của `render`. Skeleton v2 bỏ section, ghép trang thẳng từ block trong template `.liquid`. Dự án này giữ một section cho trang sản phẩm vì app block cần nó.
</details>

<details>
<summary>3. Online Store 2.0 mang lại điều gì?</summary>

Template dạng JSON liệt kê các section, nên chủ cửa hàng tự thêm, xếp lại section ở mọi trang. App gắn vào bằng app block thay vì chèn mã vào file theme, gỡ app thì mã cũng mất theo.
</details>

<details>
<summary>4. Khách bấm liên tiếp ba size, làm sao để không hiện nhầm kết quả?</summary>

Mỗi lần bấm hủy yêu cầu trước bằng `AbortController`. Không hủy thì câu trả lời đến sau cùng sẽ thắng, dù nó thuộc lần bấm đầu tiên. Lỗi loại này gọi là race condition, và rất khó thấy khi mạng nhanh.
</details>

<details>
<summary>5. Vì sao metafield phải bật quyền đọc cho Storefront?</summary>

Mặc định metafield chỉ đọc được trong trang quản trị, vì nó có thể chứa ghi chú nội bộ như giá nhập. Bật `PUBLIC_READ` là quyết định có chủ ý cho từng trường. Quên bật thì WordPress ở giai đoạn 3 nhận về `null` mà không báo lỗi.
</details>

<details>
<summary>6. Trang mua hàng của bạn có chạy khi JavaScript hỏng không?</summary>

Có. Không có JavaScript thì `noscript` hiện danh sách biến thể, form vẫn gửi thẳng tới Shopify, giỏ hàng là form thường. JavaScript chỉ làm trải nghiệm mượt hơn. Cách làm này gọi là progressive enhancement, đáng làm nhất ở đúng chỗ kiếm ra tiền.
</details>

<details>
<summary>7. Lưu tiền tệ VND trong Shopify có gì cần chú ý?</summary>

Liquid trả giá theo đơn vị nhỏ nhất nhân 100, kể cả VND vốn không có số lẻ. Vì vậy luôn in giá qua filter `money`, đừng tự chia. Và phải đặt tiền tệ trước khi nhập sản phẩm, vì CSV chỉ ghi con số, không ghi đơn vị.
</details>

### Tự luyện

1. Trong `catalog.json`, đổi giá Khăn lụa vuông, chạy `npm run shopify:csv`, rồi xem `git diff`. Bao nhiêu dòng đổi, vì sao?
2. Gõ sai một handle trong `ingredients` của một sản phẩm rồi chạy lại lệnh trên. Thông báo lỗi đến từ hàm nào?
3. Chạy `npm run shopify:setup -- --dry-run` và tìm yêu cầu tạo bộ sưu tập Làm đẹp. Vì sao nó phải chạy sau tám bộ kia?

## Giai đoạn 3: Kết nối

Trạng thái: đã chạy với dev store thật ngày 30/12/2026. Kết nối được, thấy đủ 24 sản phẩm, trang thanh toán đúng món và đúng tổng tiền. Trước đó đã thử bằng dữ liệu giả và một cửa hàng mô phỏng dựng theo lược đồ Storefront API 2026-10.

### Đã làm gì

- Khối **Sản phẩm Shopify**: gõ tên để tìm, chọn tối đa sáu món. 16 trong 17 bài mẫu có sản phẩm.
- Trang thành phần hiện các sản phẩm có chứa thành phần đó.
- Giỏ hàng: ngăn kéo ở mọi trang, trang `/gio-hang/`, chuyển sang thanh toán của Shopify.
- Hai nguồn dữ liệu thay nhau được, cache, và cách cư xử khi Shopify không trả lời.
- 24 test tự động mới, và lệnh `npm run shop:check`.

Bài "Đọc bảng thành phần trong năm phút" cố ý không có sản phẩm. Bài dạy người ta đọc nhãn mà chèn hàng để bán thì mất tin cậy.

### Nên đọc mã theo thứ tự này

Tất cả nằm trong `wordpress/plugin`:

1. `includes/shopify/interfaces.php`: hợp đồng giữa trang và nguồn dữ liệu.
2. `includes/shopify/class-mock-source.php`: cách làm đơn giản nhất thỏa hợp đồng đó.
3. `includes/shopify/products.php`: hàm `remember()`, trái tim của phần cache.
4. `includes/shopify/cart.php`: cookie, REST, kiểm tra quyền.
5. `assets/cart.js`: giao diện giỏ hàng.
6. `includes/shopify/class-storefront-source.php`: GraphQL, đọc sau cùng vì dài nhất.

### Vì sao

**Vì sao không gọi Shopify thẳng từ trình duyệt?** Shopify cho phép, bằng public token. Nhưng khi đó HTML không có sẵn sản phẩm (máy tìm kiếm không thấy, trang giật khi tải), và mã giỏ phải nằm trong JavaScript. Gọi từ server thì giấu được token và cache được cho mọi người đọc. Cái giá là WordPress phải làm người đưa tin.

**Vì sao chỉ lưu handle trong bài, không lưu giá?** Giá thay đổi, bài viết thì không. Lưu giá vào bài là có 16 chỗ phải sửa mỗi lần đổi giá. Tên thì có lưu, làm bản dự phòng lúc Shopify không trả lời.

**Vì sao bản cũ giữ tới 24 giờ mà chỉ coi là mới trong 10 phút?** Hai câu hỏi khác nhau. "Khi nào nên hỏi lại?" là chuyện giá đúng. "Khi nào thà không hiện còn hơn hiện sai?" là chuyện Shopify sập. Giá trên bài có thể chậm 10 phút, nhưng giá trong giỏ và lúc thanh toán luôn lấy trực tiếp, nên khách không bao giờ trả nhầm tiền.

**Vì sao cần hai cookie?** Mã giỏ là bí mật nên phải `HttpOnly`, tức là JavaScript không đọc được. Nhưng đầu trang cần hiện "Giỏ (2)". Cookie thứ hai chỉ chứa con số, lộ ra cũng không sao.

**Vì sao nonce chưa đủ?** Nonce của WordPress gắn với người dùng. Mọi khách chưa đăng nhập đều là "người dùng số 0", nên cùng một nonce. Kẻ xấu mở trang của ta là có nonce hợp lệ. Vì vậy plugin kiểm tra thêm header `Origin`: trình duyệt tự ghi, trang khác không giả được.

### Lỗi đã gặp

| Hiện tượng | Nguyên nhân | Bài học |
|---|---|---|
| **Mất toàn bộ ảnh tải lên** sau khi đổi cấu hình | `wp-env` xóa cả thư mục WordPress rồi tải lại | Dữ liệu người dùng phải nằm ngoài phần có thể dựng lại. Trong Docker, đó là lý do có volume |
| Mọi link bài viết đổi thành `/2026/12/22/…` | Cũng `wp-env`, đặt lại kiểu đường dẫn | Sửa xong một hậu quả thì tìm tiếp hậu quả khác của cùng nguyên nhân |
| Chữ hiện chậm hơn trước | CSS vượt 40KB nên WordPress tách thành file riêng | Tối ưu có ngưỡng. Thêm tính năng xong phải đo lại |
| Khối ba sản phẩm không nới rộng được | Khung bài viết bị giới hạn 660px, con không rộng hơn cha | Xem từ phần tử cha xuống, đừng chỉ sửa phần tử thấy lỗi |
| Gõ 90 vào ô số lượng, ô vẫn ghi 90 dù giỏ chỉ có 8 | Số cũ và số mới đều là 8 nên giao diện không vẽ lại | Thư viện chỉ vẽ lại khi dữ liệu đổi, không biết khách đã gõ gì |
| Mang giỏ sang cửa hàng thì giỏ cũ bên đó biến mất | Cart permalink tạo giỏ mới, không gộp | Không đổi được cách nền tảng chạy thì báo trước cho khách, đừng để họ tự phát hiện |
| ESLint báo hook gọi trong nhánh điều kiện | `useBlockProps()` nằm sau một lệnh `return` | React nhớ hook theo thứ tự gọi, nên hook luôn đặt ở đầu hàm |

### Câu hỏi phỏng vấn

<details>
<summary>1. Shopify sập thì trang của bạn ra sao?</summary>

Bài viết vẫn hiện. Còn bản cache trong 24 giờ thì hiện giá đó. Không còn thì hiện tên món và link. Lượt xem đầu tiên chờ tối đa 3 giây, sau đó trang nghỉ hỏi 30 giây nên các lượt sau không phải chờ. Giỏ hàng thì báo khách thử lại, vì không có gì thay được. Tôi đã thử năm kiểu hỏng: trả mã 503, bị giới hạn tốc độ, trả về HTML, chậm quá hạn và sai token.
</details>

<details>
<summary>2. Interface trong PHP giúp gì ở đây?</summary>

Khối và giỏ hàng chỉ gọi `source()->products()`, không biết dữ liệu đến từ file JSON hay từ Shopify. Nhờ vậy ai cũng chạy được dự án mà không cần tài khoản, test không cần mạng, và không có câu `if` hỏi chế độ rải khắp nơi. Nếu sau này đổi sang nền tảng bán hàng khác, chỉ viết thêm một lớp.
</details>

<details>
<summary>3. GraphQL trả mã 200, vậy là thành công?</summary>

Chưa chắc. Có ba tầng lỗi. Mã HTTP cho biết yêu cầu có tới nơi không. Mục `errors` cho biết truy vấn có chạy được không, và vẫn đi kèm mã 200. Mục `userErrors` cho biết thao tác có được chấp nhận không, ví dụ món không tồn tại. Giỏ hàng còn tầng thứ tư là `warnings`: thao tác thành công nhưng Shopify tự giảm số lượng vì thiếu hàng.
</details>

<details>
<summary>4. CSRF là gì và bạn chặn thế nào?</summary>

Một trang khác lừa trình duyệt của khách gửi yêu cầu tới trang của ta, kèm sẵn cookie. Có ba lớp chặn: cookie `SameSite=Lax` không đi theo yêu cầu POST từ trang khác, header `Origin` phải trùng địa chỉ của ta, và nonce phải hợp lệ. Mỗi lớp chặn được một phần, nên dùng cả ba.
</details>

<details>
<summary>5. Trang được cache một ngày, nonce trong đó đã hết hạn. Khách bấm mua thì sao?</summary>

Yêu cầu đầu bị từ chối với mã `rest_cookie_invalid_nonce`. JavaScript xin nonce mới qua `GET /cart` rồi thử lại đúng một lần, khách không nhận ra. Chỉ thử lại một lần, vì lặp mãi thì một lỗi thật sẽ thành vòng lặp vô tận.
</details>

<details>
<summary>6. Vì sao dùng thẻ dialog cho ngăn kéo?</summary>

`showModal()` lo sẵn bốn việc hay làm sai: giữ phím Tab ở bên trong, đóng bằng Esc, trả con trỏ về nút đã mở, và báo cho trình đọc màn hình rằng phần phía sau tạm không dùng được. Tôi chỉ tự lo thêm một chỗ: bấm "Bỏ" thì nút đó biến mất, nên phải đưa con trỏ về tiêu đề giỏ.
</details>

<details>
<summary>7. Khi nào khối cần bước build, khi nào không?</summary>

Khối chỉ đọc dữ liệu rồi in HTML thì viết bằng PHP là đủ. Khối Sản phẩm có ô tìm kiếm trong trình soạn thảo, viết bằng JSX, mà trình duyệt không hiểu JSX nên phải build. Script giỏ hàng dùng JavaScript thường nên cũng không cần build. Ít bước build thì ít thứ hỏng.
</details>

### Tự luyện

1. Trong `.env` đặt `LUA_SHOPIFY_MODE=live` nhưng bỏ trống token, chạy lại `npm start`, rồi mở một bài. Trang hiện gì? Xem lý do trong nhật ký bằng `npx wp-env run cli tail wp-content/debug.log`. Xong nhớ đặt lại.
2. Trong `CacheTest.php`, đổi `601` thành `599`. Test nào hỏng, và vì sao?
3. Mở DevTools, tab Application, xóa cookie `lua_cart` nhưng giữ `lua_cart_count`. Đầu trang ghi gì, và mở ngăn kéo ra thì sao?

## Giai đoạn 4: Điểm nhấn

Trạng thái: đã chạy trên dev store thật, chủ dự án tự thử và xác nhận ba phần: mua trọn bộ, trắc nghiệm da, gợi ý size. Trước đó đã thử bằng dữ liệu giả và máy chủ mô phỏng.

### Đã làm gì

- **Shop the look:** bấm điểm trên ảnh, một sợi chỉ kéo ra nối tới tên và giá.
- **Mua trọn bộ:** chọn size từng món rồi thêm cả bộ vào giỏ trong một lần gọi.
- **Trắc nghiệm da** ở `/trac-nghiem-da/`: năm câu, ra một trong bốn loại da và chu trình bốn bước.
- **Tìm size của tôi** trên trang sản phẩm Shopify.
- 21 test PHP và 9 test JavaScript mới.

### Nên đọc mã theo thứ tự này

1. `wordpress/plugin/includes/quiz.php`: đọc từ `score_quiz()`, rồi xem `tests/QuizTest.php` kiểm tra nó ra sao.
2. `wordpress/plugin/includes/look.php`: tính chỗ đặt nhãn.
3. `wordpress/plugin/includes/blocks/look-hotspots.php` và `assets/look.js`: 50 dòng JavaScript cho cả tính năng.
4. `wordpress/plugin/includes/shopify/bundle.php`: một thành phần, hai chỗ dùng.
5. `shopify/theme/assets/size-finder.js`: nửa trên là toán, nửa dưới là giao diện.

### Vì sao

**Vì sao trắc nghiệm không dùng JavaScript?** Nó chỉ là form có năm câu chọn một. HTML làm được trọn vẹn: bàn phím chạy sẵn, trình đọc màn hình hiểu sẵn, nút Quay lại hoạt động đúng. Server chấm điểm thì phần tính nằm ở PHP, test được. Thêm JavaScript ở đây chỉ thêm chỗ để hỏng.

**Vì sao chấm xong lại chuyển trang?** Để địa chỉ cuối cùng là `?ket-qua=kho`, không phải một chuỗi dài chứa mọi câu trả lời. Gửi link cho bạn bè thì họ thấy kết quả, không thấy bạn đã trả lời gì. Và cả triệu lượt làm chỉ dẫn tới bốn trang, dễ cache.

**Vì sao mua trọn bộ không chọn sẵn size?** Chọn sẵn size S thì số lần bấm ít hơn, nhưng số đơn đổi trả sẽ nhiều hơn. Trong bài viết mỗi lần chỉ mua một món, khách nhìn thấy ngay ô chọn. Mua ba món một lúc thì rất dễ bỏ sót.

**Vì sao tính vị trí nhãn ở server?** Trình duyệt không phải đo đạc gì nên trang không giật. Vị trí là phần trăm nên đúng ở mọi màn hình. Và hàm PHP thuần thì test được trên cả 14 điểm bấm trong nội dung mẫu.

**Vì sao lệch số đo thì lấy size lớn nhất?** Áo rộng một chút vẫn mặc được, chật thì không. Nhưng máy phải nói rõ lý do ("eo vừa size M, mông vừa size L"), để khách tự quyết nếu họ thích mặc ôm.

### Lỗi đã gặp

| Hiện tượng | Nguyên nhân | Bài học |
|---|---|---|
| Sợi chỉ bị đứt thành nhiều đoạn | `non-scaling-stroke` làm nét đứt tính theo pixel màn hình, không theo `pathLength` | Hai thuộc tính đúng riêng lẻ có thể sai khi đi cùng nhau |
| Mọi nút trên theme Shopify biến mất | Chèn luật `[hidden]` vào giữa danh sách `button, input, select` | Sửa CSS xong phải chạy lại cả những trang không định sửa. Bài thử cũ bắt được ngay |
| Bấm "Xem size" trên điện thoại mà không thấy gì | Kết quả nằm dưới mép hộp thoại, phải cuộn mới thấy | Test xanh hết vẫn chưa đủ, phải nhìn ảnh chụp ở cỡ máy thật |
| Không báo hết hàng dù size đó đã hết ở màu đang chọn | Shopify chỉ đánh dấu size khi nó hết ở mọi màu | Đọc kỹ tài liệu của một trường trước khi dựa vào nó |
| Bản cập nhật có thể đọc cache cũ thiếu trường mới | Cache sống lâu hơn mã sinh ra nó | Cho phiên bản vào khóa cache |

### Câu hỏi phỏng vấn

<details>
<summary>1. Điểm bấm trên ảnh dùng bằng bàn phím thế nào?</summary>

Mỗi điểm là một thẻ `button` thật, vùng bấm 44px, có tên món đồ trong `aria-label` và trạng thái trong `aria-expanded`. Tab tới, Enter để mở, Tab tiếp vào link trong nhãn, Esc để đóng và con trỏ quay về đúng điểm đó. Link trong nhãn đưa thẳng tới ô chọn size của món ấy trong danh sách.
</details>

<details>
<summary>2. Bạn test phần tính toán ra sao?</summary>

Tách phép tính khỏi giao diện thành hàm thuần: cùng đầu vào thì luôn cùng đầu ra. Trắc nghiệm có 324 tổ hợp trả lời, test chạy hết và kiểm tra tổ hợp nào cũng ra một trong bốn kết quả, và cả bốn đều có thể xảy ra. Gợi ý size thì test đúng mép (84 và 85), giữa hai size (84,5) và ngoài bảng.
</details>

<details>
<summary>3. Mua trọn bộ mà một món vừa hết hàng thì sao?</summary>

Các món còn lại vẫn vào giỏ và khách được báo tên món hết. Hủy cả đơn vì một món thì khách phải làm lại từ đầu. Cả bộ là một lần gọi API, nên không có chuyện mất mạng giữa chừng và chỉ vào được một nửa.
</details>

<details>
<summary>4. Vì sao form trắc nghiệm không cần nonce?</summary>

Nonce chống việc trang khác lừa trình duyệt **thay đổi** dữ liệu. Trắc nghiệm chỉ đọc: không lưu, không gửi email, không đổi gì. Vẫn phải lọc đầu vào, nên chỉ những câu trả lời có trong danh sách mới được nhận.
</details>

<details>
<summary>5. Số đo cơ thể là dữ liệu nhạy cảm. Bạn xử lý thế nào?</summary>

Không thu thập. Bảng size đã có sẵn trong trang nên trình duyệt tự tính được, số đo không gửi đi và cũng không lưu lại. Cách bảo vệ dữ liệu chắc nhất là không giữ nó. Hộp thoại cũng nói rõ điều này với khách.
</details>

<details>
<summary>6. Vì sao phần gợi ý size chỉ hỏi vài số đo?</summary>

Mã tự xem cột nào trong bảng là khoảng số, ví dụ "80–84", thì hỏi cột đó. Cột "Dài áo" chỉ có một con số, là số đo của áo chứ không phải của người. Nhờ vậy thêm bảng size mới trên Shopify là dùng được, không phải sửa mã.
</details>

### Tự luyện

1. Trong `quiz.php`, đổi `SENSITIVE_FROM` thành `3` rồi chạy `npm test`. Test nào hỏng? Theo bạn mức nào hợp lý hơn?
2. Thêm một điểm bấm cho bộ Gác trà trong trang quản trị, đặt ngay cạnh điểm có sẵn. Nhãn dời đi đâu?
3. Trong `size-finder.test.mjs`, viết thêm một test cho thắt lưng với vòng cạp 74,5 cm. Bạn đoán ra size nào trước khi chạy?

## Giai đoạn 5: Đồng bộ

Trạng thái: đã chạy trên dev store thật với app thật. Chủ dự án tự thử và xác nhận: đổi giá trên Shopify thì bài viết đổi theo, cửa sổ `npm run sync` báo đã nhận tin, trang sản phẩm có mục **Đọc trước khi mua**. Chữ ký sai bị trả 401 thì mới thử trên máy, bằng test tự động và cửa hàng mô phỏng.

### Đã làm gì

- Shopify báo cho tạp chí: `POST /wp-json/lua/v1/shopify`, kiểm tra chữ ký HMAC, bỏ qua tin trùng, làm mới đúng sản phẩm vừa đổi.
- Tạp chí báo cho Shopify: đăng, sửa, gỡ bài thì mục **Đọc trước khi mua** trên trang sản phẩm đổi theo.
- App Shopify không có máy chủ: một file cấu hình và một theme app extension.
- `npm run sync`: một lệnh lo địa chỉ công khai, quyền, webhook và đưa app lên.
- 12 test PHP và 5 test JavaScript mới.

### Nên đọc mã theo thứ tự này

1. `wordpress/plugin/includes/shopify/webhook.php`: `is_valid_signature()` trước, rồi `verify_webhook()`.
2. `wordpress/plugin/tests/WebhookTest.php`: các kiểu chữ ký sai.
3. `wordpress/plugin/includes/shopify/products.php`: `is_fresh()`, ba câu quyết định cache còn mới hay không.
4. `wordpress/plugin/includes/shopify/related-articles.php`: từ lúc lưu bài tới lúc gửi sang Shopify.
5. `shopify/app/app.template.toml` và `extensions/bai-viet-lien-quan/blocks/related-articles.liquid`.
6. `shopify/scripts/webhook-gate.mjs`: vì sao không mở thẳng WordPress ra internet.

### Vì sao

**HMAC hoạt động thế nào?** Shopify và plugin cùng giữ một bí mật là Client secret. Shopify trộn nội dung tin với bí mật đó, băm ra một chuỗi rồi gửi kèm. Plugin làm lại y hệt và so hai chuỗi. Người ngoài không có bí mật nên không tạo được chuỗi đúng, và sửa một chữ trong nội dung thì chuỗi cũng sai.

**Vì sao phải tính trên nội dung gốc?** Giải mã JSON rồi mã hóa lại thì ý nghĩa giữ nguyên nhưng cách viết đổi: thêm bớt khoảng trắng, chữ "ổ" thành `\u1ed5`. HMAC tính trên từng byte nên sẽ báo sai. Đây là lỗi hay gặp nhất khi làm webhook.

**Vì sao không lấy luôn giá trong tin báo?** Lấy luôn thì nhanh hơn một lượt gọi. Nhưng hai tin có thể tới ngược thứ tự, và giá cũ sẽ đè giá mới. Coi tin báo chỉ là tiếng gõ cửa "có thay đổi đấy", rồi tự đi hỏi giá, thì thứ tự không còn quan trọng.

**Vì sao cần cổng gác?** Webhook cần một địa chỉ công khai trỏ vào máy mình. Nhưng WordPress trên máy dùng tài khoản `admin`, mật khẩu `password`. Mở cả trang ra ngoài là mời người lạ vào trang quản trị. Cổng gác chỉ cho đúng một đường đi qua.

**Vì sao trang sản phẩm không gọi sang WordPress để lấy bài viết?** Làm vậy thì trang bán hàng chậm theo tạp chí, và tạp chí sập là trang bán hàng lỗi theo. Ghi sẵn danh sách vào sản phẩm thì Shopify tự có đủ mọi thứ.

### Lỗi đã gặp

| Hiện tượng | Nguyên nhân | Bài học |
|---|---|---|
| Tin xóa sản phẩm có thể xử lý chậm quá 5 giây | Bản đầu phải hỏi danh mục từ Shopify trước khi làm mới | Trong webhook, làm ít nhất có thể rồi trả lời ngay |
| CLI từ chối cấu hình app dù viết đúng tài liệu | Thiếu mục `[auth]`, tài liệu không ghi là bắt buộc | Tìm cách kiểm tra được càng sớm càng tốt. `app build` làm việc này mà không cần đăng nhập |
| Test báo sai dù mã đúng | Test đọc giá trong cùng một giây với lúc xóa cache, và dùng lại mã tin cũ | Test cũng là mã, cũng có lỗi. Xem kỹ trước khi sửa mã chính theo nó |
| Đẩy theme sẽ xóa khối app vừa thêm | Trình sửa theme lưu khối vào `templates/product.json`, lệnh đẩy ghi đè file đó | Biết file nào do người viết mã giữ, file nào do chủ cửa hàng giữ |

### Câu hỏi phỏng vấn

<details>
<summary>1. Làm sao biết webhook đến từ Shopify?</summary>

Tính HMAC-SHA256 trên nội dung gốc với Client secret, mã hóa base64, so với header `X-Shopify-Hmac-Sha256` bằng `hash_equals`. Sai thì trả 401. Thiếu secret thì trả 500 chứ không bỏ qua bước kiểm tra, vì "tạm bỏ qua" rất dễ bị quên và thành lỗ hổng.
</details>

<details>
<summary>2. Vì sao dùng hash_equals mà không dùng dấu ===?</summary>

`===` dừng ngay ở ký tự sai đầu tiên. Đo thời gian trả lời đủ nhiều lần thì đoán được đã đúng tới ký tự thứ mấy, rồi dò dần ra chữ ký. `hash_equals` luôn so hết chuỗi nên thời gian không nói lên điều gì.
</details>

<details>
<summary>3. Shopify gửi cùng một tin hai lần thì sao?</summary>

Mỗi tin có mã riêng trong `X-Shopify-Webhook-Id`, plugin nhớ mã trong một ngày và bỏ qua tin trùng. Nhưng thứ đáng tin hơn là thiết kế: làm mới cache hai lần cũng chỉ như một lần. Thao tác như vậy gọi là idempotent.
</details>

<details>
<summary>4. Webhook bị mất thì dữ liệu sai mãi à?</summary>

Không. Cache tự hết hạn sau 10 phút nên giá sẽ tự đúng lại. Chiều bài viết thì có `npm run shop:sync` gửi lại toàn bộ. Webhook là để nhanh, không phải để đúng. Hệ thống phải tự lành được khi mất một tin.
</details>

<details>
<summary>5. Theme app extension khác gì chèn mã vào theme?</summary>

Mã nằm trong app, không nằm trong theme. Chủ cửa hàng tự thêm, dời hoặc gỡ khối bằng trình sửa theme. Đổi theme thì thêm lại một lần, gỡ app thì khối biến mất, không để lại mã rác. App cũng cập nhật được khối mà không đụng tới theme của ai.
</details>

<details>
<summary>6. App của bạn lấy token thế nào?</summary>

Bằng client credentials: gửi Client ID và Client secret, nhận token sống 24 giờ. Cách này chỉ dùng được khi app và cửa hàng cùng một tổ chức, đúng trường hợp nối hệ thống nội bộ. Lưu bài là việc không thường xuyên nên plugin xin token mới mỗi lần, khỏi phải cất token trong database.
</details>

<details>
<summary>7. Shopify lỗi đúng lúc người viết bấm Lưu bài thì sao?</summary>

Bài vẫn lưu bình thường, vì việc gửi sang Shopify chạy sau cùng. Lỗi được ghi lại và hiện thành thông báo trong trang quản trị, kèm lệnh để gửi lại. Người viết không được mất bài vì một hệ thống khác hỏng.
</details>

### Tự luyện

1. Tự tính một chữ ký bằng lệnh `openssl` trong `WebhookTest.php`, đổi một chữ trong nội dung rồi tính lại. Hai chuỗi giống nhau được bao nhiêu ký tự?
2. Trong `is_valid_signature()`, thêm dòng `$body = json_encode( json_decode( $body ) );` lên đầu rồi chạy `npm test`. Test nào hỏng, và vì sao những test khác vẫn đạt? Nhớ xóa dòng đó đi.
3. Khi `npm run sync` đang chạy, mở địa chỉ `trycloudflare.com` nó in ra bằng trình duyệt. Bạn thấy gì, và vì sao?

## Kết thúc: cho người khác xem được

### Đã làm gì

- README có ảnh, sơ đồ và các bước chạy thử không cần tài khoản Shopify.
- [DEMO.md](DEMO.md): kịch bản quay video. Mô tả cho CV gửi riêng, không để trong repo công khai.
- Thử lại từ đầu như một người lạ: tải mã từ GitHub, làm đúng từng lệnh trong README.

### Lỗi đã gặp

| Hiện tượng | Nguyên nhân | Bài học |
|---|---|---|
| Người chạy từ đầu thấy "đọc 2 minutes" giữa trang tiếng Việt | Thư mục ngôn ngữ gắn thẳng vào Docker nên WordPress không xóa được để cài gói mới. Lỗi có từ giai đoạn 3, máy đã cài sẵn gói thì không thấy | "Chạy được trên máy tôi" chưa phải là chạy được. Thử từ một bản tải mới trước khi giao cho ai |
| Mô tả CV ghi thừa một khối | Đếm bằng trí nhớ | Số nào đưa ra ngoài cũng phải đếm lại từ mã |

### Câu hỏi phỏng vấn chung

<details>
<summary>1. Kể về dự án trong một phút.</summary>

Lụa Atelier là một tạp chí mà mua hàng được. WordPress giữ bài viết, Shopify giữ sản phẩm và thanh toán. Người đọc thấy sản phẩm ngay trong bài, thêm vào giỏ rồi sang Shopify trả tiền. Hai bên tự đồng bộ: đổi giá trên Shopify thì tạp chí đổi theo, đăng bài mới thì trang sản phẩm có link về bài đó. Tôi chia làm năm giai đoạn, mỗi giai đoạn đều có test và chạy thử trên cửa hàng thật.
</details>

<details>
<summary>2. Phần nào khó nhất?</summary>

Làm cho hai hệ thống phụ thuộc nhau mà không kéo nhau sập. Shopify có thể chậm, lỗi hoặc gửi tin trùng. Cách giải quyết là mỗi bên giữ đủ thứ để tự chạy: tạp chí có bản cache, trang sản phẩm có sẵn danh sách bài viết. Kết nối chỉ làm dữ liệu mới hơn, không phải điều kiện để trang hiện ra.
</details>

<details>
<summary>3. Nếu đưa lên chạy thật thì còn thiếu gì?</summary>

Máy chủ có HTTPS và tên miền riêng, để webhook có địa chỉ cố định. Cache đối tượng như Redis thay cho transient trong database. Theo dõi lỗi, sao lưu, và giới hạn số lượt gọi vào giỏ hàng. Ảnh thật thay cho ảnh giữ chỗ. Và kiểm tra với trình đọc màn hình, Safari cùng vài điện thoại thật.
</details>

<details>
<summary>4. Nếu làm lại, bạn sẽ đổi điều gì?</summary>

Thử từ một bản tải mới ngay ở giai đoạn đầu, và lặp lại sau mỗi giai đoạn. Hai lỗi nặng nhất, mất ảnh và mất gói ngôn ngữ, đều chỉ lộ ra khi dựng lại từ đầu.
</details>

## Giai đoạn 6: Tài khoản và gói tín dụng

Phần mở rộng đầu tiên sau khi dự án gốc đã xong. Kế hoạch ở [PLAN-BAN-VE.md](PLAN-BAN-VE.md).

### Đã làm gì

- Plugin thứ hai, `wordpress/credits`: bán gói tín dụng bằng WooCommerce, giữ số dư trong bảng riêng.
- Ba trang mới: [Mua tín dụng](http://localhost:8888/mua-tin-dung/), Thanh toán, Tài khoản.
- Cổng thanh toán giả, cho chọn "thành công" hoặc "bị từ chối". Chỉ chạy ở môi trường `local`.
- Trang quản trị **WooCommerce → Tín dụng**: tìm tài khoản, xem lịch sử, cộng trừ bằng tay.
- Hoàn tiền thì tự lấy lại tín dụng theo tỉ lệ.
- 31 test chạy trên WordPress, WooCommerce và MySQL thật.

### Vì sao

**Vì sao không lưu số dư trong `user_meta`?** Hai yêu cầu cùng lúc sẽ cùng đọc thấy "còn 1", rồi cả hai cùng tiêu. Với bảng riêng, `SELECT … FOR UPDATE` khóa dòng của người đó, yêu cầu thứ hai phải đứng chờ. Có test mở 20 tiến trình cùng tiêu một tín dụng: đúng một tiến trình được.

**Vì sao vừa có số dư, vừa có sổ?** Số dư để đọc nhanh. Sổ để biết vì sao ra số đó, và để trả lời khi khách hỏi. Hai thứ ghi trong cùng một giao dịch nên không lệch. Sau mỗi test đều kiểm tra lại: số dư phải bằng tổng các dòng.

**Vì sao mỗi việc có một `ref`?** WooCommerce có thể báo "đơn hoàn tất" nhiều lần: người quản trị bấm lại, hai tiến trình chạy chồng. `ref` là `order:123` và cột này không được trùng, nên lần thứ hai không ghi được gì. Cách làm này gọi là *idempotent*: làm lại nhiều lần vẫn ra kết quả như một lần.

**Vì sao cộng ở trạng thái "hoàn tất"?** Trả bằng thẻ thì đơn hoàn tất ngay. Chuyển khoản thì người quản trị bấm hoàn tất khi thấy tiền về. Một chỗ xử lý cho cả hai.

**Vì sao chép số tín dụng vào đơn hàng?** Hôm nay gói có 12 tín dụng, tháng sau bạn đổi thành 10. Đơn cũ vẫn phải tính là 12, nhất là khi hoàn tiền.

**Vì sao làm tròn trên tổng đã hoàn?** Hoàn ba lần, mỗi lần một phần ba của gói 5 tín dụng: làm tròn từng lần ra 2 + 2 + 2 = 6, lấy lại nhiều hơn đã cho. Tính trên tổng rồi trừ phần đã lấy thì ra 2 + 1 + 2 = 5.

**Vì sao cổng giả tự biến mất ở trang thật?** WordPress coi là `production` khi không ai khai gì. Chỉ bật khi đúng là `local` thì quên cấu hình cũng vẫn an toàn. Một test chạy lại WordPress ở chế độ `production` để chắc điều đó.

**Vì sao dùng trang thanh toán kiểu cũ?** Đo rồi mới chọn:

| | Dạng khối | Kiểu cũ (shortcode) |
|---|---|---|
| JavaScript | 882KB | 100KB |
| Lighthouse mobile | 73 | 99 |

Trang này chỉ bán một món và hỏi bốn ô. Plugin chạy được với cả hai kiểu, vì khách hàng có thể đang dùng kiểu nào cũng được.

### Lỗi đã gặp

| Hiện tượng | Nguyên nhân | Bài học |
|---|---|---|
| Dán mật khẩu rồi bấm Đăng ký, không có gì xảy ra | Thanh đo độ mạnh của WooCommerce hiện ra đúng lúc bấm, đẩy nút xuống dưới con trỏ. Gõ từng phím thì không bị | Thử biểu mẫu bằng cả hai cách: gõ và dán |
| Bị từ chối một lần thì lần sau cũng không trả được | Câu báo lỗi nằm lại trong phiên, WooCommerce thấy còn lỗi cũ nên chặn | Trường hợp thất bại phải thử tiếp tới lúc thành công, đừng dừng ở câu báo lỗi |
| Trang chủ tự có thêm một giỏ hàng nhỏ | WooCommerce chèn khối vào sau menu (Block Hooks) | Cài plugin lớn xong thì xem lại cả những trang không liên quan |
| Trang chủ và bài viết tải thêm hơn mười file, có cả jQuery | WooCommerce coi cả trang web là cửa hàng | Gỡ hàm nạp, không gỡ từng file |
| Khách chỉ thấy trang "sắp mở" | Cửa hàng WooCommerce mới mặc định ở chế độ này | Xem trang bằng cửa sổ ẩn danh, không phải bằng tài khoản quản trị |
| Mở đơn hàng đầu tiên thì một màn hình chúc mừng che hết trang | WooCommerce mừng đơn đầu tiên. Chỉ thấy khi làm theo đúng từng bước của hướng dẫn trên bản mới cài | Viết hướng dẫn xong thì tự đi theo nó một lần |
| WP-CLI hết bộ nhớ 128MB | WooCommerce nặng hơn mức mặc định | Đặt `WP_MEMORY_LIMIT` |

Một lỗi **chưa xảy ra nhưng suýt có**: nếu phần lấy lại tín dụng báo lỗi, WooCommerce xóa luôn bản ghi hoàn tiền, trong khi tiền đã trả cho khách. Chỉ thấy khi đọc mã nguồn hàm `wc_create_refund()`. Vì vậy `reclaim_refund()` tự bắt mọi lỗi và ghi chú vào đơn hàng.

### Câu hỏi phỏng vấn

<details>
<summary>1. Hai yêu cầu cùng tiêu một tín dụng thì chuyện gì xảy ra?</summary>

Yêu cầu đầu khóa dòng số dư của người đó bằng `SELECT … FOR UPDATE`. Yêu cầu sau phải chờ tới khi giao dịch đầu xong, rồi đọc được số dư mới là 0 và bị từ chối. Khóa chỉ nằm trên một dòng nên người khác không phải chờ. Tôi có test mở 20 tiến trình cùng lúc để chứng minh.
</details>

<details>
<summary>2. Làm sao biết test đó thật sự có tác dụng?</summary>

Tôi bỏ `FOR UPDATE` rồi chạy lại: test báo lỗi. Tôi làm vậy với năm chốt: khóa dòng, `ref` không trùng, hủy giao dịch khi lỗi, giữ bản ghi hoàn tiền, và bắt buộc có tài khoản. Test chưa từng hỏng thì chưa biết nó có canh gì không.
</details>

<details>
<summary>3. Vì sao plugin này không dùng test giả như plugin kia?</summary>

Plugin kia kiểm phép tính và chữ ký, không cần database. Ở đây thứ cần kiểm là khóa và giao dịch, bản giả không có hai thứ đó nên test sẽ luôn đạt. Test dùng bảng có tiền tố `luatest_`, không đụng tới dữ liệu đang có.
</details>

<details>
<summary>4. Khách đã dùng 10 trong 12 tín dụng rồi đòi hoàn tiền thì sao?</summary>

Plugin lấy lại 2 tín dụng còn lại, số dư về 0 chứ không âm, và ghi chú vào đơn rằng khách đã dùng phần kia. Có hoàn đủ tiền hay không là quyết định của người bán, plugin chỉ cho họ thấy rõ tình hình.
</details>

<details>
<summary>5. Khách hàng có cửa hàng WooCommerce sẵn, cài plugin này vào thì có ảnh hưởng gì?</summary>

Gói tín dụng là sản phẩm bình thường có thêm một trường, nên bán chung với món khác được. Plugin chỉ ẩn ô địa chỉ khi trong giỏ chỉ có gói tín dụng. Cổng giả không xuất hiện vì trang thật không phải môi trường `local`. Việc gỡ CSS và jQuery nằm trong theme của dự án này, không nằm trong plugin.
</details>

<details>
<summary>6. Khi nào bạn khuyên khách dùng plugin có sẵn thay vì viết mới?</summary>

Khi nhu cầu đúng với thứ plugin đó làm: tặng điểm, ví tiền, hoàn điểm. Viết mới đáng giá khi luật riêng của khách khó ép vào plugin có sẵn, ví dụ mở khóa từng file rồi đóng dấu theo tài khoản. Viết mới cũng nghĩa là phải tự bảo trì, nên tôi nói rõ chi phí đó trước.
</details>

### Tự luyện

1. Trong `ledger.php`, xóa ` FOR UPDATE` rồi chạy `npm run test:credits`. Test nào hỏng? Chạy lại vài lần, có lần nào đạt không, và vì sao? Nhớ trả lại như cũ.
2. Mua một gói, rồi vào đơn hàng trong trang quản trị và hoàn một nửa số tiền. Đoán số dư trước khi bấm.
3. Vào **WooCommerce → Tín dụng**, cộng 3 tín dụng, rồi bấm nút Quay lại của trình duyệt và gửi lại biểu mẫu. Vì sao không thành 6?

## Giai đoạn 7: Thư viện bản vẽ

### Đã làm gì

- Loại nội dung **Bản vẽ** có hai file, mỗi file một giá. Giá 0 là miễn phí, chỉ cần có tài khoản.
- Kho file riêng, nằm ngoài thư mục web. Khách chỉ nhận được file sau khi server kiểm tra quyền.
- Mở khóa bằng tín dụng, tải lại không tốn thêm, tối đa 20 lượt trong 24 giờ.
- Đăng ký hoặc mua tín dụng xong thì quay lại đúng bản vẽ đang xem.
- Sáu bản vẽ mẫu, vẽ bằng script `samples/draw.mjs`. Ảnh xem thử tự tạo từ file gốc.
- 14 test mới, nâng phần tín dụng lên 45 test.

### Vì sao

**Vì sao file không nằm trong thư viện ảnh của WordPress?** Mọi thứ trong `uploads` đều có link công khai. Ai có link thì tải được, không cần trả gì, và link đó gửi cho nhau được.

**Vì sao cần ba lớp bảo vệ?** Kho nằm ngoài thư mục web nên không có link nào tới. Trang nào chưa cấu hình được vậy thì có `.htaccess` chặn. Nhưng Nginx không đọc `.htaccess`, nên tên file còn là chuỗi ngẫu nhiên, và mục **Công cụ → Tình trạng website** thử mở kho như một người ngoài rồi báo đỏ nếu mở được.

**Vì sao trừ tín dụng và ghi mở khóa phải chung một giao dịch?** Nếu tách ra mà hỏng ở giữa, khách bị trừ tín dụng nhưng không có file. Chung một giao dịch thì hoặc cả hai xong, hoặc không có gì xảy ra.

**Vì sao nút bấm là biểu mẫu POST chứ không phải link?** Trình duyệt và phần mềm diệt virus hay tự mở trước các link. Nếu mở khóa bằng link, khách có thể mất tín dụng mà không bấm gì.

**Vì sao biểu mẫu gửi kèm giá, mà server lại không dùng?** Giá để trừ luôn đọc từ database. Con số gửi kèm chỉ để so: khách mở trang lúc giá 2, bấm lúc giá đã thành 5, thì dừng lại và cho họ xem giá mới.

**Vì sao chỉ một hàm quyết định quyền?** `file_access()` được hỏi ở cả ba nơi: lúc vẽ nút, lúc mở khóa và lúc giao file. Nếu mỗi nơi tự kiểm tra, sớm muộn sẽ có nơi quên.

**Vì sao khách đã trả vẫn tải được bản vẽ đã gỡ?** Họ đã trả tiền cho nó. Gỡ khỏi trang nghĩa là không bán nữa, không phải lấy lại hàng đã bán.

### Lỗi đã gặp

| Hiện tượng | Nguyên nhân | Bài học |
|---|---|---|
| `npm start` hỏng vì hết bộ nhớ, dù giai đoạn 6 đã đặt 256MB | Cấu hình đổi thì wp-env tạo lại `wp-config.php` trống, rồi dùng WP-CLI ghi từng hằng số. WooCommerce đã bật nên lệnh đầu tiên hết bộ nhớ trước khi kịp ghi | Thử cả trường hợp "chạy lại trên bản đã có dữ liệu", không chỉ "cài mới". Mức bộ nhớ giờ nằm trong `mu-plugins`, nạp trước mọi plugin |
| Kho file "riêng" vẫn mở được bằng link | Kho đặt trong `.wp-data`, mà cả thư mục đó được gắn vào `wp-content` | Đừng tin là đã kín. Gọi thử link rồi mới kết luận |
| Ảnh xem thử tạo được trên trang, không tạo được bằng lệnh | Máy web và máy WP-CLI có hai bản ImageMagick khác nhau | Để `wp_get_image_editor()` tự chọn thư viện thay vì gọi thẳng Imagick |
| Lưu bản vẽ xong mà khung vẫn ghi "Chưa có file" | Trình soạn thảo khối lưu mà không tải lại trang | Loại nội dung chủ yếu là file và giá thì trang sửa kiểu cũ hợp hơn |

### Câu hỏi phỏng vấn

<details>
<summary>1. Làm sao ngăn khách gửi link tải cho người khác?</summary>

Không có link để gửi. File nằm ngoài thư mục web, và mỗi lần tải là một yêu cầu POST có nonce gắn với tài khoản, bản vẽ và đúng loại file. Người khác gửi lại yêu cầu đó thì bị đưa tới trang đăng nhập. Còn việc gửi chính file đã tải thì giai đoạn sau đóng dấu tên người tải lên ảnh.
</details>

<details>
<summary>2. Khách bấm nút Mở khóa hai lần liên tiếp thì sao?</summary>

Chỉ bị trừ một lần. Yêu cầu thứ hai phải chờ khóa dòng số dư, sau đó thấy `ref` của bản vẽ này đã có trong sổ nên trả về "đã mở khóa". Khách thấy đúng kết quả họ muốn, không phải một câu báo lỗi. Có test chạy 20 yêu cầu cùng lúc.
</details>

<details>
<summary>3. Kiểm tra file tải lên thế nào?</summary>

Loại file lấy từ nội dung, không lấy từ tên hay từ thứ trình duyệt khai. Chỉ nhận ba loại ảnh, giới hạn kích thước, và cất với tên ngẫu nhiên cùng phần đuôi do server đặt. File PHP đổi tên thành `.png` bị từ chối. Thư mục cũng không nằm trong phần web nên có lọt thì cũng không chạy được.
</details>

<details>
<summary>4. Khách hàng của bạn dùng Nginx thì có gì khác?</summary>

File `.htaccess` không có tác dụng. Tôi đặt kho ra ngoài thư mục web bằng hằng số `LUA_PRIVATE_DIR`, và vào Tình trạng website để xem mục kiểm tra có xanh không. Mục này gọi thử một file trong kho từ bên ngoài, nên nó đúng với mọi loại máy chủ.
</details>

<details>
<summary>5. Vì sao giới hạn theo 24 giờ chứ không theo ngày?</summary>

Tính theo ngày thì tải 20 lượt lúc 23:59 rồi thêm 20 lượt lúc 0:01. Tính lùi 24 giờ thì không có khe đó, và cũng không phải hỏi "ngày" theo múi giờ nào.
</details>

### Tự luyện

1. Mở một bản vẽ khi đã đăng nhập, bấm F12, sửa ô ẩn `kind` từ `basic` thành `full` rồi bấm Tải về. Chuyện gì xảy ra, và chốt nào chặn?
2. Vào trang sửa một bản vẽ, đổi giá bản cơ bản từ 0 thành 1. Mở trang đó bằng tài khoản khách và xem nút thay đổi thế nào.
3. Trong `ledger.php`, chuyển đoạn gọi `$details['within']()` xuống sau dòng `COMMIT` rồi chạy `npm run test:credits`. Test nào hỏng, và khách sẽ thấy gì nếu lỗi này lên trang thật?

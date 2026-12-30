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

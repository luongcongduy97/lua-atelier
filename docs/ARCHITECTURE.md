# Kiến trúc

## 1. Tổng quan

WordPress giữ nội dung. Shopify giữ sản phẩm, giá, tồn kho và thanh toán. Không bên nào chép dữ liệu gốc của bên kia: WordPress chỉ lưu bản cache có hạn.

```mermaid
flowchart LR
    K([Khách])

    subgraph WP["WordPress (wp-env)"]
        T[Block theme<br/>wordpress/theme]
        P[Plugin lua-atelier<br/>wordpress/plugin]
        C[(Cache<br/>transient)]
        M[Dữ liệu giả<br/>JSON]
    end

    subgraph SH["Shopify (dev store)"]
        SF[Storefront API]
        AD[Admin API]
        TH[Theme Liquid<br/>shopify/theme]
        EX[Theme app extension<br/>shopify/app]
        CO[Checkout]
    end

    K -->|đọc bài| T
    T --> P
    P <--> C
    P -->|có token| SF
    P -.->|không có token| M
    K -->|xem chi tiết| TH
    EX --- TH
    K -->|thanh toán| CO
    SH -->|webhook + HMAC| P
    P -->|bài viết liên quan| AD
```

Từ giai đoạn 6, WordPress có thêm plugin thứ hai và WooCommerce, chỉ để bán tín dụng. Hai phần này không nối với Shopify, xem [mục 5](#5-tín-dụng).

## 2. Ba luồng chính

### Hiện sản phẩm trong bài viết

```mermaid
sequenceDiagram
    participant K as Khách
    participant B as Block (render.php)
    participant C as Cache
    participant S as Storefront API
    K->>B: Mở bài viết
    B->>C: Lấy sản phẩm theo handle
    alt Cache còn mới (dưới 10 phút)
        C-->>B: Dữ liệu
    else Cache cũ hoặc trống
        B->>S: GraphQL, private token
        alt Thành công
            S-->>B: Dữ liệu mới
            B->>C: Lưu lại
        else Shopify lỗi hoặc quá 3 giây
            C-->>B: Bản cũ (giữ tối đa 24 giờ)
        end
    end
    B-->>K: HTML có sẵn sản phẩm
```

- HTML render ở server, nên máy tìm kiếm đọc được và trang không giật khi tải.
- Một bài có nhiều sản phẩm thì gộp vào một truy vấn GraphQL, kể cả khi chúng nằm ở nhiều khối.
- Shopify vừa lỗi thì nghỉ 30 giây rồi mới hỏi lại, để chỉ một lượt xem phải chờ 3 giây.
- Phân biệt "cửa hàng không có món này" (ẩn đi) với "chưa hỏi được Shopify" (hiện tên và link đã lưu).
- Không có cả bản cũ thì block hiện tên và link đã lưu trong bài. Bài viết không bao giờ vỡ vì Shopify.

### Giỏ hàng và thanh toán

```mermaid
sequenceDiagram
    participant K as Trình duyệt
    participant R as WordPress REST
    participant S as Storefront API
    participant O as Checkout Shopify
    K->>R: Thêm vào giỏ (nonce)
    R->>S: cartCreate hoặc cartLinesAdd
    S-->>R: Giỏ hàng
    R-->>K: Giỏ hàng (mã giỏ nằm trong cookie HttpOnly)
    K->>R: Thanh toán
    R->>S: Lấy checkoutUrl mới
    R-->>K: checkoutUrl
    K->>O: Chuyển sang Shopify
```

- Mã giỏ của Shopify có phần `key` bí mật. Tài liệu yêu cầu coi nó như mật khẩu, nên JavaScript không được đọc và REST không bao giờ trả về mã này.
- Cookie thứ hai, `lua_cart_count`, chỉ chứa số món và JavaScript đọc được. Nhờ nó, đầu trang hiện "Giỏ (2)" mà không tốn lượt gọi nào.
- Mã giỏ hết hạn (sau khi mua xong hoặc để lâu) thì plugin tự mở giỏ mới.
- Giao diện dùng Interactivity API. Ngăn kéo, nút trên đầu trang và trang `/gio-hang/` chung một trạng thái.
- `checkoutUrl` chỉ lấy khi khách bấm thanh toán, đúng khuyến nghị của Shopify.
- "Mua trọn bộ" là một lần `cartLinesAdd` với nhiều dòng. Món hết hàng được báo tên, các món còn lại vẫn vào giỏ. Khách phải tự chọn size cho từng món, không có size chọn sẵn.

### Đồng bộ khi sản phẩm thay đổi

```mermaid
sequenceDiagram
    participant A as Shopify
    participant W as Plugin WordPress
    participant C as Cache
    A->>W: POST products/update
    W->>W: Tính HMAC trên nội dung gốc, so sánh bằng hash_equals
    alt Chữ ký sai
        W-->>A: 401
    else Đúng
        W->>W: Bỏ qua nếu X-Shopify-Webhook-Id đã xử lý
        W->>C: Đánh dấu cache của sản phẩm đó là đã cũ
        W-->>A: 200, trong 5 giây
    end
```

- Tin báo không mang giá vào thẳng trang, chỉ làm cache hết mới. Nhận trùng hay nhận sai thứ tự đều không gây hại.
- Đánh dấu cũ chứ không xóa: Shopify sập đúng lúc đó thì vẫn còn bản cũ để hiện.
- Bản lấy về trong 20 giây sau tin báo được hỏi lại một lần nữa, phòng khi Storefront API còn trả giá cũ.
- Tin xóa sản phẩm chỉ có ID nên plugin làm mới tất cả.

Chiều ngược lại: khi đăng, sửa hoặc gỡ một bài có gắn sản phẩm, plugin ghi danh sách bài liên quan (tối đa ba, gồm cả bộ ảnh) vào metafield của sản phẩm qua Admin API. Theme app extension đọc metafield đó bằng Liquid. Trang sản phẩm không gọi sang WordPress, nên WordPress tắt thì cửa hàng vẫn chạy.

Trên máy cá nhân, `npm run sync` nối hai bên:

```mermaid
flowchart LR
    SH[Shopify] -->|HTTPS| CF[cloudflared<br/>trong Docker]
    CF --> G[Cổng gác<br/>webhook-gate.mjs]
    G -->|chỉ POST tới<br/>/wp-json/lua/v1/shopify| W[WordPress]
    G -.->|mọi thứ khác: 404| X((✕))
```

Cổng gác có mặt vì wp-env dùng tài khoản `admin`/`password`. Mở thẳng cả trang ra internet thì ai cũng đăng nhập được.

## 3. Mô hình dữ liệu

```mermaid
erDiagram
    POST }o--o{ PRODUCT : "block Sản phẩm, theo handle"
    LOOK ||--|{ HOTSPOT : "có"
    HOTSPOT }o--|| PRODUCT : "handle"
    LUA_INGREDIENT ||--|| INGREDIENT_MO : "slug = handle"
    PRODUCT }o--o{ INGREDIENT_MO : "custom.ingredients"
    PRODUCT }o--o{ SKIN_TYPE_MO : "custom.skin_types"
    PRODUCT }o--o| SIZE_CHART_MO : "custom.size_chart"
    PRODUCT ||--|{ VARIANT : "có"
```

**Khóa nối hai hệ thống là handle** (ví dụ `tinh-chat-rau-ma-b5`), không phải ID. Handle đọc được, giống nhau giữa dữ liệu giả và dữ liệu thật, và dùng được trong CSV. Đổi handle sau khi đã gắn vào bài sẽ làm đứt liên kết, nên quy ước là không đổi.

### WordPress

| Loại | Tên kỹ thuật | Trường |
|---|---|---|
| Bài viết | `post` | Tiêu đề, nội dung, ảnh, chuyên mục, dạng bài |
| Lookbook | `lua_look` | Ảnh chính, lời dẫn, `lua_hotspots`: danh sách `{x, y, handle, nhãn}`, x và y tính theo % |
| Thành phần | `lua_ingredient` | Tên, `lua_inci` (tên INCI), nội dung, `lua_caution` (lưu ý), `lua_sources` (nguồn tham khảo) |
| Chuyên mục | `category` | 2 mục cha, 8 mục con |
| Dạng bài | `lua_format` | Cẩm nang, Câu chuyện, Phỏng vấn |
| Loại da | `lua_skin_type` | Dầu, Khô, Hỗn hợp, Nhạy cảm; dùng cho từ điển và trắc nghiệm |
| Ảnh | `attachment` | Alt có sẵn của WordPress, `lua_credit` (nguồn), `lua_license` (giấy phép), `lua_source_url` |

Chi tiết khi hiện thực ở giai đoạn 1:

- `lua_hotspots` dùng khóa `label` cho nhãn. `lua_sources` là danh sách `{title, url}`.
- `_lua_sort_key` là trường ẩn, plugin tự tính từ tên thành phần để xếp và lọc theo bảng chữ cái tiếng Việt.
- `_lua_product` là trường ẩn, mỗi sản phẩm bài nhắc tới là một dòng, để tìm ngược từ sản phẩm ra bài.
- `_lua_seed_key` là trường ẩn, lệnh nạp nội dung mẫu dùng để nhận ra mục đã tạo.
- Loại da không có trang riêng. Link của nó là từ điển đã lọc: `/thanh-phan/?loai-da=kho`. Lọc theo chữ: `?chu=đ`.
- Cẩm nang nằm ở `/cam-nang/`, các dạng bài khác ở `/dang-bai/{slug}/`.

Khối `lua-atelier/products` (Sản phẩm Shopify) có ô chọn sản phẩm nên cần build bằng `@wordpress/scripts`. Trong bài chỉ lưu handle và tên, giá lấy lúc xem. Mười ba khối còn lại chỉ viết bằng PHP, không cần build:

| Khối `lua-atelier/…` | Hiện gì |
|---|---|
| `dictionary-filter` | Lọc theo chữ cái và loại da |
| `skin-types`, `ingredient-caution`, `ingredient-sources` | Các trường của một thành phần |
| `look-hotspots`, `look-items` | Điểm bấm trên ảnh, và danh sách món để chọn size, mua lẻ hoặc mua trọn bộ. Cùng lấy từ `lua_hotspots` |
| `skin-quiz` | Trắc nghiệm da: câu hỏi và kết quả |
| `section-nav` | Chuyên mục con |
| `image-credit`, `image-credits-list` | Nguồn của một ảnh, và danh sách ở trang Nguồn ảnh |
| `ingredient-products` | Sản phẩm có chứa thành phần đang xem |
| `cart-button`, `cart` | Nút giỏ trên đầu trang, và giỏ hàng đầy đủ |

REST của plugin, tất cả nằm dưới `/wp-json/lua/v1`:

| Đường dẫn | Việc | Ai gọi được |
|---|---|---|
| `GET /cart` | Đọc giỏ, kèm nonce mới | Khách, cùng trang |
| `POST /cart/lines` | Thêm một hoặc nhiều dòng | Khách, có nonce và Origin đúng |
| `PATCH /cart/lines` | Đổi số lượng, 0 là bỏ | Như trên |
| `POST /cart/checkout` | Lấy địa chỉ thanh toán | Như trên |
| `GET /products` | Danh mục cho ô chọn sản phẩm | Người có quyền `edit_posts` |
| `POST /shopify` | Nhận tin báo sản phẩm thay đổi | Shopify, có chữ ký HMAC đúng |

### Shopify

| Metafield | Kiểu | Dùng cho |
|---|---|---|
| `custom.ingredients` | `list.metaobject_reference` → `lua_ingredient` | Làm đẹp |
| `custom.skin_types` | `list.metaobject_reference` → `lua_skin_type` | Chăm sóc da |
| `custom.routine_step` | `single_line_text_field`: `lam-sach`, `dac-tri`, `duong-am`, `chong-nang` | Trắc nghiệm da |
| `custom.material` | `single_line_text_field` | Thời trang |
| `custom.care` | `multi_line_text_field` | Thời trang |
| `custom.size_chart` | `list.metaobject_reference` → `lua_size_chart`, tối đa 1 | Quần áo, giày |
| `$app:related_articles` | `json` | Bài viết liên quan, plugin ghi |

`size_chart` khai báo dạng danh sách vì tài liệu CSV chỉ liệt kê kiểu danh sách cho metaobject. Các metafield `custom` phải bật quyền đọc cho Storefront API thì WordPress mới thấy.

Metaobject:

- `lua_ingredient`: `name`, `inci`, `description`. Link sang từ điển không lưu mà ghép từ địa chỉ tạp chí và handle, nên đổi địa chỉ WordPress không phải sửa 25 mục.
- `lua_skin_type`: `name`, `description`.
- `lua_size_chart`: `name`, `table` (JSON gồm `columns` và `rows`), `how_to_measure`.

Bộ sưu tập con tự gom sản phẩm theo trường Type. Hai bộ sưu tập cha gom các bộ con (nguồn `subCollections`). API 2026-10 dùng `sources` cho việc này; `ruleSet` trong các hướng dẫn cũ đã lỗi thời.

Dữ liệu đi theo một chiều:

```
shopify/data/catalog.json ─┬─ build-csv.mjs ──── products.csv ─── nhập tay vào Shopify
                           ├─ build-mock.mjs ─── wordpress/plugin/data/products.json (dữ liệu giả)
                           └─ setup-store.mjs ─┬─ metaobject, metafield, bộ sưu tập, menu
wordpress/plugin/seed/ingredients.json ────────┘
```

Theme theo quy ước của Skeleton v2: template `.liquid` gọi `{% block %}`, CSS và JavaScript nằm trong `assets`. Riêng trang sản phẩm là `templates/product.json` cùng `sections/main-product.liquid` để nhận app block.

### 24 sản phẩm mẫu

Tên, giá và mô tả là hư cấu. Món có hai dung tích ghi giá của dung tích nhỏ; dung tích lớn đắt hơn (dầu gội 620.000, nước hoa 2.950.000).

| Nhóm | Sản phẩm | Giá (₫) | Biến thể |
|---|---|---|---|
| Chăm sóc da | Sữa rửa mặt gạo nếp | 320.000 | |
| | Gel rửa mặt trà xanh | 320.000 | |
| | Tinh chất rau má B5 | 690.000 | |
| | Tinh chất niacinamide lá sen | 690.000 | |
| | Kem dưỡng ceramide tơ tằm | 780.000 | |
| | Gel dưỡng bí đao | 560.000 | |
| Trang điểm | Kem chống nắng nâng tông | 520.000 | 2 tông |
| | Son lì cánh sen | 450.000 | 4 màu |
| Tóc và cơ thể | Dầu gội bồ kết | 380.000 | 2 dung tích |
| | Dầu dưỡng thể hạt sen | 490.000 | |
| Nước hoa | Sớm Tây Hồ | 1.850.000 | 2 dung tích |
| | Gác Trà | 1.850.000 | 2 dung tích |
| Quần áo | Áo lụa cổ đổ | 2.450.000 | 4 size × 2 màu |
| | Quần lụa ống suông | 2.650.000 | 4 size × 2 màu |
| | Váy lụa hai dây | 3.200.000 | 4 size × 2 màu |
| | Áo khoác linen dáng dài | 3.850.000 | 4 size |
| Túi | Túi da nếp gấp | 4.200.000 | 2 màu |
| | Túi cói đan tay | 1.450.000 | |
| Giày | Sandal quai mảnh | 1.950.000 | 6 size |
| | Giày bệt mũi vuông | 2.150.000 | 6 size |
| | Guốc gỗ quai lụa | 1.750.000 | 6 size |
| Phụ kiện | Khăn lụa vuông | 890.000 | 3 màu |
| | Khuyên tai ngọc trai | 1.250.000 | |
| | Thắt lưng da bản nhỏ | 980.000 | 3 size |

Chăm sóc da có 6 món để trắc nghiệm cho ra bốn chu trình khác nhau. Cả bốn đều kết thúc bằng kem chống nắng.

| Loại da | Làm sạch | Đặc trị | Dưỡng ẩm |
|---|---|---|---|
| Dầu | Gel trà xanh | Niacinamide | Gel bí đao |
| Hỗn hợp | Sữa gạo nếp | Niacinamide | Gel bí đao |
| Khô | Sữa gạo nếp | Rau má B5 | Ceramide |
| Nhạy cảm | Sữa gạo nếp | Rau má B5 | Gel bí đao |

### Phần tính toán ở giai đoạn 4

Mỗi phép tính là một hàm không đụng tới database hay trang web, nên test được riêng.

| Phần | Ở đâu | Cách tính |
|---|---|---|
| Chỗ đặt nhãn trên ảnh | `includes/look.php`, `place_label()` | Thử các chỗ hai bên ảnh. Tránh che điểm khác, tránh sợi chỉ đi ngang điểm khác, rồi chọn chỗ có sợi chỉ dài vừa phải. |
| Loại da | `includes/quiz.php`, `score_quiz()` | Năm câu cộng điểm. Nhạy cảm từ 4 điểm thì xét trước. Hòa điểm là da hỗn hợp. |
| Chu trình | `includes/quiz.php`, `routine_for()` | Mỗi bước lấy sản phẩm có `routine_step` và `skin_types` phù hợp. |
| Gợi ý size | `shopify/theme/assets/size-finder.js`, `recommendSize()` | Mỗi số đo lấy size nhỏ nhất còn chứa được nó. Lệch nhau thì lấy size lớn nhất. |

Trắc nghiệm gửi bằng GET. Server chấm điểm rồi chuyển sang `/trac-nghiem-da/?ket-qua=kho`, nên link gửi cho người khác chỉ lộ loại da, không lộ câu trả lời. Số đo cơ thể ở phần gợi ý size không rời khỏi trình duyệt.

## 4. Dữ liệu giả và dữ liệu thật

Plugin có hai interface, `Product_Source` và `Cart_Source`, với hai lớp cùng hiện thực cả hai:

- `Mock_Source`: đọc file JSON trong plugin, giỏ hàng nằm trong transient.
- `Storefront_Source`: gọi Shopify qua `Storefront_Client`.

Phần còn lại của plugin không biết đang dùng lớp nào. Mã nằm trong `wordpress/plugin/includes/shopify`. `LUA_SHOPIFY_MODE=auto` tự chọn theo việc có token hay không. File JSON và `products.csv` được sinh từ **cùng một nguồn**, nên không lệch nhau.

Ở chế độ giả, nút thanh toán mở một trang ghi rõ "Bản demo, chưa nối Shopify", và menu không có mục Cửa hàng vì chưa có nơi để dẫn tới.

`npm start` chạy `wordpress/scripts/env.mjs` trước: chép các biến WordPress cần từ `.env` sang `.wp-env.override.json`, và giữ ảnh tải lên cùng gói ngôn ngữ trong `.wp-data`. Lý do có `.wp-data`: mỗi khi cấu hình đổi, wp-env xóa cả thư mục WordPress rồi tải lại.

## 5. Tín dụng

Plugin `wordpress/credits` đứng riêng: không gọi gì của plugin tạp chí hay theme, nên cài được cho trang khác. WooCommerce lo đơn hàng và tài khoản, plugin lo số dư.

```mermaid
sequenceDiagram
    participant K as Khách
    participant W as WooCommerce
    participant C as lua-credits
    participant D as MySQL
    K->>W: Chọn gói, đăng ký, trả tiền
    W->>C: Đơn hoàn tất
    C->>D: START TRANSACTION, khóa dòng số dư
    alt ref "order:123" đã có
        C->>D: ROLLBACK, không cộng lần nữa
    else Chưa có
        C->>D: Đổi số dư, ghi một dòng vào sổ
        C->>D: COMMIT
    end
    C-->>W: Ghi chú vào đơn hàng
```

| Bảng | Giữ gì | Ràng buộc |
|---|---|---|
| `lua_credit_accounts` | Số dư và mã tài khoản dạng `LA-7F3K-92QM` | Mỗi người một dòng, mã không trùng |
| `lua_credit_entries` | Mỗi lần cộng hoặc trừ: số tín dụng, số dư sau đó, lý do, `ref`, đơn hàng, người làm | `ref` không trùng. Chỉ thêm, không sửa |
| `lua_credit_unlocks` | Ai đã mở khóa file nào, với giá bao nhiêu | Mỗi người mỗi file một dòng |
| `lua_credit_downloads` | Mỗi lượt tải | |

| `ref` | Khi nào |
|---|---|
| `order:{id}` | Đơn hoàn tất |
| `refund:{id}` | Hoàn tiền, mỗi lần một `ref` riêng |
| `adjust:{uuid}` | Người quản trị cộng trừ tay. UUID nằm sẵn trong biểu mẫu nên gửi lại không ghi thêm |
| `unlock:{người}:{bản vẽ}:{loại file}` | Mở khóa một file |

- Mọi thay đổi số dư đi qua một hàm duy nhất, `record()` trong `includes/ledger.php`. File này không biết gì về WooCommerce.
- Gói tín dụng là sản phẩm WooCommerce có trường `_lua_credits`. Số này được chép vào dòng đơn hàng lúc mua.
- Hoàn tiền lấy lại theo tỉ lệ, không để số dư âm. **Hủy** một đơn đã hoàn tất thì không lấy lại, vì WooCommerce cũng không trả tiền khi hủy. Xóa một bản ghi hoàn tiền thì tín dụng cũng không tự quay về, phải cộng tay.
- `includes/demo.php` chứa toàn bộ phần thanh toán giả. Nó chỉ chạy khi `wp_get_environment_type()` là `local`.
- Chữ gốc là tiếng Anh, bản dịch ở `languages/`. Sửa chữ xong chạy `npm run i18n`, dịch trong file `.po`, rồi chạy lại.
- `theme/inc/woocommerce.php` giữ WooCommerce ở trong trang thanh toán và tài khoản: không nạp CSS, jQuery ở trang tạp chí, không cho tự chèn giỏ hàng vào đầu trang.

### Bản vẽ và file tải về

Loại nội dung `lua_drawing`, đường dẫn `/ban-ve/`. Nó đăng ký trong `wordpress/credits` chứ không trong plugin tạp chí, để plugin này cài riêng được. Mỗi bản vẽ có hai file, `basic` và `full`:

| Trường | Nội dung |
|---|---|
| `_lua_file_basic`, `_lua_file_full` | Tên trong kho, loại, dung lượng, kích thước |
| `_lua_cost_basic`, `_lua_cost_full` | Giá. 0 là miễn phí cho người có tài khoản |

```mermaid
flowchart TD
    B[Khách bấm nút<br/>POST + nonce] --> D{Đã đăng nhập?}
    D -- chưa --> L[Trang đăng ký,<br/>xong thì quay lại bản vẽ]
    D -- rồi --> A{file_access}
    A -- unlock --> U[Trừ tín dụng và ghi mở khóa<br/>trong một giao dịch]
    A -- short --> M[Mua thêm tín dụng,<br/>xong thì quay lại bản vẽ]
    A -- ready --> H{Dưới 20 lượt<br/>trong 24 giờ?}
    H -- đúng --> F[Ghi nhật ký, gửi file từ kho]
    H -- không --> X[Báo quay lại sau]
    U --> A
```

- `file_access()` là nơi duy nhất quyết định ai làm được gì. Nút bấm và phần giao file đều hỏi hàm này.
- Kho file khai bằng `LUA_PRIVATE_DIR`. Trong wp-env, thư mục `.wp-private` được gắn vào `/var/www/lua-private`, ngoài thư mục web. **Không** để kho trong `.wp-data`: thư mục đó nằm trong `wp-content`.
- File trong kho không nằm trong database. Sao lưu trang thì phải sao lưu cả thư mục này.
- Ảnh xem thử là ảnh đại diện, công khai, rộng tối đa 900px và có chữ "Xem thử" khắp ảnh. Tự tạo khi lưu bản đầy đủ mà chưa chọn ảnh.
- Quyền sửa bản vẽ theo quyền sửa sản phẩm của WooCommerce. Biên tập viên của tạp chí không đổi được giá.
- Gỡ bản vẽ khỏi trang thì người đã trả vẫn tải được. Xóa hẳn thì file gốc cũng bị xóa.

Trang giỏ hàng và trang cửa hàng của WooCommerce không dùng tới. Lệnh `wp lua-credits setup` bỏ chúng vào thùng rác, để trang web chỉ có một giỏ hàng là giỏ Shopify.

## 6. Bảo mật

| Chỗ | Cách làm |
|---|---|
| Bí mật | Nằm trong `.env`. Một script chép sang `.wp-env.override.json`, cũng không commit. Không gửi token nào xuống trình duyệt. |
| Storefront API | Dùng private token ở server, kèm header `Shopify-Storefront-Buyer-IP` để Shopify phân biệt từng khách. Token chỉ được gửi tới tên miền dạng `*.myshopify.com` và không theo chuyển hướng. |
| Admin API | Token lấy bằng client credentials, hết hạn sau 24 giờ. Plugin xin token mới mỗi lần cần và không ghi vào database. App chỉ xin `read_products` và `write_products`. |
| Webhook | HMAC-SHA256 trên nội dung gốc, so sánh bằng `hash_equals`. Thiếu secret thì trả 500, không bỏ qua bước kiểm tra. Chống xử lý trùng bằng `X-Shopify-Webhook-Id`. |
| REST trong trang quản trị | Nonce và `current_user_can( 'edit_posts' )`. |
| REST giỏ hàng | Nonce, kiểm tra `Origin`, cookie `HttpOnly; Secure; SameSite=Lax`. Khách chưa đăng nhập dùng chung một nonce, nên nonce một mình là chưa đủ. Câu trả lời có `Cache-Control: no-store`. |
| Mua tín dụng | Bắt buộc có tài khoản, kiểm ở server, kể cả khi gọi thẳng API của WooCommerce. |
| Cộng trừ tay | Quyền `manage_woocommerce`, nonce riêng cho từng khách, giới hạn 10.000 mỗi lần, ghi lại ai làm. |
| File trả phí | Nằm ngoài thư mục web, tên ngẫu nhiên, chỉ giao qua PHP sau khi kiểm tra quyền. Nonce gắn với đúng việc, đúng bản vẽ, đúng loại file. |
| File tải lên | Loại lấy từ nội dung, chỉ nhận PNG, JPG, WebP, cạnh dài nhất 5000px. |
| Đăng ký | Ô bẫy, tối đa năm tài khoản mỗi giờ từ một địa chỉ mạng. Chỉ tin `REMOTE_ADDR` và chỉ lưu bản băm. Mật khẩu từ tám ký tự, kiểm ở server. Chưa có xác nhận email. |
| Dữ liệu vào và ra | `sanitize_*` khi nhận, `esc_html`, `esc_url`, `esc_attr`, `wp_kses_post` khi in. |

## 7. Phiên bản

| Công cụ | Phiên bản | Ghi chú |
|---|---|---|
| WordPress | 7.2 | `theme.json` version 3 |
| PHP | 8.3 | |
| WooCommerce | 11.4.2 | Cần WordPress 7.1 trở lên. Phiên bản ghi trong `.wp-env.json` |
| Node | ≥ 22.22.2 hoặc ≥ 24.15 | `@wordpress/scripts` 38 yêu cầu |
| `@wordpress/env` | 12.4 | |
| `@wordpress/create-block` | 5.4 | |
| Shopify CLI | 5.2 | |
| Storefront API, Admin API, webhook | 2026-10 | Dùng được tới 16/10/2027 |

## 8. Nguồn đã tra

- [Phiên bản API](https://shopify.dev/docs/api/usage/versioning), [Storefront API](https://shopify.dev/docs/api/storefront/latest), [giỏ hàng](https://shopify.dev/docs/storefronts/headless/building-with-the-storefront-api/cart/manage), [cart permalink](https://shopify.dev/docs/apps/build/checkout/create-cart-permalinks)
- [Dev store](https://shopify.dev/docs/apps/build/stores/development-stores), [tạo app](https://shopify.dev/docs/apps/build/dev-dashboard/create-apps-using-dev-dashboard), [client credentials](https://shopify.dev/docs/apps/build/authentication-authorization/client-credentials-grant)
- [Webhook](https://shopify.dev/docs/apps/build/webhooks/subscribe), [xác thực webhook](https://shopify.dev/docs/apps/build/webhooks/verify-deliveries)
- [App block](https://shopify.dev/docs/storefronts/themes/architecture/blocks/app-blocks), [theme app extension](https://shopify.dev/docs/apps/build/online-store/theme-app-extensions/configuration), [thẻ `block`](https://shopify.dev/docs/api/liquid/tags/block), [Skeleton](https://github.com/Shopify/skeleton-theme)
- [CSV sản phẩm](https://help.shopify.com/en/manual/products/import-export/using-csv), [`collectionCreate`](https://shopify.dev/docs/api/admin-graphql/latest/mutations/collectionCreate), [kiểm tra giá trị metafield](https://shopify.dev/docs/apps/build/metafields/list-of-validation-options), [`shopify store execute`](https://github.com/Shopify/cli/blob/main/packages/cli/README.md)
- [Đổi biến thể bằng Section Rendering API](https://shopify.dev/docs/storefronts/themes/product-merchandising/variants/support-high-variant-products)
- WooCommerce: [HPOS](https://developer.woocommerce.com/docs/features/high-performance-order-storage/recipe-book/), [hàm xử lý đơn và hoàn tiền](https://woocommerce.github.io/code-reference/files/woocommerce-includes-wc-order-functions.html). Phần còn lại đọc thẳng trong mã nguồn bản 11.4.2
- [wp-env](https://github.com/WordPress/gutenberg/blob/trunk/packages/env/README.md), [create-block](https://github.com/WordPress/gutenberg/blob/trunk/packages/create-block/README.md), [theme.json](https://developer.wordpress.org/block-editor/reference-guides/theme-json-reference/theme-json-living/)

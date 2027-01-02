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
| `npm start` | Đọc `.env`, build khối, bật WordPress, tự bật plugin và theme |
| `npm stop` | Tắt, dữ liệu vẫn còn |
| `npm run seed` | Nạp nội dung mẫu, các gói tín dụng và bản vẽ mẫu, giữ nguyên thứ đã có |
| `npm run seed:force` | Đưa các mục mẫu về nội dung gốc, **mất sửa đổi của bạn trên các mục đó** |
| `npm test` | Chạy test PHP của cả hai plugin |
| `npm run test:credits` | Chỉ chạy test phần tín dụng, trên database thật nhưng bảng riêng |
| `npm run i18n` | Lấy lại chữ cần dịch và đóng gói bản dịch của phần tín dụng |
| `npm run test:js` | Chạy test phần gợi ý size và cổng nhận tin |
| `npm run lint` | Kiểm tra JavaScript |
| `npm run build:watch` | Tự build lại khi sửa `wordpress/plugin/src` |
| `npm run shop:check` | Kiểm tra kết nối với Shopify |
| `npm run sync` | Bật đồng bộ tự động với Shopify |
| `npm run shop:sync` | Gửi lại toàn bộ danh sách bài viết sang Shopify |
| `npm run wp -- <lệnh>` | Chạy WP-CLI, ví dụ `npm run wp -- post list` |

### Khi gặp lỗi

| Hiện tượng | Cách xử lý |
|---|---|
| `Cannot connect to the Docker daemon` hoặc `failed to connect to the docker API` | Docker Desktop chưa mở |
| Cổng 8888 đang bận | `WP_ENV_PORT=8890 npm start` rồi mở `localhost:8890` |
| Ảnh trong bài bị mất | Chạy lại `npm run seed`, lệnh tự chép lại ảnh mẫu còn thiếu |
| `/lookbook/` báo 404 | `npm run wp -- rewrite flush` |
| Trang tiếng Anh | Chạy lại `npm run seed` khi có mạng để tải gói tiếng Việt |
| Muốn làm lại từ đầu | `npx wp-env destroy` (xóa hết dữ liệu WordPress của dự án), rồi `npm start` và `npm run seed`. File bản vẽ cũ vẫn nằm trong `.wp-private`, không dùng nữa thì xóa thư mục này bằng tay |

Đừng chạy bằng `sudo`: Apache trong Docker từ chối chạy với user root.

Ảnh bạn tải lên và gói ngôn ngữ nằm trong `.wp-data`, không nằm trong thư mục WordPress. Đừng xóa thư mục này: `wp-env` tải lại WordPress mỗi khi cấu hình đổi, và chỉ những gì ở ngoài mới còn.

## Giai đoạn 2: đưa cửa hàng lên dev store

Theme, dữ liệu và script đã viết xong. Phần này chỉ bạn làm được vì cần tài khoản Shopify của bạn. Làm đúng thứ tự: metaobject phải có trước khi nhập CSV, nếu không các cột thành phần và bảng size sẽ không khớp.

### 1. Tạo dev store

- [ ] Đăng ký tài khoản Shopify Partner (miễn phí), rồi vào [Dev Dashboard](https://dev.shopify.com/dashboard/).
- [ ] Chọn **Stores → Create store → Dev**. Đặt tên `lua-atelier-dev`, gói **Basic**. Tên miền `myshopify.com` **không đổi được** về sau.

  Phải tạo store từ Dev Dashboard. Store tạo ở nơi khác có thể không thuộc tổ chức của bạn, và app ở giai đoạn 5 sẽ báo lỗi `shop_not_permitted`.
- [ ] Vào **Settings → General**: đổi tên cửa hàng thành `Lụa Atelier`, tiền tệ là **VND**. Script sẽ dừng nếu tiền tệ chưa phải VND.
- [ ] Vào **Settings → Languages**: đặt **Tiếng Việt** làm ngôn ngữ chính.
- [ ] Vào **Settings → Payments** (Cài đặt → Thanh toán): ở mục **Payment providers** (Nhà cung cấp dịch vụ thanh toán) bấm **Choose a provider** (Chọn nhà cung cấp), gõ `Bogus` vào ô tìm kiếm, chọn **Test payment gateway** rồi bấm **Activate**. Không gõ thì không thấy, vì Shopify ẩn cổng này khỏi danh sách.

  Khi đặt đơn thử, nhập số thẻ `1` (thành công), `2` (bị từ chối) hoặc `3` (cổng thanh toán lỗi), tên trên thẻ `Test payment gateway`, CVV `111` và ngày hết hạn bất kỳ trong tương lai. Đừng nhập thẻ thật, và dùng tên, địa chỉ, số điện thoại giả.

### 2. Nối dự án với cửa hàng

Chép file mẫu, rồi mở `.env` và điền `SHOPIFY_STORE_DOMAIN`. Giai đoạn này **không cần token nào**.

```bash
cp .env.example .env
```

Đăng nhập. Lệnh mở trình duyệt để bạn đồng ý; phiên đăng nhập do Shopify CLI giữ, không nằm trong dự án:

```bash
npm run shopify:login
```

Muốn xem trước script sẽ gửi gì mà không chạm vào cửa hàng:

```bash
npm run shopify:setup -- --dry-run
```

Chạy thật. Script tạo metaobject, metafield, 10 bộ sưu tập, chính sách mẫu, và **ghi đè menu chính cùng menu chân trang**. Chạy lại không tạo trùng:

```bash
npm run shopify:setup
```

### 3. Nhập sản phẩm

- [ ] Đặt repo GitHub ở chế độ **công khai**: Shopify tải ảnh sản phẩm từ link công khai. Nhập xong có thể đổi lại riêng tư, vì Shopify đã giữ bản sao của ảnh. Kiểm tra bằng cách mở [một ảnh mẫu](https://raw.githubusercontent.com/luongcongduy97/lua-atelier/main/shopify/data/images/gac-tra.jpg) trong cửa sổ ẩn danh: thấy ảnh là được.
- [ ] Vào **Products → Import**, chọn file `shopify/data/products.csv`. Kết quả đúng là 24 sản phẩm, 75 biến thể.
- [ ] Mở sản phẩm **Tinh chất rau má B5**, kéo xuống phần Metafields: phải thấy 4 thành phần và 2 loại da.

### 4. Xem theme

```bash
npm run shopify:dev
```

Lệnh in ra một địa chỉ `http://127.0.0.1:9292`. Sửa file trong `shopify/theme` là trang tự cập nhật.

Lệnh sẽ hỏi mật khẩu xem cửa hàng, lấy ở **Online Store → Preferences** (Cửa hàng trực tuyến → Tùy chọn). Ô nhập trong Terminal che ký tự nên rất dễ gõ nhầm. Chép mật khẩu vào dòng `SHOPIFY_FLAG_STORE_PASSWORD=` trong `.env` thì lệnh không hỏi nữa.

Bản xem thử bị xóa sau bảy ngày không dùng. Ưng rồi thì lưu theme lên cửa hàng, sau đó vào **Online Store → Themes** bấm **Publish**. Chưa đăng thì địa chỉ chính vẫn hiện theme mặc định của Shopify:

```bash
npm run shopify:push -- --unpublished --theme "Lua Atelier"
```

Những lần sau, sửa theme xong thì cập nhật thẳng theme đang chạy. Lệnh này chừa lại `templates/product.json`, nơi Shopify lưu các khối bạn thêm bằng trình sửa theme:

```bash
npm run shopify:update
```

| Lệnh | Việc |
|---|---|
| `npm run shopify:check` | Kiểm tra cú pháp theme, không cần cửa hàng |
| `npm run shopify:csv` | Sinh lại `products.csv` sau khi sửa `shopify/data/catalog.json` |
| `npm run shopify -- <lệnh>` | Chạy lệnh Shopify CLI bất kỳ, ví dụ `npm run shopify -- theme list` |

## Giai đoạn 3: nối tạp chí với cửa hàng

### 1. Cập nhật mã và chạy bằng dữ liệu giả

```bash
git pull
```

```bash
npm install
```

```bash
npm start
```

Nạp lại bài mẫu để có sản phẩm trong bài. Lệnh này đưa **các bài mẫu** về nội dung gốc, bạn đã sửa bài mẫu nào thì chép ra trước. Bài bạn tự viết không bị đụng tới:

```bash
npm run seed:force
```

Mở [Mặc lụa giữa mùa nồm](http://localhost:8888/bai-viet/mac-lua-giua-mua-nom/): phải thấy hai món đồ và nút **Thêm vào giỏ**.

### 2. Lấy token

- [ ] Cài kênh [Headless](https://apps.shopify.com/headless) vào store, bấm **Create storefront**.
- [ ] Ở mục **Manage API access**, cạnh **Storefront API**, bấm **Manage**.
- [ ] Ở thẻ **Storefront API permissions**, bấm biểu tượng bút chì và bật bốn quyền:

  | Quyền | Để làm gì |
  |---|---|
  | `unauthenticated_read_product_listings` | Đọc sản phẩm và giá |
  | `unauthenticated_read_metaobjects` | Biết sản phẩm có thành phần nào |
  | `unauthenticated_read_checkouts` | Đọc giỏ hàng |
  | `unauthenticated_write_checkouts` | Thêm, bớt trong giỏ hàng |

  Các quyền khác (khách hàng, nội dung, gói bán hàng…) dự án không dùng, nên tắt đi. Token lỡ bị lộ thì người khác cũng chỉ làm được chừng đó việc.

- [ ] **Đưa 24 sản phẩm lên kênh Headless**: ở trang **Products**, chọn tất cả, bấm dấu ba chấm rồi thêm vào kênh bán. Quên bước này thì API trả về rỗng dù token đúng.
- [ ] Ở thẻ **Credentials**, chép **Private access token** (không phải Public) vào dòng `SHOPIFY_STOREFRONT_PRIVATE_TOKEN=` trong `.env`. Dòng `SHOPIFY_STORE_DOMAIN=` đã điền từ giai đoạn 2.

### 3. Bật dữ liệu thật

Chạy lại để WordPress nhận token. Màn hình phải in "Shopify: dữ liệu thật từ …":

```bash
npm start
```

Kiểm tra kết nối. Lệnh nói rõ thiếu gì và không bao giờ in token:

```bash
npm run shop:check
```

| Lệnh báo | Cách xử lý |
|---|---|
| Đang chạy dữ liệu giả | Chưa điền đủ hai dòng trong `.env`, hoặc chưa chạy lại `npm start` |
| Shopify trả mã 401 hoặc 403 | Chép nhầm public token, hoặc token đã bị thu hồi |
| Không thấy sản phẩm nào | Chưa đưa sản phẩm lên kênh Headless |
| Không đọc được thành phần | Chưa bật quyền `unauthenticated_read_metaobjects` |

Giá trên tạp chí được nhớ 10 phút. Vừa đổi giá trên Shopify mà muốn thấy ngay:

```bash
npm run shop:check -- --flush
```

Muốn quay về dữ liệu giả: đặt `LUA_SHOPIFY_MODE=mock` trong `.env` rồi chạy lại `npm start`.

### 4. Thử trên cửa hàng thật

- [ ] Bài viết hiện đúng giá của Shopify, tên sản phẩm bấm vào thì sang cửa hàng.
- [ ] Thêm hai món, đổi số lượng, bấm **Thanh toán**: sang trang của Shopify với đúng món và đúng tổng tiền. Cửa hàng hỏi mật khẩu thì nhập mật khẩu xem cửa hàng.
- [ ] Bấm **Mang giỏ sang cửa hàng để xem tiếp**: giỏ bên cửa hàng có đúng các món đó. Giỏ cũ bên cửa hàng bị thay, đúng như câu báo dưới link.

## Giai đoạn 4: điểm nhấn

Không cần tài khoản hay token mới. Cập nhật mã:

```bash
git pull
```

Tạo trang trắc nghiệm da. Lệnh này chỉ thêm thứ còn thiếu, không đụng tới bài bạn đã sửa:

```bash
npm run seed
```

Gợi ý size nằm trong theme Shopify, nên phải đẩy theme lên cửa hàng:

```bash
npm run shopify:update
```

Thử trên cửa hàng thật:

- [ ] [Bộ ảnh Gác trà](http://localhost:8888/lookbook/gac-tra/): bấm từng điểm trên ảnh, chọn size cho cả ba món, bấm **Mua trọn bộ**. Giỏ phải có ba dòng.
- [ ] [Trắc nghiệm da](http://localhost:8888/trac-nghiem-da/): trả lời năm câu, ra một chu trình bốn bước.
- [ ] Trang **Váy lụa hai dây** trên cửa hàng: bấm **Tìm size của tôi**, điền ngực 82, eo 68, mông 97. Kết quả phải là size L.

Tự gắn điểm bấm cho ảnh của bạn: sửa một bộ trong **Lookbook**, kéo xuống khung **Điểm bấm trên ảnh chính**. Handle là phần cuối địa chỉ sản phẩm trên Shopify.

## Giai đoạn 5: đồng bộ tự động

Kết quả: đổi giá trên Shopify thì tạp chí đổi theo ngay, và trang sản phẩm có mục **Đọc trước khi mua** dẫn về các bài viết.

Shopify admin không còn cho tạo custom app. Các hướng dẫn cũ kiểu "Settings → Develop apps → lấy token `shpat_`" không dùng được nữa.

### 1. Tạo app và lấy hai mã

- [ ] Trong [Dev Dashboard](https://dev.shopify.com/dashboard/), chọn **Apps → Create app**. Nếu trang hỏi cách tạo thì chọn **Start from Dev Dashboard**. Điền **App name** là `lua-atelier-sync`, các ô khác giữ nguyên, bấm **Create app**. Địa chỉ, quyền và webhook do lệnh ở bước 2 điền.
- [ ] Mở mục **Stores** ở menu trái, kiểm tra có dev store của bạn. App và cửa hàng phải nằm trong cùng một tổ chức.
- [ ] Vẫn ở Dev Dashboard: bấm **Apps** ở menu trái, bấm vào `lua-atelier-sync`, rồi bấm **Settings** trong menu của app. Khung **Credentials** nằm trên cùng. Bấm biểu tượng chép cạnh từng mã, đừng bấm **Rotate** vì nút đó đổi mã mới. Dán **Client ID** và **Client secret** vào hai dòng `SHOPIFY_CLIENT_ID=` và `SHOPIFY_CLIENT_SECRET=` trong `.env`. Ai có Client secret thì sửa được sản phẩm của bạn, nên đừng gửi cho ai và che đi khi chụp màn hình.

### 2. Bật đồng bộ

```bash
git pull
```

Chạy lại để WordPress biết hai mã vừa điền:

```bash
npm start
```

Bật đồng bộ. Lần đầu lệnh mở trình duyệt để bạn đăng nhập Shopify. Để cửa sổ Terminal này mở:

```bash
npm run sync
```

Lệnh xin một địa chỉ công khai tạm thời, khai báo quyền và webhook, rồi đưa app lên. Địa chỉ đó chỉ nhận tin của Shopify, trang quản trị WordPress trên máy bạn không bị lộ ra ngoài.

### 3. Ba việc chỉ làm lần đầu

- [ ] Trong Dev Dashboard, mở app, bấm **Install app**, chọn dev store rồi đồng ý.
- [ ] Mở link **Thêm khối vào trang sản phẩm** mà lệnh vừa in ra, bấm **Save**.
- [ ] Mở một cửa sổ Terminal khác, gửi danh sách bài viết sang Shopify:

```bash
npm run shop:sync
```

### 4. Thử

Dùng **Túi cói đan tay** vì món này chỉ có một giá. Món có nhiều size thì phải đổi giá mọi biến thể mới thấy giá trên tạp chí đổi.

- [ ] Ở [trang Sản phẩm](https://admin.shopify.com/products) của cửa hàng, mở **Túi cói đan tay**, đổi giá thành 1.500.000 rồi bấm **Lưu**. Cửa sổ đang chạy `npm run sync` phải in một dòng `products/update  đã làm mới`. Tải lại [bài Túi cói đi hết mùa hè](http://localhost:8888/bai-viet/tui-coi-di-het-mua-he/): giá phải là 1.500.000 ₫. Xong nhớ đổi giá lại.
- [ ] Mở **Túi cói đan tay** trên cửa hàng: cuối phần thông tin có mục **Đọc trước khi mua** với một bài viết và một bộ ảnh.
- [ ] Sửa tên bài đó trong WordPress rồi lưu. Tải lại trang sản phẩm: tên bài phải đổi theo.

### Khi gặp lỗi

| Hiện tượng | Cách xử lý |
|---|---|
| `npm run sync` báo WordPress chưa biết Client secret | Chạy lại `npm start` |
| `npm run shop:sync` báo app chưa được cài | Làm việc đầu tiên ở bước 3 |
| Báo app và cửa hàng không cùng tổ chức | Cửa hàng phải được tạo từ Dev Dashboard, cùng tài khoản với app |
| `chữ ký sai, đã từ chối` | Client secret trong `.env` không phải của app này, hoặc vừa đổi mà chưa chạy lại `npm start` |
| Đổi giá mà không thấy dòng nào | Cửa sổ `npm run sync` đã đóng, hoặc app chưa cài. Giá vẫn tự cập nhật sau 10 phút |
| Mục Đọc trước khi mua biến mất sau khi đẩy theme | Lệnh đẩy theme đầy đủ ghi đè trang sản phẩm. Từ nay dùng `npm run shopify:update`, lệnh này giữ nguyên các khối bạn đã thêm |

Tắt `npm run sync` thì mọi thứ vẫn chạy, chỉ là tạp chí chờ tối đa 10 phút mới có giá mới. Mỗi lần bật lại, địa chỉ công khai đổi nên lệnh tự đưa app lên lần nữa.

## Giai đoạn 6: mua tín dụng

Không cần tài khoản hay token nào, và **không tốn tiền**: thanh toán là giả.

### 1. Cập nhật

```bash
git pull
```

Lần này lệnh tải thêm WooCommerce nên lâu hơn bình thường một chút:

```bash
npm start
```

Tạo ba gói tín dụng và các trang mới. Lệnh không đụng tới bài bạn đã sửa:

```bash
npm run seed
```

Dòng cuối phải là `Xong phần tín dụng`.

### 2. Mua thử như một khách hàng

Dùng một cửa sổ ẩn danh, vì cửa sổ thường đang đăng nhập tài khoản quản trị.

- [ ] Mở [trang Mua tín dụng](http://localhost:8888/mua-tin-dung/). Bấm nút đỏ **Mua 12 tín dụng** ở cột giữa. Đúng thì trang chuyển sang **Tài khoản**, có dòng "Bạn tạo tài khoản hoặc đăng nhập trước".
- [ ] Ở cột **Đăng ký** bên phải (trên điện thoại là phần dưới), điền email giả như `thu@example.com` và một mật khẩu từ 8 ký tự, bấm **Đăng ký**. Đúng thì trang chuyển sang **Thanh toán**, khung bên phải ghi 199.000 ₫.
- [ ] Điền **Tên** và **Họ**. Trong khung bên phải, chọn **Thanh toán bị từ chối** rồi bấm **Đặt hàng**. Đúng thì phía trên hiện câu "Thanh toán thử bị từ chối".
- [ ] Chọn lại **Thanh toán thành công**, bấm **Đặt hàng**. Đúng thì thấy "Đã cộng 12 tín dụng", và đầu trang ghi **12 tín dụng** (màn hình hẹp thì không có chỗ hiện).

### 3. Hoàn tiền và cộng tay như người bán

Dùng cửa sổ thường, đăng nhập [trang quản trị](http://localhost:8888/wp-admin) bằng `admin` / `password`.

- [ ] Menu trái, bấm **WooCommerce → Đơn hàng**, mở đơn trên cùng. Kéo xuống khung có tên gói, bấm **Hoàn tiền** ở góc dưới bên trái khung. Trên dòng của gói, nhập `99500` vào ô ở cột **Tổng** ngoài cùng bên phải. Ở góc dưới bên phải khung có hai nút xanh, bấm nút bên phải, **Hoàn tiền 99.500 ₫ thông qua Thanh toán thử**, rồi bấm **OK** khi trình duyệt hỏi lại. Đúng thì cột **Ghi chú đơn hàng** bên phải có câu "Đã lấy lại 6 tín dụng. Số dư mới: 6."
- [ ] Menu trái, bấm **WooCommerce → Tín dụng**, bấm tên khách. Nhập `3` vào ô **Tín dụng**, ghi một **Lý do**, bấm **Lưu thay đổi**. Đúng thì số dư thành 9 và khung **Lịch sử** có thêm một dòng.

### Khi gặp lỗi

| Hiện tượng | Cách xử lý |
|---|---|
| `lua-credits` is not a registered wp command | WooCommerce chưa bật. Chạy lại `npm start` |
| "Có quá nhiều tài khoản được tạo từ mạng này" | Bạn đã đăng ký năm lần trong một giờ. Chờ, hoặc chạy `npm run wp -- transient delete --all` |
| Đơn hàng có ghi chú gửi email thất bại | Bình thường: máy bạn không có dịch vụ gửi thư. Vì vậy **Quên mật khẩu** cũng chưa dùng được |
| Trang Mua tín dụng báo chưa có gói nào | Bạn đã bỏ các gói vào thùng rác. Khôi phục ở **Sản phẩm → Thùng rác** |

## Giai đoạn 7: bản vẽ và tải về

```bash
git pull
```

```bash
npm start
```

Nạp sáu bản vẽ mẫu:

```bash
npm run seed
```

Dòng cuối phải là `Xong phần tín dụng. Tạo mới 0 gói và 6 bản vẽ`.

File gốc nằm trong thư mục `.wp-private` của dự án. Đừng xóa thư mục này: bản vẽ bạn tự tải lên chỉ có ở đó. Lỡ xóa thì chạy lại `npm run seed`, lệnh chép lại file của sáu bản mẫu.

### 1. Thử như một khách hàng

Dùng cửa sổ ẩn danh.

- [ ] Mở [trang Bản vẽ](http://localhost:8888/ban-ve/), bấm vào tên **Áo lụa cổ đổ**. Đúng thì thấy ảnh có chữ "Xem thử" và khung **Tải về** với hai dòng.
- [ ] Ở dòng **Bản cơ bản**, bấm **Đăng ký để tải**. Điền email giả và mật khẩu từ 8 ký tự ở phần **Đăng ký**, bấm **Đăng ký**. Đúng thì trang quay lại Áo lụa cổ đổ, và nút đổi thành **Tải về**.
- [ ] Bấm **Tải về** ở dòng Bản cơ bản. Đúng thì trình duyệt tải file `ao-lua-co-do-basic.png`.
- [ ] Ở dòng **Bản đầy đủ**, bấm **Mua tín dụng**, chọn **Mua 5 tín dụng**, điền tên rồi bấm **Đặt hàng**. Ở trang cảm ơn, bấm nút đỏ **Quay lại “Áo lụa cổ đổ”**.
- [ ] Bấm **Mở khóa với 2 tín dụng**. Đúng thì có câu "Đã mở khóa", số dư còn 3. Bấm **Tải về** để lấy `ao-lua-co-do-full.png`. Tải lại lần nữa, số dư vẫn là 3.
- [ ] Mở [Bản vẽ của tôi](http://localhost:8888/tai-khoan/ban-ve-cua-toi/): bản vừa mở khóa nằm ở đây.

### 2. Thử như người bán

Dùng cửa sổ thường, đăng nhập [trang quản trị](http://localhost:8888/wp-admin) bằng `admin` / `password`.

- [ ] Menu trái, bấm **Bản vẽ**, rồi bấm tên **Túi vải nếp gấp**. Kéo xuống khung **File và giá**. Ở phần **Bản cơ bản**, đổi ô **Giá, tính bằng tín dụng** từ 0 thành 1, rồi bấm nút xanh **Cập nhật** ở góc trên bên phải. Mở [trang Túi vải nếp gấp](http://localhost:8888/ban-ve/tui-vai-nep-gap/) bằng cửa sổ ẩn danh: bản cơ bản giờ ghi 1 tín dụng. Xong nhớ đổi lại.
- [ ] Menu trái, bấm **Công cụ → Tình trạng website**. Chờ vài giây cho trang kiểm tra xong, rồi bấm nút **Đạt** ở cuối trang. Trong danh sách phải có "Không mở được file trả phí bằng link trực tiếp".

### Khi gặp lỗi

| Hiện tượng | Cách xử lý |
|---|---|
| `/ban-ve/` báo 404 | `npm run wp -- rewrite flush` |
| Trang bản vẽ ghi "File chưa sẵn sàng" | Thư mục `.wp-private` đã bị xóa. Chạy lại `npm run seed` |
| "Bạn đã tải đủ 20 lượt trong 24 giờ" | Đúng như thiết kế. Muốn thử tiếp thì đăng ký tài khoản khác |
| Trang quản trị báo không ghi được vào thư mục riêng | Trên Linux, chạy `sudo chown -R $USER .wp-private` |

## Xem cửa hàng sau khi có dev store

Dev store luôn hỏi mật khẩu và không tắt được. Xem hoặc đổi mật khẩu ở **Online Store → Preferences**. Khi phỏng vấn, đưa mật khẩu này cho người xem hoặc cho họ xem video demo. Đây chỉ là mật khẩu xem trang, không phải mật khẩu quản trị.

# Kế hoạch dự án Lụa Atelier

Trạng thái: **đã duyệt ngày 26/12/2026. Giai đoạn 1 đến 5 đã duyệt. Phần kết thúc đã viết xong, chờ duyệt**. Tài liệu Shopify và WordPress được tra ngày 26/12/2026.

Tài liệu đi kèm:

- [ARCHITECTURE.md](ARCHITECTURE.md): sơ đồ, luồng dữ liệu, mô hình dữ liệu, bảo mật.
- [SETUP.md](SETUP.md): những việc bạn phải tự làm và làm khi nào.
- [LEARNING.md](LEARNING.md): ghi chép học tập và câu hỏi phỏng vấn.
- [design/style-tile.html](design/style-tile.html): hướng thiết kế, có [ảnh chụp](design/style-tile.jpg).
- [PLAN-BAN-VE.md](PLAN-BAN-VE.md): phần mở rộng, giai đoạn 6 đến 10: bán bản vẽ tải về bằng tín dụng. Chỉ để demo, không tốn phí.

## 1. Sáu quyết định đã duyệt

| # | Đề xuất | Lý do | Cái giá phải trả |
|---|---|---|---|
| 1 | **Theme Shopify:** các trang viết theo kiểu mới của Skeleton (`{% block %}` trong template `.liquid`). Riêng trang sản phẩm dùng template JSON và một section. | Skeleton v2 đã bỏ section và template JSON. App block ở giai đoạn 5 lại bắt buộc có template JSON và section nhận `@app`. | Lệch quy ước của Skeleton ở một trang. Đổi lại, bạn học được cả kiểu mới lẫn kiểu mà nhiều theme khác đang dùng. |
| 2 | **Trang chi tiết sản phẩm chỉ có ở Shopify.** WordPress hiện thẻ sản phẩm và giỏ hàng, bấm "Xem chi tiết" thì sang Shopify. | Mỗi sản phẩm chỉ có một URL chính, không trùng nội dung SEO, không phải làm hai trang giống nhau. | Có hai giỏ hàng tách biệt, xem [rủi ro 2](#5-rủi-ro-đã-biết). |
| 3 | **Thành phần, loại da, bảng size là metaobject** trên Shopify, không phải danh sách chữ. | CSV của Shopify không nhập được kiểu `list.single_line_text_field` và `json`, nhưng nhập được `list.metaobject_reference` bằng handle. | Phải tạo metaobject trước khi nhập CSV. Tôi sẽ viết script làm việc này. |
| 4 | **App Shopify không có server riêng.** App gồm file cấu hình webhook và theme app extension. Webhook gọi thẳng vào plugin WordPress, plugin kiểm tra HMAC. | Bớt một server Node phải nuôi. Phần xác thực viết bằng PHP, đúng thứ bạn đang học. | App không có trang quản trị riêng trong Shopify admin. Dự án này không cần. |
| 5 | **Custom post type nằm trong plugin, không nằm trong theme.** Plugin vì vậy bắt đầu từ giai đoạn 1. | Đổi theme thì từ điển thành phần và lookbook vẫn còn. | Giai đoạn 1 dài hơn một chút. |
| 6 | **Thiết kế:** Noto Serif Display + Be Vietnam Pro, màu nhấn cánh sen `#9A2C4F`. | Xem [mục 4](#4-hướng-thiết-kế). | Không có. |

## 2. Sitemap

### WordPress: tạp chí

```
/                                    Trang chủ
├── /chuyen-muc/lam-dep/             Làm đẹp
│   ├── cham-soc-da/  trang-diem/  toc-va-co-the/  nuoc-hoa/
├── /chuyen-muc/thoi-trang/          Thời trang
│   ├── quan-ao/  tui/  giay/  phu-kien/
├── /cam-nang/                       Cẩm nang (một "dạng bài", đi ngang mọi chuyên mục)
├── /bai-viet/{slug}/                Bài viết, chèn được block Sản phẩm Shopify
├── /lookbook/                       Danh sách lookbook
│   └── {slug}/                      Ảnh có điểm bấm: Shop the look, mua trọn bộ
├── /thanh-phan/                     Từ điển thành phần, lọc theo chữ cái và loại da
│   └── {slug}/                      Công dụng, lưu ý, nguồn, sản phẩm có chứa
├── /trac-nghiem-da/                 Trắc nghiệm da, trả về chu trình và nút mua trọn bộ
├── /cau-chuyen/                     Câu chuyện thương hiệu
├── /gio-hang/                       Trang giỏ hàng (ngăn kéo giỏ có ở mọi trang)
├── /?s=                             Tìm kiếm
└── /nguon-anh/                      Ghi nguồn ảnh
```

### Shopify: cửa hàng

```
/                                    Trang chủ cửa hàng
├── /collections/lam-dep             và 4 bộ sưu tập con
├── /collections/thoi-trang          và 4 bộ sưu tập con
├── /products/{handle}               Metafields, gợi ý size, bài viết liên quan
├── /cart  /search                   Giỏ hàng và tìm kiếm của theme
├── /policies/*                      Chính sách (nội dung mẫu)
└── checkout                         Do Shopify quản lý, không tùy biến
```

Menu chính giống nhau ở hai site: Làm đẹp, Thời trang, Lookbook, Thành phần, Cửa hàng, giỏ hàng.

## 3. Các giai đoạn

Mỗi giai đoạn kết thúc bằng: chạy thử, kiểm tra trên trình duyệt ở khổ điện thoại và máy tính, cập nhật `LEARNING.md`, commit, báo cáo rồi dừng.

| Giai đoạn | Sản phẩm bàn giao | Xong khi | Cần bạn làm trước |
|---|---|---|---|
| **1. WordPress** | Block theme; plugin với CPT `lua_look`, `lua_ingredient` và các taxonomy; nội dung mẫu nạp bằng một lệnh | Đủ các trang trong sitemap trừ giỏ hàng và trắc nghiệm; đi hết trang bằng bàn phím; Lighthouse mobile ≥ 90 | Duyệt kế hoạch này |
| **2. Shopify** | Theme Liquid; `products.csv` 24 sản phẩm; script tạo metaobject, metafield và bộ sưu tập | `shopify theme check` không lỗi; CSV nhập trọn; trang sản phẩm hiện đủ metafield | Tạo dev store, đăng nhập CLI |
| **3. Kết nối** | Block "Sản phẩm Shopify"; cache; giỏ hàng; chuyển sang checkout | Chạy được ở cả hai chế độ dữ liệu giả và dữ liệu thật; tắt Shopify thì bài viết vẫn hiện | Lấy token kênh Headless |
| **4. Điểm nhấn** | Shop the look, trắc nghiệm da, gợi ý size, mua trọn bộ | Mỗi tính năng dùng được bằng bàn phím; có test cho phần tính toán | Không |
| **5. Đồng bộ** | Webhook có HMAC; theme app extension "Bài viết liên quan" | Sửa giá trên Shopify thì WordPress đổi theo; chữ ký sai bị trả 401 | Tạo app, mở tunnel |
| **Kết thúc** | README có ảnh, sơ đồ, kịch bản demo, mô tả cho CV | Người lạ làm theo README và chạy được | Không |

Chưa có dev store thì giai đoạn 2 vẫn viết và kiểm tra cú pháp được, nhưng **không xem được theme**: Liquid chỉ chạy trên máy chủ Shopify.

## 4. Hướng thiết kế

Bố cục như một tờ tạp chí in: ảnh lớn, chữ ít, lề rộng. Sản phẩm xuất hiện trong bài như chú thích ảnh, không phải như quảng cáo.

| Vai trò | Giá trị | Tương phản trên nền |
|---|---|---|
| Nền kem lụa | `#F7F1E6` | |
| Mặt phụ | `#ECE3D3` | |
| Chữ nâu đen | `#2A1D17` | 14,5 : 1 |
| Chữ phụ nâu khói | `#6B584C` | 6,0 : 1 |
| Nhấn cánh sen | `#9A2C4F` | 6,6 : 1 |
| Viền ô nhập | `#8C7767` | 3,8 : 1 |

Mọi cặp chữ và nền đều vượt mức AA (4,5 : 1). Viền ô nhập vượt mức 3 : 1 dành cho thành phần giao diện.

- **Tiêu đề: Noto Serif Display.** Đã so sánh 6 font serif bằng câu tiếng Việt nhiều dấu. Font này có nét thanh đậm rõ, dấu chồng (ễ, ổ, ữ) không dính vào nhau. Chỉ dùng từ 24px trở lên vì nét thanh rất mảnh.
- **Nội dung: Be Vietnam Pro.** Font có đủ dấu tiếng Việt, dễ đọc ở cỡ nhỏ. Giá tiền luôn dùng font này.
- Font lưu trong dự án (WOFF2), không gọi Google Fonts, để trang tải nhanh hơn.
- **Màu nhấn cánh sen** chỉ dùng cho nút mua, liên kết và điểm bấm trên ảnh.
- **Nét riêng: "đường chỉ".** Trong Shop the look, một sợi chỉ mảnh nối điểm bấm với tên món đồ. Chỉ dùng ở đó.
- Chuyển động: hiện ảnh và kéo sợi chỉ, dưới 300ms, tắt khi máy bật "giảm chuyển động".

## 5. Rủi ro đã biết

1. **Dev store luôn có mật khẩu và không tắt được.** Nhà tuyển dụng bấm link sẽ gặp trang mật khẩu, kể cả khi vào giỏ hàng bằng link. Cách xử lý: README có video quay trọn luồng mua, và chế độ dữ liệu giả để ai cũng chạy được phần WordPress. Link công khai không mật khẩu chỉ có khi trả phí gói Shopify.
2. **Hai giỏ hàng.** Giỏ ở WordPress tạo qua Storefront API, giỏ ở theme Shopify do cookie của cửa hàng giữ, hai giỏ không tự gộp. Đề xuất: giỏ WordPress đi thẳng tới checkout; khi khách sang cửa hàng thì mang giỏ theo bằng cart permalink (`/cart/{variant}:{số lượng}?storefront=true`). Đã thử trên store thật: các món sang đủ. Link này **thay** giỏ cũ bên cửa hàng chứ không cộng thêm, nên dưới link có câu báo trước. Chiều ngược lại chưa xử lý: mua xong ở cửa hàng thì giỏ bên tạp chí vẫn còn. Shopify đã xếp cart permalink vào loại cũ nhưng vẫn hỗ trợ; loại thay thế chưa cần cho dự án này.
3. **Ảnh sản phẩm trong CSV phải có URL công khai.** Dùng ảnh nằm trong repo GitHub công khai là đơn giản nhất. Repo riêng tư thì bạn phải tải ảnh lên Shopify bằng tay.
4. **Giấy phép Skeleton không phải MIT chuẩn.** File `LICENSE.md` chỉ cho dùng để làm theme chạy với Shopify. Dự án này hợp lệ, nhưng phải giữ nguyên file đó trong `shopify/theme`.
5. **API Shopify đổi mỗi quý.** Dự án khóa ở `2026-10`, dùng được tới 16/10/2027. Phiên bản nằm trong biến môi trường.
6. **`{% partial %}` (cập nhật một phần trang) chưa bật cho mọi store** theo ghi chú trong Skeleton. Tôi không dùng nó cho chức năng bắt buộc.
7. **Trắc nghiệm da không phải tư vấn y khoa.** Kết quả có câu ghi chú này, và nội dung không hứa hẹn chữa bệnh.

## 6. Ngoài phạm vi

Đăng nhập khách hàng (từ giai đoạn 6 đã có, xem [PLAN-BAN-VE.md](PLAN-BAN-VE.md)), đánh giá sản phẩm, đa ngôn ngữ, thanh toán thật, email marketing và triển khai lên máy chủ thật.

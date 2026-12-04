ALTER TABLE products
    ADD COLUMN product_group VARCHAR(16) NOT NULL DEFAULT 'shoes' AFTER category;

INSERT INTO products (name, price, category, product_group, type, image, description, is_featured, is_sale)
VALUES
    ('Áo thể thao cổ tròn – Đỏ đô', 189000, 'Áo tập', 'apparel', NULL,
     'ao-the-thao-do-do.png', 'Áo tập cổ tròn, tay ngắn, màu đỏ đô. Kiểu áo trơn dễ phối với quần tập.', 1, 0),
    ('Quần short thể thao – Đen', 159000, 'Quần tập', 'apparel', NULL,
     'quan-short-the-thao-den.png', 'Quần short tập luyện màu đen với cạp chun và đường may gọn.', 1, 0),
    ('Bóng đá tập luyện – Trắng phối đỏ', 329000, 'Bóng đá', 'equipment', NULL,
     'bong-da-trang-do.png', 'Bóng đá phối trắng và đỏ đô dành cho các buổi tập kỹ thuật và chuyền bóng.', 1, 0),
    ('Bộ cọc tiêu đĩa tập luyện – Cam', 99000, 'Dụng cụ tập luyện', 'equipment', NULL,
     'coc-tieu-tap-luyen.png', 'Cọc tiêu đĩa màu cam dùng để đánh dấu vị trí và bố trí bài tập trên sân.', 1, 0);

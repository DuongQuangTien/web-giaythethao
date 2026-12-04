-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Apr 13, 2026 at 12:31 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `shop_the_thao`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int DEFAULT '1',
  `added_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `quantity`, `added_at`) VALUES
(43, 2, 4, 5, '2025-12-25 22:44:29');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `description` text,
  `old_price` decimal(10,2) DEFAULT NULL,
  `type` varchar(10) DEFAULT 'HG',
  `is_featured` tinyint(1) DEFAULT '0',
  `is_sale` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `price`, `category`, `image`, `description`, `old_price`, `type`, `is_featured`, `is_sale`, `created_at`) VALUES
(2, 'kamito-ta11-pro-xanh-ngocvang', 1950000.00, 'Kamito', '0019953_kamito-ta11-pro-xanh-ngocvang.png', 'Phiên bản cao cấp.', NULL, 'MG', 1, 0, '2025-12-08 07:08:21'),
(3, 'Giày bóng đá Kamito Assassin TF', 480000.00, 'Kamito', 'thanh-hung-futsal-giay-da-bong-kamito-artista-pro-tf-kmtf240314-do-1_bfd32ee742914fb9aa96a4bd637b0ce3_grande.jpg', 'Phiên Bản nâng cấp ! ', 520000.00, 'MG', 1, 1, '2025-12-08 07:08:21'),
(4, 'Mizuno bản cao cấp ', 1050000.00, 'Mizuno', 'giay-da-bong-asics-calcetto-k-leather-wd-9-tf-1113a048-101-trang-den-1_e4d3f3816d3944968d2e55133b537980_grande.jpg', 'Hàng chính hãng ! ', 1200000.00, 'RG', 1, 1, '2025-12-08 07:08:21'),
(5, 'mizuno-morelia-sala-elite-tf-mau-trangden', 1100000.00, 'Mizuno', '0028343_mizuno-morelia-sala-elite-tf-mau-trangden-q1gb251209.png', 'Phiên bản da pu cho chân bè ! ', 1300000.00, 'MG', 1, 1, '2025-12-08 07:08:21'),
(6, 'giay-da-bong-tre-em-wika-mau-kem', 320000.00, 'wika', '0025437_giay-da-bong-tre-em-wika-th10-mau-kem.png', 'Mẫu giày phổ biến ', 1500000.00, 'HG', 1, 0, '2025-12-08 07:08:21'),
(7, '_giay-da-bong-wika-3-soc-ct3-mau-trangden', 850000.00, 'wika', '0025445_giay-da-bong-wika-3-soc-ct3-mau-trangden.png', 'Giay phổ biến, giá rẻ,phù hợp cho mọi người !', NULL, 'MG', 0, 0, '2025-12-08 07:08:21'),
(8, 'giay-da-bong-wika-qh19-z-vol-mau-xamhong', 2200000.00, 'wika', '0025432_giay-da-bong-wika-qh19-z-vol-mau-xamhong.png', 'Mẫu được ưa thích nhất năm!', NULL, 'MG', 0, 0, '2025-12-08 07:08:21'),
(9, 'nike-zoom-mercurial-vapor-16-academy-tf-do', 250000.00, 'Nike ', '0024627_nike-zoom-mercurial-vapor-16-academy-tf-do-fq8449-800.png', 'Sản phẩm mới ra dành cho những ai chân bè.', NULL, 'SD', 0, 0, '2025-12-08 07:08:21'),
(11, 'Nike-f50-league-tf-hongxanh-12564', 450000.00, 'Nike ', '0023955_adidas-f50-league-tf-hongxanh-if1336.png', 'Sản phậm cao cấp với độ sắc nét cao', 520000.00, 'HG', 0, 1, '2025-12-08 10:37:20'),
(12, 'Nike Air Zoom Mercurial Vapor 16 Pro TF - Màu Đỏ - FQ8687-800', 1250000.00, 'vapor', 'anh_sp_add-01-01-01-04-0373-3-2_716a4c56ffe04c50bd923a0265c3abb5_medium.jpg', 'Nike Mercurial Vapor 16 Pro TF - Giày đá bóng cỏ nhân tạo\r\nChất liệu Flyknit mỏng, nhẹ, thoáng khí giúp làm giày nhẹ và dễ uốn hơn', 1400000.00, 'RG', 0, 1, '2025-12-08 10:50:28'),
(14, 'Nike Tiempo Legend 10 Pro TF ', 1600000.00, 'vapor', '222124126-2-2_902f6fa079c54b8da51170802f1ffbda_medium.jpg', 'Bản giao diện mới của nike vapor', 1800000.00, 'HG', 1, 1, '2025-12-08 11:00:41'),
(15, 'kamito-co-nhan-tao-velocidad-pro-tf-fire-back-kmtf240280-tim-trang', 420000.00, 'kamito', 'g-kamito-co-nhan-tao-velocidad-pro-tf-fire-back-kmtf240280-tim-trang-1_f622a0edca804394a354b4524d8ef411_grande.jpg', 'Giày đá bóng cao cấp nhất cỏ nhân tạo của nhà kamito\r\nUpper FlyTouch Pro hoàn toàn mới, mềm hơn da tự nhiên', 480000.00, 'HG', 1, 1, '2025-12-08 11:47:47');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `userName` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `userName`, `password`, `email`) VALUES
(1, 'admin', '123456', 'admin@gmail.com'),
(2, 'user1', '333666\r\n', 'user1@gmail.com'),
(3, 'lvanh', '123456789', 'tien22111@gmail.com');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

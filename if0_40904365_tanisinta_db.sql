-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql310.infinityfree.com
-- Generation Time: Jan 17, 2026 at 09:13 AM
-- Server version: 11.4.9-MariaDB
-- PHP Version: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_40904365_tanisinta_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `total_price` decimal(12,2) NOT NULL,
  `payment_method` enum('COD','TRANSFER') DEFAULT 'COD',
  `shipping_address` text DEFAULT NULL,
  `status` enum('pending','dikirim','selesai') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `payment_proof` varchar(255) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `product_id`, `quantity`, `total_price`, `payment_method`, `shipping_address`, `status`, `created_at`, `updated_at`, `payment_proof`) VALUES
(1, 4, 1, 1, '30000.00', 'COD', 'shehwhbw', 'selesai', '2026-01-14 15:42:28', '2026-01-14 15:43:14', NULL),
(2, 5, 1, 2, '60000.00', 'COD', 'kompleks pemda,lubeg,padang', 'pending', '2026-01-14 16:00:30', '2026-01-14 16:00:30', NULL),
(3, 5, 2, 1, '58000.00', '', 'kompleks pemda,lubeg,padang', 'pending', '2026-01-16 07:45:15', '2026-01-16 07:45:15', NULL),
(4, 3, 3, 2, '70000.00', 'COD', 'Lubuk Begalung', 'selesai', '2026-01-16 07:53:44', '2026-01-17 10:20:13', NULL),
(5, 3, 11, 1, '20.00', '', 'Lubuk Begalungggg', 'pending', '2026-01-17 10:19:07', '2026-01-17 10:19:07', NULL),
(6, 3, 5, 1, '30000.00', 'TRANSFER', 'Lubuk Begalung', 'dikirim', '2026-01-17 13:57:12', '2026-01-17 13:58:08', '696b954c0226a_1768658252.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `gambar` varchar(255) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `kategori` varchar(50) NOT NULL DEFAULT 'produk',
  `subkategori` varchar(50) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `nama`, `harga`, `gambar`, `deskripsi`, `stok`, `created_at`, `updated_at`, `kategori`, `subkategori`) VALUES
(2, 'Rovral', '58000.00', '6969e867d944a_1768548455.jpeg', 'Rovral 50 WP adalah fungisida berbentuk tepung dengan bahan aktif Iprodion 50% yang berfungsi sebagai fungisida kontak bersifat protektif. Efektif mengendalikan penyakit jamur seperti busuk daun, bercak daun, dan antraknosa pada tanaman bawang, cabai, tomat, kentang, dan mangga. Mudah larut dalam air dan praktis digunakan sesuai dosis anjuran.\r\n\r\n? Berat: 100 gram\r\n? Produsen: FMC\r\n? Ampuh • Praktis • Terpercaya', 8, '2026-01-16 07:27:35', '2026-01-16 07:45:15', 'pestisida', 'fungisida'),
(3, 'Folicur', '35000.00', '6969ec48d9471_1768549448.jpeg', 'Folicur 25 WP Bayer fungisida sistemik dengan bahan aktif Tebuconazole 25%.\r\nEfektif mengendalikan penyakit jamur pada cabai, tomat, bawang, kentang, apel, dan teh.\r\nMudah larut, bekerja dari dalam tanaman, hasil panen lebih optimal.\r\n\r\n? Netto: 50 gram\r\n? Original Bayer', 8, '2026-01-16 07:44:08', '2026-01-16 07:53:44', 'pestisida', 'fungisida'),
(4, 'BETRAS 32 bibit jagung unggul', '105000.00', '6969ef49affc1_1768550217.jpeg', 'Benih Jagung Hibrida BETRAS 32 panen genjah, produksi tinggi, tahan busuk tongkol.\r\nBisa ditanam rapat, janggel kecil, rendemen tinggi, toleran naungan.\r\nCocok untuk hasil panen maksimal.\r\n\r\n? Netto: 1 Kg', 10, '2026-01-16 07:56:57', '2026-01-16 07:56:57', 'bibit', ''),
(5, 'INGROFOL 360 SL', '30000.00', '6969f0b394b75_1768550579.jpeg', 'Ingrofol 360 SL fungisida cair untuk mengendalikan penyakit jamur pada tanaman.\r\nEfektif melindungi tanaman dari serangan penyakit dan membantu menjaga hasil panen tetap optimal.\r\nMudah diaplikasikan sesuai dosis anjuran.\r\n\r\n? Kemasan botol\r\n?? Gunakan sesuai petunjuk label', 9, '2026-01-16 08:02:59', '2026-01-17 13:57:12', 'pestisida', 'fungisida'),
(6, 'Bintang asiA bibit selada', '15000.00', '6969f17f96192_1768550783.jpeg', 'Selada berdaun keriting bergelombang bentuk oval, warna hijau segar, panen 35-40 hst, potensi hasil 10-12 ton/ha, cocok didataran rendah-tinggi', 15, '2026-01-16 08:06:23', '2026-01-16 08:06:23', 'bibit', ''),
(7, 'TAFU SPAYER ELEKTRIK tipe 3', '460000.00', '696b19b2b86eb_1768626610.jpeg', 'TAFU Sprayer Elektrik Tipe 3\r\nKapasitas 16 liter, baterai 12V 8Ah, semprotan kuat & stabil. Praktis tanpa pompa manual, nyaman dipakai, awet, dan bersertifikat SNI. Cocok untuk pertanian & perkebunan.', 5, '2026-01-17 05:10:10', '2026-01-17 05:10:10', 'alat pertanian', ''),
(8, 'KNAPSACK SPRAYER ELEKTRIK', '480000.00', '696b1ab0d56f6_1768626864.jpeg', 'Knapsack Sprayer Elektrik CBA 16 Liter\r\nSprayer elektrik praktis dengan kapasitas 16L, semprotan halus & merata. Menggunakan baterai, ringan dipakai, hemat tenaga, dan bersertifikat SNI. Cocok untuk pertanian, perkebunan, dan penyemprotan harian.', 5, '2026-01-17 05:14:24', '2026-01-17 05:14:24', 'alat pertanian', ''),
(9, 'BB-3G Knapsack Sprayer Bulan Bintang (3 Gallon)', '370000.00', '696b1b09dc4f8_1768626953.jpeg', 'BB-3G Knapsack Sprayer Bulan Bintang (3 Gallon)\r\nSprayer punggung manual dengan tekanan tinggi, semprotan kuat & stabil. Desain kokoh, ekonomis, dan mudah digunakan. Cocok untuk pertanian, kebun, dan penyemprotan hama sehari-hari.', 5, '2026-01-17 05:15:53', '2026-01-17 05:15:53', 'alat pertanian', ''),
(10, 'Hand Sprayer Manual 2 Liter', '50000.00', '696b1b62338fe_1768627042.jpeg', 'Hand Sprayer Manual 2 Liter\r\nSemprotan tangan praktis dengan kapasitas 2L, tekanan bisa diatur, semprotan halus & kuat. Ringan, mudah digunakan, cocok untuk tanaman hias, kebun, dan kebutuhan rumah tangga.', 5, '2026-01-17 05:17:22', '2026-01-17 05:17:22', 'alat pertanian', ''),
(11, 'ABATECH 30 EC – Insektisida (100 ml)', '40000.00', '696b1c22f0b4e_1768627234.jpeg', 'ABATECH 30 EC – Insektisida (100 ml)\r\nInsektisida ampuh berbahan aktif Emamectin Benzoate untuk mengendalikan berbagai hama tanaman. Bekerja cepat, efektif, dan cocok untuk pertanian serta perkebunan. Gunakan sesuai dosis anjuran.', 6, '2026-01-17 05:20:34', '2026-01-17 10:19:07', 'pestisida', 'insektisida');

-- --------------------------------------------------------

--
-- Table structure for table `promo_products`
--

CREATE TABLE `promo_products` (
  `product_id` int(11) NOT NULL,
  `promo_price` decimal(12,2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `promo_products`
--

INSERT INTO `promo_products` (`product_id`, `promo_price`, `is_active`, `created_at`, `updated_at`) VALUES
(11, NULL, 1, '2026-01-17 13:55:27', '2026-01-17 13:55:27');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `no_telp` varchar(15) NOT NULL,
  `email` varchar(100) NOT NULL,
  `alamat` text DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `no_telp`, `email`, `alamat`, `password`, `role`, `created_at`, `updated_at`) VALUES
(1, 'MitraTani', '081234567890', 'admin@tanisinta.com', NULL, 'admin123', 'admin', '2026-01-14 14:03:15', '2026-01-14 14:03:15'),
(2, 'User Demo', '081234567891', 'user@tanisinta.com', NULL, 'user123', 'user', '2026-01-14 14:03:15', '2026-01-14 14:03:15'),
(3, 'robbie', '083869613371', 'vincxpora@gmail.com', 'Lubuk Begalung', 'bob123', 'user', '2026-01-14 15:33:19', '2026-01-14 15:33:19'),
(4, 'ebbe', '048497', 'kevinpradiva23@gmail.com', 'shehwhbw', 'vin', 'user', '2026-01-14 15:42:02', '2026-01-14 15:42:02'),
(5, 'Sinta Sriwahyu', '0895347112967', 'sintasriwahyu71@gmail.com', 'kompleks pemda,lubeg,padang', '12345', 'user', '2026-01-14 15:49:46', '2026-01-14 15:49:46');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_product` (`user_id`,`product_id`),
  ADD KEY `fk_cart_product` (`product_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_orders_user` (`user_id`),
  ADD KEY `fk_orders_product` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `promo_products`
--
ALTER TABLE `promo_products`
  ADD PRIMARY KEY (`product_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

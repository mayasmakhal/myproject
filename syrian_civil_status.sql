-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 31, 2025 at 07:18 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `syrian_civil_status (3)`
--

-- --------------------------------------------------------

--
-- Table structure for table `delivery_locations`
--

CREATE TABLE `delivery_locations` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL,
  `working_hours` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `delivery_locations`
--

INSERT INTO `delivery_locations` (`id`, `name`, `address`, `working_hours`, `phone`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'توصيل عبر البريد', 'توصيل عبر البريد إلى أي مكان', '24 ساعة', '', 0, '2025-08-30 19:45:20', '2025-08-31 17:15:32'),
(2, 'مركز القنصلية', 'برلين', '8 صباحاً- 4', '998844', 1, '2025-08-30 19:46:11', '2025-08-31 17:15:26');

-- --------------------------------------------------------

--
-- Table structure for table `payment_methods`
--

CREATE TABLE `payment_methods` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_methods`
--

INSERT INTO `payment_methods` (`id`, `name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'نقدي', 'الدفع نقداً عند استلام المعاملة', 1, '2025-08-30 19:37:23', '2025-08-30 19:37:23'),
(2, 'تحويل بنكي', 'الدفع عبر تحويل البنكي', 1, '2025-08-30 19:38:39', '2025-08-30 19:38:39');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `required_docs` varchar(255) NOT NULL,
  `fee` varchar(255) DEFAULT NULL,
  `processing_time` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `title`, `category`, `description`, `required_docs`, `fee`, `processing_time`, `created_at`, `updated_at`) VALUES
(1, 'جواز السفر', 'معاملات أخرى', 'إصدار جواز السفر', 'نسخة أصلية – غير منتهية الصلاحية - من كافة الوثائق التي تم طلبها عند تقديم المعاملة على الموقع الالكتروني.‏\r\n‏• جواز السفر القديم في حال وجوده.‏\r\n‏• صورة عن ضبط فقدان الهوية، في حال كانت الهوية مفقودة.‏\r\n‏• بالنسبة لمن هم دون الـ 18 عام، وثيقة تثبت الوصاي', '200', '5 أيام', '2025-08-30 19:41:14', '2025-08-31 15:53:42'),
(2, 'البطاقة الأسرية(دفتر العائلة)', 'وثائق الهوية', 'الحصول على البطاقة الأسرية', 'البطاقة الشخصية أو ما يثبت الشخصية وصورة عنها.‏\r\nصورة شخصية ملونة للزوج )صورة الزوجة أمر اختياري.‏\r\nطوابع ورسم مقداره 2,000 ليرة سورية عند الحصول على البطاقة الأسرية لأول مرة.‏\r\nتقدم الوثائق المذكورة أعلاه إلى أمانة السجل المدني المختصة.‏\r\n', '100', '3 أيام عمل', '2025-08-30 19:44:22', '2025-08-31 15:52:02'),
(3, 'خلاصة السجل العدلي', 'معاملات أخرى', 'الحصول على خلاصة السجل العدلي', '‏1) معلومات صاحب العلاقة المطلوب اخراج البيانات باسمه :‏\r\nالاسم-الكنية-الأب-الأم-مكان الولادة-عام الولادة-رقم القيد-مكان القيد-الرقم الوطني-الجنس-المحافظة التي يتبع لها القيد-العنوان.‏\r\n‏2) تحديد مكان استلام الخدمة.‏\r\n', '100', '2 يوم عمل', '2025-08-31 15:54:46', '2025-08-31 15:54:46'),
(4, 'الوفاة', 'معاملات أخرى', 'بيان وفاة-السجل المدني', '‏1) معلومات المتوفي: (الرقم الوطني – الاسم – الكنية - اسم الأب - اسم الأم - مكان الولادة - عام الولادة - المحافظة التي يتبع ‏لها القيد).‏\r\n‏2) تحديد مكان استلام الخدمة‏\r\n', '20', '4 أيام عمل', '2025-08-31 15:55:52', '2025-08-31 16:16:34'),
(5, 'طلاق', 'المعاملات الأسرية', 'الحصول على طلاق', 'صاحب العلاقة المطلوب اخراج الوثيقة باسمه هو :‏\r\n‏(نفس صاحب الحساب - أب مقدم الطلب –أم مقدم الطلب – ابن/ة مقدم الطلب – زوج/ة مقدم الطلب – أخ/ت مقدم الطلب).‏\r\na‏) الجنسية (سوري أو فلسطيني سوري) ‏b‏) (الاسم -النسبة -اسم الأب-اسم الأم- تاريخ الولادة ).‏\r\nc‏) ', '10', '3 أيام عمل', '2025-08-31 15:57:36', '2025-08-31 16:16:28'),
(6, 'عقد زواج', 'المعاملات الأسرية', 'توثيق عقد زواج', '‏1) معلومات صاحب العلاقة المطلوب البيان باسمه:‏\r\na‏) (الرقم الوطني – الاسم – الكنية - اسم الأب - اسم الأم - مكان الولادة - عام الولادة - المحافظة التي يتبع لها القيد).‏\r\nb‏) اسم الزوج/ة (الطرف الثاني) – الكنية للزوج/ة (الطرف الثاني).‏\r\n‏2) تحديد مكان استل', ' 10', '2 يوم عمل', '2025-08-31 15:58:37', '2025-08-31 16:16:21'),
(7, 'توثيق ولادة', 'المعاملات الأسرية', 'الولادة الواقعة داخل أراضي الجمهورية العربية السورية', 'الحصول على وثيقة إخبار عن الولادة من المستشفى التي تمت فيها واقعة الولادة.‏\r\nالحصول على شهادة ولادة من المختار و/أو الجهة المختصة في البلد الذي وقعت فيه الولادة.‏\r\nتُقدَّم الأوراق أعلاه من جانب الأب أو الأم أو أحد أقارب المولود/ة البالغين في غضون ثلاثة أش', '20', '3 أيام عمل', '2025-08-31 16:01:28', '2025-08-31 16:16:13');

-- --------------------------------------------------------

--
-- Table structure for table `transaction_requests`
--

CREATE TABLE `transaction_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `transaction_id` int(11) NOT NULL,
  `payment_method_id` int(11) NOT NULL,
  `delivery_location_id` int(11) NOT NULL,
  `payment_status` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transaction_requests`
--

INSERT INTO `transaction_requests` (`id`, `user_id`, `employee_id`, `transaction_id`, `payment_method_id`, `delivery_location_id`, `payment_status`, `notes`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 6, 2, 2, 1, NULL, '', 'approved', '2025-08-30 20:21:59', '2025-08-30 20:33:24'),
(3, 2, 6, 2, 1, 2, NULL, '', 'pending', '2025-08-30 20:46:12', '2025-08-31 17:04:44'),
(4, 2, 6, 1, 1, 1, NULL, '', 'approved', '2025-08-30 21:04:30', '2025-08-31 17:04:39'),
(5, 2, 6, 3, 1, 1, NULL, '', 'approved', '2025-08-31 16:19:49', '2025-08-31 16:20:16');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `lastname` varchar(255) NOT NULL,
  `national_id` varchar(255) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `role` enum('admin','employee','user') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `phone` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password`, `first_name`, `lastname`, `national_id`, `birth_date`, `role`, `created_at`, `phone`) VALUES
(2, 'mayas@gmail.com', '$2y$10$rkSSA4BfeLMGwZGYTVfFn.Dk3ABXlJUdhFgTXkhGe0qedG4vu53Ye', 'mayas', 'nakhall', '01020232587', '1996-01-29', 'user', '2025-08-29 17:15:04', '0695522222'),
(3, 'admin@gmail.com', '$2y$10$eDQ9uKXA.M0auTD4whXpvO7ytDIsleA3RmPVovrYVGh3Tr/MnhVqe', 'المدير', 'العام', NULL, NULL, 'admin', '2025-08-29 18:56:40', NULL),
(6, 'marya@gmail.com', '$2y$10$ArzhYR4NT5AtSmP8xdJ9N.DcXUzHzVmxHgrLPx1/a0FDTOyelgYXa', 'marya', 'shehade', NULL, NULL, 'employee', '2025-08-29 21:07:34', NULL),
(7, 'malak@gmail.com', '$2y$10$0egDMQ/Mocf9saOZU.yYoej4UbSGinhOfpGl6PY0Hx41QFM28.khy', 'malak', 'khaled', '010201241285', '1995-02-28', 'user', '2025-08-31 16:49:56', '+9620966587412');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `delivery_locations`
--
ALTER TABLE `delivery_locations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `transaction_requests`
--
ALTER TABLE `transaction_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `employee_id` (`employee_id`),
  ADD KEY `transaction_id` (`transaction_id`),
  ADD KEY `payment_method_id` (`payment_method_id`),
  ADD KEY `delivery_location_id` (`delivery_location_id`);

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
-- AUTO_INCREMENT for table `delivery_locations`
--
ALTER TABLE `delivery_locations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payment_methods`
--
ALTER TABLE `payment_methods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `transaction_requests`
--
ALTER TABLE `transaction_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `transaction_requests`
--
ALTER TABLE `transaction_requests`
  ADD CONSTRAINT `fk_delivery_location_id` FOREIGN KEY (`delivery_location_id`) REFERENCES `delivery_locations` (`id`),
  ADD CONSTRAINT `fk_employee_id` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_payment_method_id` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id`),
  ADD CONSTRAINT `fk_transaction_id` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

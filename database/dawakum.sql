-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 21 مايو 2026 الساعة 19:52
-- إصدار الخادم: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `dawakum`
--

-- --------------------------------------------------------

--
-- بنية الجدول `ai_messages`
--

CREATE TABLE `ai_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `session_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `role` enum('user','assistant') NOT NULL,
  `content` text NOT NULL,
  `tokens_used` int(10) UNSIGNED DEFAULT 0,
  `model_used` varchar(80) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `ai_sessions`
--

CREATE TABLE `ai_sessions` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) DEFAULT 'New Conversation',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `favorites`
--

CREATE TABLE `favorites` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `pharmacy_id` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `favorites`
--

INSERT INTO `favorites` (`id`, `user_id`, `pharmacy_id`, `created_at`) VALUES
(1, 2, 1, '2026-05-21 14:59:57'),
(2, 2, 7, '2026-05-21 14:59:57'),
(3, 2, 5, '2026-05-21 14:59:57');

-- --------------------------------------------------------

--
-- بنية الجدول `health_articles`
--

CREATE TABLE `health_articles` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(300) NOT NULL,
  `slug` varchar(320) NOT NULL,
  `category` enum('mental','physical','nutrition','general') NOT NULL DEFAULT 'general',
  `summary` varchar(500) DEFAULT NULL,
  `content` longtext NOT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `author` varchar(120) DEFAULT 'Dawakum Editorial',
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `read_time` tinyint(3) UNSIGNED DEFAULT 5,
  `views` int(10) UNSIGNED DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `health_articles`
--

INSERT INTO `health_articles` (`id`, `title`, `slug`, `category`, `summary`, `content`, `image_url`, `author`, `is_published`, `read_time`, `views`, `created_at`, `updated_at`) VALUES
(1, 'Understanding Blood Pressure', 'understanding-blood-pressure', 'physical', 'A complete guide to understanding systolic and diastolic readings.', '<p>Blood pressure is measured in millimeters of mercury (mmHg) and is expressed as two numbers...</p>', NULL, 'Dawakum Editorial', 1, 4, 0, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(2, 'Managing Anxiety Daily', 'managing-anxiety-daily', 'mental', 'Practical evidence-based strategies to manage everyday anxiety.', '<p>Anxiety disorders affect millions globally. With the right tools you can regain control...</p>', NULL, 'Dawakum Editorial', 1, 6, 0, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(3, 'The Mediterranean Diet', 'mediterranean-diet', 'nutrition', 'How the Mediterranean diet reduces cardiovascular risk.', '<p>Rich in fruits, vegetables, whole grains, and olive oil, this diet is backed by decades of research...</p>', NULL, 'Dawakum Editorial', 1, 5, 0, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(4, 'Sleep Hygiene Basics', 'sleep-hygiene-basics', 'mental', 'Improve your sleep quality with these evidence-based habits.', '<p>Quality sleep is foundational to both mental and physical health...</p>', NULL, 'Dawakum Editorial', 1, 3, 0, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(5, 'Diabetes Prevention', 'diabetes-prevention', 'physical', 'Lifestyle changes that dramatically reduce your risk of Type 2 diabetes.', '<p>Type 2 diabetes is largely preventable through diet, exercise, and weight management...</p>', NULL, 'Dawakum Editorial', 1, 7, 0, '2026-05-21 14:59:57', '2026-05-21 14:59:57');

-- --------------------------------------------------------

--
-- بنية الجدول `health_records`
--

CREATE TABLE `health_records` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `record_date` date NOT NULL,
  `weight_kg` decimal(5,2) DEFAULT NULL,
  `height_cm` decimal(5,1) DEFAULT NULL,
  `bmi` decimal(4,2) DEFAULT NULL,
  `systolic_bp` smallint(6) DEFAULT NULL,
  `diastolic_bp` smallint(6) DEFAULT NULL,
  `heart_rate` smallint(6) DEFAULT NULL,
  `blood_sugar` decimal(5,1) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `health_records`
--

INSERT INTO `health_records` (`id`, `user_id`, `record_date`, `weight_kg`, `height_cm`, `bmi`, `systolic_bp`, `diastolic_bp`, `heart_rate`, `blood_sugar`, `notes`, `created_at`) VALUES
(1, 2, '2026-05-15', 78.50, 175.0, 25.60, 120, 80, 72, NULL, NULL, '2026-05-21 14:59:57'),
(2, 2, '2026-05-16', 78.20, 175.0, 25.50, 118, 78, 70, NULL, NULL, '2026-05-21 14:59:57'),
(3, 2, '2026-05-17', 77.90, 175.0, 25.40, 122, 82, 74, NULL, NULL, '2026-05-21 14:59:57'),
(4, 2, '2026-05-18', 77.60, 175.0, 25.30, 119, 79, 71, NULL, NULL, '2026-05-21 14:59:57'),
(5, 2, '2026-05-19', 77.40, 175.0, 25.30, 121, 81, 73, NULL, NULL, '2026-05-21 14:59:57'),
(6, 2, '2026-05-20', 77.00, 175.0, 25.20, 117, 77, 69, NULL, NULL, '2026-05-21 14:59:57'),
(7, 2, '2026-05-21', 76.80, 175.0, 25.10, 118, 78, 70, NULL, NULL, '2026-05-21 14:59:57');

-- --------------------------------------------------------

--
-- بنية الجدول `medicines`
--

CREATE TABLE `medicines` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) NOT NULL,
  `generic_name` varchar(200) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `requires_rx` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `usage_instructions` text DEFAULT NULL,
  `warnings` text DEFAULT NULL,
  `pharmacy_count` int(11) DEFAULT 0,
  `price` decimal(10,2) DEFAULT NULL,
  `dosage` varchar(100) DEFAULT NULL,
  `pill_image` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `medicines`
--

INSERT INTO `medicines` (`id`, `name`, `generic_name`, `category`, `description`, `requires_rx`, `created_at`, `usage_instructions`, `warnings`, `pharmacy_count`, `price`, `dosage`, `pill_image`, `image`) VALUES
(1, 'Panadol', 'Paracetamol', 'Analgesic', 'Used to relieve pain and reduce fever.', 0, '2026-05-21 14:59:57', 'Take after meals every 6-8 hours as needed.', 'Do not exceed the recommended dose.', 0, 1.50, '500mg', 'panadol.png', 'panadol.png'),
(2, 'Amoxicillin', 'Amoxicillin', 'Antibiotic', 'Broad-spectrum antibiotic.', 1, '2026-05-21 14:59:57', 'Take every 8 hours.', 'May cause stomach upset.', 0, 3.50, '500mg', 'Amoxicillin.png', 'Amoxicillin.png'),
(3, 'Vitamin C', 'Ascorbic Acid', 'Supplement', 'Vitamin supplement supporting immunity.', 0, '2026-05-21 14:59:57', 'Take after meals.', 'Do not exceed recommended dose.', 0, 3.00, '1000mg', 'vitamin_c.png', 'vitamin_c.png'),
(4, 'Ibuprofen', 'Ibuprofen', 'NSAID', 'NSAID used to reduce pain and inflammation.', 0, '2026-05-21 14:59:57', 'Take after food.', 'May irritate the stomach.', 0, 2.75, '400mg', 'Ibuprofen.png', 'Ibuprofen.png'),
(5, 'Omeprazole', 'Omeprazole', 'GI', 'Reduces stomach acid and is used for heartburn, reflux, and stomach ulcers.', 0, '2026-05-21 14:59:57', 'Usually taken before food, preferably in the morning.', 'Long-term use should be monitored by a doctor.', 0, 4.00, '20mg capsules', 'omeprazole.png', 'omeprazole.png'),
(6, 'Metformin', 'Metformin HCl', 'Diabetes', 'A diabetes medicine used to help control blood sugar levels in type 2 diabetes.', 1, '2026-05-21 14:59:57', 'Take with meals to reduce stomach upset.', 'Tell your doctor if you have kidney problems. Monitor blood sugar regularly.', 0, 3.25, '500mg / 850mg tablets', 'Metformin.png', 'Metformin.png'),
(7, 'Cetirizine', 'Cetirizine', 'Antihistamine', 'Antihistamine for allergy symptoms.', 0, '2026-05-21 14:59:57', 'Take once daily.', 'May cause drowsiness.', 0, 2.25, '10mg', 'cetirizine.png', 'cetirizine.png'),
(8, 'Atorvastatin', 'Atorvastatin Calcium', 'Cholesterol', 'Used to lower cholesterol and reduce the risk of heart-related problems.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 6.00, 'As directed', 'Atorvastatin.png', 'Atorvastatin.png'),
(9, 'Azithromycin', 'Azithromycin', 'Antibiotic', 'Antibiotic used for bacterial infections.', 1, '2026-05-21 14:59:57', 'Take as prescribed.', 'Complete full course.', 0, 5.00, '500mg', 'Azithromycin.png', 'Azithromycin.png'),
(10, 'Aspirin', 'Acetylsalicylic Acid', 'Analgesic', 'Used to reduce pain and blood clot risk.', 0, '2026-05-21 14:59:57', 'Take after food.', 'Avoid if allergic to aspirin.', 0, 1.80, '81mg', 'Aspirin.png', 'Aspirin.png'),
(11, 'Lisinopril', 'Lisinopril', 'Antihypertensive', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'lisinopril.png', 'lisinopril.png'),
(12, 'Metoprolol', 'Metoprolol Tartrate', 'Cardiac', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'metoprolol.png', 'metoprolol.png'),
(13, 'Amlodipine', 'Amlodipine Besylate', 'Antihypertensive', 'A medicine used to treat high blood pressure and chest pain.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.75, 'As directed', 'amlodipine.png', 'amlodipine.png'),
(14, 'Warfarin', 'Warfarin Sodium', 'Anticoagulant', 'Blood thinner used to prevent clots.', 1, '2026-05-21 14:59:57', 'Take exactly as directed.', 'Requires regular blood tests.', 0, 4.25, '5mg', 'warfarin.png', 'warfarin.png'),
(15, 'Levothyroxine', 'Levothyroxine Sodium', 'Thyroid', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'levothyroxine.png', 'levothyroxine.png'),
(16, 'Fluoxetine', 'Fluoxetine HCl', 'Antidepressant', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'Fluoxetine.png', 'Fluoxetine.png'),
(17, 'Sertraline', 'Sertraline HCl', 'Antidepressant', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'sertraline.png', 'sertraline.png'),
(18, 'Pantoprazole', 'Pantoprazole Sodium', 'GI', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'pantoprazole.png', 'pantoprazole.png'),
(19, 'Prednisone', 'Prednisone', 'Corticosteroid', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'prednisone.png', 'prednisone.png'),
(20, 'Albuterol', 'Salbutamol', 'Bronchodilator', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'Albuterol.png', 'Albuterol.png'),
(21, 'Furosemide', 'Furosemide', 'Diuretic', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'furosemide.png', 'furosemide.png'),
(22, 'Gabapentin', 'Gabapentin', 'Anticonvulsant', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'gabapentin.png', 'gabapentin.png'),
(23, 'Tramadol', 'Tramadol HCl', 'Opioid Analgesic', 'Strong pain reliever for severe pain.', 1, '2026-05-21 14:59:57', 'Use only when prescribed.', 'May cause dependence.', 0, 5.50, '50mg', 'tramadol.png', 'tramadol.png'),
(24, 'Diclofenac', 'Diclofenac Sodium', 'NSAID', 'Used as prescribed by your doctor or pharmacist.', 0, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'diclofenac.png', 'diclofenac.png'),
(25, 'Clopidogrel', 'Clopidogrel Bisulfate', 'Antiplatelet', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'clopidogrel.png', 'clopidogrel.png'),
(26, 'Hydrochlorothiazide', 'HCTZ', 'Diuretic', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'hydrochlorothiazide.png', 'hydrochlorothiazide.png'),
(27, 'Insulin Glargine', 'Insulin Glargine', 'Diabetes', 'A long-acting insulin used to control blood sugar in diabetes.', 1, '2026-05-21 14:59:57', 'Inject exactly as prescribed by the doctor.', 'Low blood sugar may occur. Keep a fast sugar source nearby.', 0, 18.00, 'Injection pen', 'insulin_glargine.png', 'insulin_glargine.png'),
(28, 'Dexamethasone', 'Dexamethasone', 'Corticosteroid', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'Dexamethasone.png', 'Dexamethasone.png'),
(29, 'Ranitidine', 'Ranitidine HCl', 'GI', 'Used as prescribed by your doctor or pharmacist.', 0, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'ranitidine.png', 'ranitidine.png'),
(30, 'Clarithromycin', 'Clarithromycin', 'Antibiotic', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'Clarithromycin.png', 'Clarithromycin.png'),
(31, 'Levofloxacin', 'Levofloxacin', 'Antibiotic', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'levofloxacin.png', 'levofloxacin.png'),
(32, 'Metronidazole', 'Metronidazole', 'Antibiotic', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'metronidazole.png', 'metronidazole.png'),
(33, 'Spironolactone', 'Spironolactone', 'Diuretic', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'spironolactone.png', 'spironolactone.png'),
(34, 'Bisoprolol', 'Bisoprolol Fumarate', 'Cardiac', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'bisoprolol.png', 'bisoprolol.png'),
(35, 'Lansoprazole', 'Lansoprazole', 'GI', 'Used as prescribed by your doctor or pharmacist.', 0, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'lansoprazole.png', 'lansoprazole.png'),
(36, 'Rosuvastatin', 'Rosuvastatin Calcium', 'Cholesterol', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'rosuvastatin.png', 'rosuvastatin.png'),
(37, 'Empagliflozin', 'Empagliflozin', 'Diabetes', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'empagliflozin.png', 'empagliflozin.png'),
(38, 'Sitagliptin', 'Sitagliptin Phosphate', 'Diabetes', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'Sitagliptin.png', 'Sitagliptin.png'),
(39, 'Pregabalin', 'Pregabalin', 'Anticonvulsant', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'pregabalin.png', 'pregabalin.png'),
(40, 'Loratadine', 'Loratadine', 'Antihistamine', 'A non-drowsy antihistamine used to relieve allergy symptoms.', 0, '2026-05-21 14:59:57', 'Take once daily with or without food.', 'Consult a doctor if you have liver disease.', 0, 2.50, '10mg tablets', 'Loratadine.png', 'Loratadine.png'),
(41, 'Montelukast', 'Montelukast Sodium', 'Asthma', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'montelukast.png', 'montelukast.png'),
(42, 'Hydroxyzine', 'Hydroxyzine HCl', 'Antihistamine', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'Hydroxyzine.png', 'Hydroxyzine.png'),
(43, 'Doxycycline', 'Doxycycline Hyclate', 'Antibiotic', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'Doxycycline.png', 'Doxycycline.png'),
(44, 'Cefuroxime', 'Cefuroxime Axetil', 'Antibiotic', 'Used as prescribed by your doctor or pharmacist.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'Cefuroxime.png', 'Cefuroxime.png'),
(45, 'Codeine Phosphate', 'Codeine Phosphate', 'Opioid Analgesic', 'A prescription opioid medicine used for pain relief or cough in selected cases.', 1, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'May cause dependence and breathing problems. Use only by prescription.', 0, 5.00, 'As directed', 'Codeine_Phosphate.png', 'Codeine_Phosphate.png'),
(46, 'Zinc Supplement', 'Zinc Gluconate', 'Supplement', 'Used as prescribed by your doctor or pharmacist.', 0, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'zinc.png', 'zinc.png'),
(47, 'Magnesium Citrate', 'Magnesium Citrate', 'Supplement', 'Used as prescribed by your doctor or pharmacist.', 0, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'magnesium.png', 'magnesium.png'),
(48, 'Vitamin D3', 'Cholecalciferol', 'Supplement', 'A supplement used to support bone health and treat or prevent vitamin D deficiency.', 0, '2026-05-21 14:59:57', 'Take as directed, preferably with a meal containing fat.', 'Do not take high doses without medical advice.', 0, 4.50, '1000 IU / 5000 IU', 'vitamin_d3.png', 'vitamin_d3.png'),
(49, 'Paracetamol 650mg', 'Paracetamol', 'Analgesic', 'A higher-strength paracetamol tablet used to reduce fever and relieve mild to moderate pain.', 0, '2026-05-21 14:59:57', 'Take only as directed. Avoid using with other paracetamol-containing products.', 'Do not combine with other paracetamol products. Liver damage may occur with overdose.', 0, 2.00, '650mg tablets', 'Paracetamol 650mg.png', 'Paracetamol 650mg.png'),
(50, 'Calcium Carbonate', 'Calcium Carbonate', 'Supplement', 'Used as prescribed by your doctor or pharmacist.', 0, '2026-05-21 14:59:57', 'Use exactly as directed by your doctor or pharmacist.', 'Read the leaflet carefully. Keep out of reach of children.', 0, 3.00, 'As directed', 'Calcium_Carbonate.png', 'Calcium_Carbonate.png');

-- --------------------------------------------------------

--
-- بنية الجدول `mental_checkins`
--

CREATE TABLE `mental_checkins` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `mood_score` tinyint(3) UNSIGNED NOT NULL COMMENT '1-10 scale',
  `anxiety` tinyint(3) UNSIGNED DEFAULT NULL COMMENT '1-10',
  `sleep_hours` decimal(3,1) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `checkin_date` date NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `mental_checkins`
--

INSERT INTO `mental_checkins` (`id`, `user_id`, `mood_score`, `anxiety`, `sleep_hours`, `notes`, `checkin_date`, `created_at`) VALUES
(1, 2, 7, 3, 7.5, NULL, '2026-05-15', '2026-05-21 14:59:57'),
(2, 2, 6, 4, 6.0, NULL, '2026-05-16', '2026-05-21 14:59:57'),
(3, 2, 8, 2, 8.0, NULL, '2026-05-17', '2026-05-21 14:59:57'),
(4, 2, 7, 3, 7.0, NULL, '2026-05-18', '2026-05-21 14:59:57'),
(5, 2, 9, 2, 8.5, NULL, '2026-05-19', '2026-05-21 14:59:57'),
(6, 2, 8, 2, 7.5, NULL, '2026-05-20', '2026-05-21 14:59:57'),
(7, 2, 8, 3, 8.0, NULL, '2026-05-21', '2026-05-21 14:59:57');

-- --------------------------------------------------------

--
-- بنية الجدول `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(180) NOT NULL,
  `token` varchar(128) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `pharmacies`
--

CREATE TABLE `pharmacies` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) NOT NULL,
  `address` varchar(400) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `open_time` time DEFAULT NULL,
  `close_time` time DEFAULT NULL,
  `rating` decimal(3,2) DEFAULT 0.00,
  `rating_count` int(10) UNSIGNED DEFAULT 0,
  `is_open_24h` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `image_url` varchar(500) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `pharmacies`
--

INSERT INTO `pharmacies` (`id`, `name`, `address`, `phone`, `latitude`, `longitude`, `open_time`, `close_time`, `rating`, `rating_count`, `is_open_24h`, `is_active`, `image_url`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Al-Rashid Pharmacy', 'King Hussein Street, Ma\'an', '+962 3 213 1001', 30.2021000, 35.7349000, '08:00:00', '22:00:00', 4.80, 142, 0, 1, NULL, NULL, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(2, 'Al-Shifa Pharmacy', 'Al-Quwaysimeh, Ma\'an', '+962 3 213 2002', 30.1998000, 35.7371000, '07:30:00', '23:00:00', 4.60, 98, 0, 1, NULL, NULL, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(3, 'Al-Amal Pharmacy', 'Al-Manshiyya, Ma\'an', '+962 3 213 3003', 30.2044000, 35.7320000, '08:00:00', '21:00:00', 4.50, 76, 0, 1, NULL, NULL, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(4, 'Al-Huda Pharmacy', 'Al-Hasimiyyin, Ma\'an', '+962 3 213 4004', 30.2010000, 35.7400000, '09:00:00', '20:00:00', 4.30, 54, 0, 1, NULL, NULL, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(5, 'Al-Noor Pharmacy', 'Al-Bayadha, Ma\'an', '+962 3 213 5005', 30.2055000, 35.7290000, '08:00:00', '23:59:00', 4.70, 115, 0, 1, NULL, NULL, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(6, 'Al-Salam Pharmacy', 'Al-Nabawiyya, Ma\'an', '+962 3 213 6006', 30.1980000, 35.7330000, '07:00:00', '22:00:00', 4.40, 63, 0, 1, NULL, NULL, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(7, 'Ibn Sina Pharmacy', 'University Road, Ma\'an', '+962 3 213 7007', 30.2030000, 35.7280000, '08:00:00', '23:00:00', 4.90, 203, 0, 1, NULL, NULL, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(8, 'Al-Hayat Pharmacy', 'Al-Zahraa, Ma\'an', '+962 3 213 8008', 30.1970000, 35.7360000, '08:30:00', '21:30:00', 4.20, 41, 0, 1, NULL, NULL, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(9, 'Al-Rahma Pharmacy', 'Old City Center, Ma\'an', '+962 3 213 9009', 30.2060000, 35.7410000, '07:00:00', '23:30:00', 4.60, 88, 0, 1, NULL, NULL, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(10, 'Al-Shifaa Al-Jadid Pharmacy', 'Al-Matar Road, Ma\'an', '+962 3 213 1010', 30.1990000, 35.7295000, '08:00:00', '22:00:00', 4.50, 72, 0, 1, NULL, NULL, '2026-05-21 14:59:57', '2026-05-21 14:59:57');

-- --------------------------------------------------------

--
-- بنية الجدول `pharmacy_medicines`
--

CREATE TABLE `pharmacy_medicines` (
  `pharmacy_id` int(10) UNSIGNED NOT NULL,
  `medicine_id` int(10) UNSIGNED NOT NULL,
  `in_stock` tinyint(1) NOT NULL DEFAULT 1,
  `price` decimal(8,3) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `pharmacy_medicines`
--

INSERT INTO `pharmacy_medicines` (`pharmacy_id`, `medicine_id`, `in_stock`, `price`, `updated_at`) VALUES
(1, 1, 1, NULL, '2026-05-21 14:59:57'),
(1, 2, 1, NULL, '2026-05-21 14:59:57'),
(1, 3, 1, NULL, '2026-05-21 14:59:57'),
(1, 4, 1, NULL, '2026-05-21 14:59:57'),
(1, 5, 1, NULL, '2026-05-21 14:59:57'),
(1, 10, 1, NULL, '2026-05-21 14:59:57'),
(1, 15, 1, NULL, '2026-05-21 14:59:57'),
(1, 20, 1, NULL, '2026-05-21 14:59:57'),
(1, 42, 1, NULL, '2026-05-21 14:59:57'),
(1, 50, 1, NULL, '2026-05-21 14:59:57'),
(2, 1, 1, NULL, '2026-05-21 14:59:57'),
(2, 2, 1, NULL, '2026-05-21 14:59:57'),
(2, 6, 1, NULL, '2026-05-21 14:59:57'),
(2, 7, 1, NULL, '2026-05-21 14:59:57'),
(2, 12, 1, NULL, '2026-05-21 14:59:57'),
(2, 17, 1, NULL, '2026-05-21 14:59:57'),
(2, 30, 1, NULL, '2026-05-21 14:59:57'),
(2, 40, 1, NULL, '2026-05-21 14:59:57'),
(2, 49, 1, NULL, '2026-05-21 14:59:57'),
(3, 3, 1, NULL, '2026-05-21 14:59:57'),
(3, 4, 1, NULL, '2026-05-21 14:59:57'),
(3, 5, 1, NULL, '2026-05-21 14:59:57'),
(3, 8, 1, NULL, '2026-05-21 14:59:57'),
(3, 9, 1, NULL, '2026-05-21 14:59:57'),
(3, 11, 1, NULL, '2026-05-21 14:59:57'),
(3, 25, 1, NULL, '2026-05-21 14:59:57'),
(3, 33, 1, NULL, '2026-05-21 14:59:57'),
(3, 48, 1, NULL, '2026-05-21 14:59:57'),
(4, 1, 1, NULL, '2026-05-21 14:59:57'),
(4, 10, 1, NULL, '2026-05-21 14:59:57'),
(4, 13, 1, NULL, '2026-05-21 14:59:57'),
(4, 14, 1, NULL, '2026-05-21 14:59:57'),
(4, 19, 1, NULL, '2026-05-21 14:59:57'),
(4, 21, 1, NULL, '2026-05-21 14:59:57'),
(4, 31, 1, NULL, '2026-05-21 14:59:57'),
(4, 44, 1, NULL, '2026-05-21 14:59:57'),
(5, 2, 1, NULL, '2026-05-21 14:59:57'),
(5, 6, 1, NULL, '2026-05-21 14:59:57'),
(5, 15, 1, NULL, '2026-05-21 14:59:57'),
(5, 16, 1, NULL, '2026-05-21 14:59:57'),
(5, 22, 1, NULL, '2026-05-21 14:59:57'),
(5, 28, 1, NULL, '2026-05-21 14:59:57'),
(5, 35, 1, NULL, '2026-05-21 14:59:57'),
(5, 38, 1, NULL, '2026-05-21 14:59:57'),
(5, 39, 1, NULL, '2026-05-21 14:59:57'),
(6, 4, 1, NULL, '2026-05-21 14:59:57'),
(6, 7, 1, NULL, '2026-05-21 14:59:57'),
(6, 8, 1, NULL, '2026-05-21 14:59:57'),
(6, 23, 1, NULL, '2026-05-21 14:59:57'),
(6, 24, 1, NULL, '2026-05-21 14:59:57'),
(6, 32, 1, NULL, '2026-05-21 14:59:57'),
(6, 41, 1, NULL, '2026-05-21 14:59:57'),
(6, 47, 1, NULL, '2026-05-21 14:59:57'),
(7, 1, 1, NULL, '2026-05-21 14:59:57'),
(7, 2, 1, NULL, '2026-05-21 14:59:57'),
(7, 3, 1, NULL, '2026-05-21 14:59:57'),
(7, 5, 1, NULL, '2026-05-21 14:59:57'),
(7, 6, 1, NULL, '2026-05-21 14:59:57'),
(7, 9, 1, NULL, '2026-05-21 14:59:57'),
(7, 10, 1, NULL, '2026-05-21 14:59:57'),
(7, 17, 1, NULL, '2026-05-21 14:59:57'),
(7, 18, 1, NULL, '2026-05-21 14:59:57'),
(7, 36, 1, NULL, '2026-05-21 14:59:57'),
(7, 37, 1, NULL, '2026-05-21 14:59:57'),
(7, 50, 1, NULL, '2026-05-21 14:59:57'),
(8, 3, 1, NULL, '2026-05-21 14:59:57'),
(8, 11, 1, NULL, '2026-05-21 14:59:57'),
(8, 20, 1, NULL, '2026-05-21 14:59:57'),
(8, 25, 1, NULL, '2026-05-21 14:59:57'),
(8, 26, 1, NULL, '2026-05-21 14:59:57'),
(8, 29, 1, NULL, '2026-05-21 14:59:57'),
(8, 34, 1, NULL, '2026-05-21 14:59:57'),
(8, 43, 1, NULL, '2026-05-21 14:59:57'),
(8, 46, 1, NULL, '2026-05-21 14:59:57'),
(9, 1, 1, NULL, '2026-05-21 14:59:57'),
(9, 4, 1, NULL, '2026-05-21 14:59:57'),
(9, 7, 1, NULL, '2026-05-21 14:59:57'),
(9, 10, 1, NULL, '2026-05-21 14:59:57'),
(9, 12, 1, NULL, '2026-05-21 14:59:57'),
(9, 19, 1, NULL, '2026-05-21 14:59:57'),
(9, 27, 1, NULL, '2026-05-21 14:59:57'),
(9, 40, 1, NULL, '2026-05-21 14:59:57'),
(9, 45, 1, NULL, '2026-05-21 14:59:57'),
(9, 49, 1, NULL, '2026-05-21 14:59:57'),
(10, 2, 1, NULL, '2026-05-21 14:59:57'),
(10, 5, 1, NULL, '2026-05-21 14:59:57'),
(10, 8, 1, NULL, '2026-05-21 14:59:57'),
(10, 13, 1, NULL, '2026-05-21 14:59:57'),
(10, 16, 1, NULL, '2026-05-21 14:59:57'),
(10, 21, 1, NULL, '2026-05-21 14:59:57'),
(10, 30, 1, NULL, '2026-05-21 14:59:57'),
(10, 38, 1, NULL, '2026-05-21 14:59:57'),
(10, 42, 1, NULL, '2026-05-21 14:59:57'),
(10, 48, 1, NULL, '2026-05-21 14:59:57');

-- --------------------------------------------------------

--
-- بنية الجدول `site_settings`
--

CREATE TABLE `site_settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_group` varchar(60) NOT NULL DEFAULT 'general',
  `label` varchar(120) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `site_settings`
--

INSERT INTO `site_settings` (`setting_key`, `setting_value`, `setting_group`, `label`, `updated_at`) VALUES
('ai_max_tokens', '2048', 'ai', 'Max Tokens', '2026-05-21 14:59:57'),
('ai_system_prompt', 'You are Dawakum, a professional AI healthcare assistant specializing in medicine, pharmacy, mental health, and general wellness. Always remind users to consult a real doctor for serious medical issues. Keep answers clear, concise, and evidence-based. Do not provide specific dosage recommendations.', 'ai', 'AI System Prompt', '2026-05-21 14:59:57'),
('contact_email', 'support@dawakum.com', 'general', 'Contact Email', '2026-05-21 14:59:57'),
('gemini_model', 'gemini-2.0-flash', 'ai', 'Gemini Model', '2026-05-21 14:59:57'),
('maps_api_key', '', 'maps', 'Google Maps API Key', '2026-05-21 14:59:57'),
('maps_center_lat', '30.2021', 'maps', 'Default Map Latitude', '2026-05-21 14:59:57'),
('maps_center_lng', '35.7349', 'maps', 'Default Map Longitude', '2026-05-21 14:59:57'),
('maps_zoom', '14', 'maps', 'Default Zoom Level', '2026-05-21 14:59:57'),
('site_name', 'Dawakum', 'general', 'Site Name', '2026-05-21 14:59:57'),
('site_tagline', 'Your AI Healthcare Companion', 'general', 'Tagline', '2026-05-21 14:59:57');

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(180) NOT NULL,
  `phone_number` varchar(25) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `age` tinyint(3) UNSIGNED DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `avatar_url` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone_number`, `password_hash`, `age`, `gender`, `role`, `avatar_url`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'Admin Dawakum', 'admin@dawakum.com', '+962300000000', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, NULL, 'admin', NULL, 1, NULL, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(2, 'Ahmad Al-Rashid', 'ahmad@gmail.com', '+96279000001', '$2y$12$TKh8H1.PjcHdvL3jS6fGC.8QvmPLqlBCQ6vJuBnl.rPygvhO.aGYC', 25, 'male', 'user', NULL, 1, NULL, '2026-05-21 14:59:57', '2026-05-21 14:59:57'),
(3, 'test', 'test@gmail.com', '+962794444444', '$2y$12$c1ViWBYeX4fREFQEKwHBO.MO0hywRZWmnR1Gctbkx4rfW/C4LswYO', 33, 'female', 'user', NULL, 1, '2026-05-21 16:35:13', '2026-05-21 16:17:20', '2026-05-21 16:35:13');

-- --------------------------------------------------------

--
-- بنية الجدول `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `token` varchar(128) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `user_settings`
--

CREATE TABLE `user_settings` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `language` varchar(10) NOT NULL DEFAULT 'en',
  `notifications_email` tinyint(1) NOT NULL DEFAULT 1,
  `notifications_push` tinyint(1) NOT NULL DEFAULT 1,
  `ai_save_history` tinyint(1) NOT NULL DEFAULT 1,
  `dark_mode` tinyint(1) NOT NULL DEFAULT 0,
  `units_system` enum('metric','imperial') DEFAULT 'metric',
  `privacy_public` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `user_settings`
--

INSERT INTO `user_settings` (`user_id`, `language`, `notifications_email`, `notifications_push`, `ai_save_history`, `dark_mode`, `units_system`, `privacy_public`, `updated_at`) VALUES
(2, 'en', 1, 1, 1, 0, 'metric', 0, '2026-05-21 14:59:57'),
(3, 'en', 1, 1, 1, 0, 'metric', 0, '2026-05-21 16:17:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ai_messages`
--
ALTER TABLE `ai_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_session` (`session_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `ai_sessions`
--
ALTER TABLE `ai_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_user_pharmacy` (`user_id`,`pharmacy_id`),
  ADD KEY `pharmacy_id` (`pharmacy_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `health_articles`
--
ALTER TABLE `health_articles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_published` (`is_published`),
  ADD KEY `idx_slug` (`slug`);

--
-- Indexes for table `health_records`
--
ALTER TABLE `health_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_date` (`record_date`);

--
-- Indexes for table `medicines`
--
ALTER TABLE `medicines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_name` (`name`),
  ADD KEY `idx_category` (`category`);

--
-- Indexes for table `mental_checkins`
--
ALTER TABLE `mental_checkins`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_date` (`checkin_date`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_token` (`token`);

--
-- Indexes for table `pharmacies`
--
ALTER TABLE `pharmacies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `idx_location` (`latitude`,`longitude`);

--
-- Indexes for table `pharmacy_medicines`
--
ALTER TABLE `pharmacy_medicines`
  ADD PRIMARY KEY (`pharmacy_id`,`medicine_id`),
  ADD KEY `medicine_id` (`medicine_id`);

--
-- Indexes for table `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`setting_key`),
  ADD KEY `idx_group` (`setting_group`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indexes for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ai_messages`
--
ALTER TABLE `ai_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_sessions`
--
ALTER TABLE `ai_sessions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `health_articles`
--
ALTER TABLE `health_articles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `health_records`
--
ALTER TABLE `health_records`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `medicines`
--
ALTER TABLE `medicines`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `mental_checkins`
--
ALTER TABLE `mental_checkins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pharmacies`
--
ALTER TABLE `pharmacies`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- قيود الجداول المُلقاة.
--

--
-- قيود الجداول `ai_messages`
--
ALTER TABLE `ai_messages`
  ADD CONSTRAINT `ai_messages_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `ai_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ai_messages_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `ai_sessions`
--
ALTER TABLE `ai_sessions`
  ADD CONSTRAINT `ai_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`pharmacy_id`) REFERENCES `pharmacies` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `health_records`
--
ALTER TABLE `health_records`
  ADD CONSTRAINT `health_records_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `mental_checkins`
--
ALTER TABLE `mental_checkins`
  ADD CONSTRAINT `mental_checkins_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `pharmacy_medicines`
--
ALTER TABLE `pharmacy_medicines`
  ADD CONSTRAINT `pharmacy_medicines_ibfk_1` FOREIGN KEY (`pharmacy_id`) REFERENCES `pharmacies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pharmacy_medicines_ibfk_2` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `user_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `user_settings`
--
ALTER TABLE `user_settings`
  ADD CONSTRAINT `user_settings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

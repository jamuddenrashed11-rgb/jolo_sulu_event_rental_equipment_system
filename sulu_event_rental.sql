-- ============================================================
-- SULU EVENT EQUIPMENT RENTAL MANAGEMENT SYSTEM
-- Database: sulu_event_rental
-- Engine: InnoDB
-- ============================================================

DROP DATABASE IF EXISTS `sulu_event_rental`;
CREATE DATABASE `sulu_event_rental` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `sulu_event_rental`;

-- ------------------------------------------------------------
-- users
-- ------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','lessor','customer') NOT NULL DEFAULT 'customer',
  `status` ENUM('active','inactive','suspended','pending') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- admins
-- ------------------------------------------------------------
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `first_name` VARCHAR(50) NOT NULL DEFAULT 'Admin',
  `last_name` VARCHAR(50) NOT NULL DEFAULT 'User',
  `profile_picture` VARCHAR(255) DEFAULT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_admins_user` (`user_id`),
  CONSTRAINT `fk_admins_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- customers
-- ------------------------------------------------------------
CREATE TABLE `customers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `first_name` VARCHAR(50) NOT NULL,
  `middle_name` VARCHAR(50) DEFAULT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `profile_picture` VARCHAR(255) DEFAULT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `barangay` VARCHAR(100) DEFAULT NULL,
  `municipality` VARCHAR(100) DEFAULT NULL,
  `province` VARCHAR(100) DEFAULT 'Sulu',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_customers_user` (`user_id`),
  CONSTRAINT `fk_customers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- lessors
-- ------------------------------------------------------------
CREATE TABLE `lessors` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `shop_name` VARCHAR(120) NOT NULL,
  `owner_first_name` VARCHAR(50) NOT NULL,
  `owner_middle_name` VARCHAR(50) DEFAULT NULL,
  `owner_last_name` VARCHAR(50) NOT NULL,
  `profile_picture` VARCHAR(255) DEFAULT NULL,
  `shop_logo` VARCHAR(255) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `barangay` VARCHAR(100) DEFAULT NULL,
  `municipality` VARCHAR(100) DEFAULT NULL,
  `province` VARCHAR(100) DEFAULT 'Sulu',
  `latitude` DECIMAL(10,7) DEFAULT NULL,
  `longitude` DECIMAL(10,7) DEFAULT NULL,
  `official_website` VARCHAR(255) DEFAULT NULL,
  `facebook_url` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending',
  `rejection_reason` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_lessors_user` (`user_id`),
  KEY `idx_lessors_status` (`status`),
  CONSTRAINT `fk_lessors_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- categories
-- ------------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `icon` VARCHAR(60) DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- equipment
-- ------------------------------------------------------------
CREATE TABLE `equipment` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lessor_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `price_unit` VARCHAR(40) NOT NULL DEFAULT 'day',
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `available_quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `condition` ENUM('New','Like New','Good','Fair') NOT NULL DEFAULT 'Good',
  `status` ENUM('active','inactive','deleted') NOT NULL DEFAULT 'active',
  `main_image` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_equipment_lessor` (`lessor_id`),
  KEY `fk_equipment_category` (`category_id`),
  KEY `idx_equipment_status` (`status`),
  FULLTEXT KEY `ft_equipment_name` (`name`,`description`),
  CONSTRAINT `fk_equipment_lessor` FOREIGN KEY (`lessor_id`) REFERENCES `lessors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_equipment_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- equipment_images
-- ------------------------------------------------------------
CREATE TABLE `equipment_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `equipment_id` INT UNSIGNED NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `sort_order` TINYINT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_eqimg_equipment` (`equipment_id`),
  CONSTRAINT `fk_eqimg_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- locations (reusable delivery/shop locations)
-- ------------------------------------------------------------
CREATE TABLE `locations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_type` ENUM('lessor','customer','rental') NOT NULL,
  `owner_id` INT UNSIGNED NOT NULL,
  `label` VARCHAR(120) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `barangay` VARCHAR(100) DEFAULT NULL,
  `municipality` VARCHAR(100) DEFAULT NULL,
  `province` VARCHAR(100) DEFAULT NULL,
  `latitude` DECIMAL(10,7) DEFAULT NULL,
  `longitude` DECIMAL(10,7) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_locations_owner` (`owner_type`,`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- rentals
-- ------------------------------------------------------------
CREATE TABLE `rentals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `lessor_id` INT UNSIGNED NOT NULL,
  `event_name` VARCHAR(150) DEFAULT NULL,
  `event_type` VARCHAR(60) DEFAULT NULL,
  `rental_date` DATE NOT NULL,
  `return_date` DATE NOT NULL,
  `delivery_date` DATE DEFAULT NULL,
  `pickup_date` DATE DEFAULT NULL,
  `event_location` VARCHAR(255) DEFAULT NULL,
  `delivery_address` VARCHAR(255) DEFAULT NULL,
  `latitude` DECIMAL(10,7) DEFAULT NULL,
  `longitude` DECIMAL(10,7) DEFAULT NULL,
  `contact_person` VARCHAR(120) DEFAULT NULL,
  `contact_number` VARCHAR(30) DEFAULT NULL,
  `special_instructions` TEXT DEFAULT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `delivery_fee` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `deposit` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `rental_status` ENUM('Pending','Approved','Rejected','Reserved','On Rental','Returned','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `payment_status` ENUM('Unpaid','Pending','Verified','Rejected','Partial','Fully Paid') NOT NULL DEFAULT 'Unpaid',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_rentals_customer` (`customer_id`),
  KEY `fk_rentals_lessor` (`lessor_id`),
  KEY `idx_rentals_status` (`rental_status`),
  KEY `idx_rentals_dates` (`rental_date`,`return_date`),
  CONSTRAINT `fk_rentals_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rentals_lessor` FOREIGN KEY (`lessor_id`) REFERENCES `lessors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- rental_items
-- ------------------------------------------------------------
CREATE TABLE `rental_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rental_id` INT UNSIGNED NOT NULL,
  `equipment_id` INT UNSIGNED NOT NULL,
  `equipment_name` VARCHAR(150) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `price_unit` VARCHAR(40) NOT NULL DEFAULT 'day',
  `days` INT UNSIGNED NOT NULL DEFAULT 1,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `fk_ri_rental` (`rental_id`),
  KEY `fk_ri_equipment` (`equipment_id`),
  CONSTRAINT `fk_ri_rental` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ri_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- lessor_payment_methods
-- ------------------------------------------------------------
CREATE TABLE `lessor_payment_methods` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lessor_id` INT UNSIGNED NOT NULL,
  `gcash_name` VARCHAR(120) DEFAULT NULL,
  `gcash_number` VARCHAR(30) DEFAULT NULL,
  `gcash_qr` VARCHAR(255) DEFAULT NULL,
  `bank_name` VARCHAR(120) DEFAULT NULL,
  `bank_account_name` VARCHAR(120) DEFAULT NULL,
  `bank_account_number` VARCHAR(50) DEFAULT NULL,
  `bank_qr` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lpm_lessor` (`lessor_id`),
  CONSTRAINT `fk_lpm_lessor` FOREIGN KEY (`lessor_id`) REFERENCES `lessors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- payments
-- ------------------------------------------------------------
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rental_id` INT UNSIGNED NOT NULL,
  `customer_id` INT UNSIGNED NOT NULL,
  `lessor_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('Cash','GCash','Bank Transfer') NOT NULL DEFAULT 'GCash',
  `reference_number` VARCHAR(80) DEFAULT NULL,
  `payment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `proof_image` VARCHAR(255) DEFAULT NULL,
  `verification_status` ENUM('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending',
  `verified_by` INT UNSIGNED DEFAULT NULL,
  `verification_date` DATETIME DEFAULT NULL,
  `verification_notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_payments_rental` (`rental_id`),
  KEY `fk_payments_customer` (`customer_id`),
  KEY `fk_payments_lessor` (`lessor_id`),
  KEY `idx_payments_status` (`verification_status`),
  CONSTRAINT `fk_payments_rental` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payments_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payments_lessor` FOREIGN KEY (`lessor_id`) REFERENCES `lessors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- payment_proofs
-- ------------------------------------------------------------
CREATE TABLE `payment_proofs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_id` INT UNSIGNED NOT NULL,
  `file` VARCHAR(255) NOT NULL,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_pp_payment` (`payment_id`),
  CONSTRAINT `fk_pp_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- reviews
-- ------------------------------------------------------------
CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `lessor_id` INT UNSIGNED NOT NULL,
  `equipment_id` INT UNSIGNED DEFAULT NULL,
  `rental_id` INT UNSIGNED DEFAULT NULL,
  `rating` TINYINT NOT NULL DEFAULT 5,
  `comment` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_review_rental_eq` (`rental_id`,`equipment_id`),
  KEY `fk_reviews_customer` (`customer_id`),
  KEY `fk_reviews_lessor` (`lessor_id`),
  KEY `fk_reviews_equipment` (`equipment_id`),
  CONSTRAINT `fk_reviews_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_lessor` FOREIGN KEY (`lessor_id`) REFERENCES `lessors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_rental` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- favorites
-- ------------------------------------------------------------
CREATE TABLE `favorites` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `equipment_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fav` (`customer_id`,`equipment_id`),
  KEY `fk_fav_equipment` (`equipment_id`),
  CONSTRAINT `fk_fav_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fav_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- follows
-- ------------------------------------------------------------
CREATE TABLE `follows` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `lessor_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_follow` (`customer_id`,`lessor_id`),
  KEY `fk_follow_lessor` (`lessor_id`),
  CONSTRAINT `fk_follow_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_follow_lessor` FOREIGN KEY (`lessor_id`) REFERENCES `lessors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- messages
-- ------------------------------------------------------------
CREATE TABLE `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sender_role` ENUM('customer','lessor','admin') NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `receiver_role` ENUM('customer','lessor','admin') NOT NULL,
  `receiver_id` INT UNSIGNED NOT NULL,
  `customer_id` INT UNSIGNED DEFAULT NULL,
  `lessor_id` INT UNSIGNED DEFAULT NULL,
  `equipment_id` INT UNSIGNED DEFAULT NULL,
  `subject` VARCHAR(150) DEFAULT NULL,
  `body` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_msg_sender` (`sender_role`,`sender_id`),
  KEY `idx_msg_receiver` (`receiver_role`,`receiver_id`),
  KEY `fk_msg_customer` (`customer_id`),
  KEY `fk_msg_lessor` (`lessor_id`),
  CONSTRAINT `fk_msg_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_lessor` FOREIGN KEY (`lessor_id`) REFERENCES `lessors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- notifications
-- ------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` VARCHAR(255) NOT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`,`is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- cart_items
-- ------------------------------------------------------------
CREATE TABLE `cart_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `equipment_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `rental_date` DATE NOT NULL,
  `return_date` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_cart_customer` (`customer_id`),
  KEY `fk_cart_equipment` (`equipment_id`),
  CONSTRAINT `fk_cart_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- settings
-- ------------------------------------------------------------
CREATE TABLE `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- activity_logs
-- ------------------------------------------------------------
CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `username` VARCHAR(50) DEFAULT NULL,
  `action` VARCHAR(80) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_user` (`user_id`),
  KEY `idx_activity_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- Settings
INSERT INTO `settings` (`setting_key`,`setting_value`) VALUES
('system_name','SULU EVENT EQUIPMENT RENTAL MANAGEMENT SYSTEM'),
('brand_name','SULU EVENT RENTAL'),
('system_email','info@sulueventrental.ph'),
('system_phone','+63 912 345 6789'),
('system_address','Jolo, Sulu, Philippines'),
('currency_symbol','₱'),
('delivery_fee_default','150'),
('deposit_percent','20');

-- Admin (password: admin123)
INSERT INTO `users` (`id`,`username`,`email`,`password`,`role`,`status`) VALUES
(1,'admin','admin@sulu.local','$2y$10$VU1MaW7inYv3UYEkgut9zO54esIgDmRwQV49IAuC4FuVlds.zNnZ6','admin','active');
INSERT INTO `admins` (`id`,`user_id`,`first_name`,`last_name`) VALUES (1,1,'System','Administrator');

-- Categories
INSERT INTO `categories` (`id`,`name`,`slug`,`icon`) VALUES
(1,'Chairs','chairs','fa-chair'),
(2,'Tables','tables','fa-table'),
(3,'Tents','tents','fa-tent'),
(4,'Sound System','sound-system','fa-volume-high'),
(5,'Lighting','lighting','fa-lightbulb'),
(6,'Stage Equipment','stage-equipment','fa-music'),
(7,'Decorations','decorations','fa-wand-magic-sparkles'),
(8,'Other Equipment','other-equipment','fa-boxes-stacked');

-- Sample lessors (password for all: lessor123)
INSERT INTO `users` (`id`,`username`,`email`,`password`,`role`,`status`) VALUES
(2,'jolo_events','jolo@sulu.local','$2y$10$H/IUC6htaAcjZVmeRGtChOY5V.xOrGHRF8XpJs.1R.F84XCnEsxHa','lessor','active'),
(3,'sulu_sound','sound@sulu.local','$2y$10$H/IUC6htaAcjZVmeRGtChOY5V.xOrGHRF8XpJs.1R.F84XCnEsxHa','lessor','active'),
(4,'sulu_party','party@sulu.local','$2y$10$H/IUC6htaAcjZVmeRGtChOY5V.xOrGHRF8XpJs.1R.F84XCnEsxHa','lessor','active');

INSERT INTO `lessors` (`id`,`user_id`,`shop_name`,`owner_first_name`,`owner_last_name`,`description`,`phone`,`address`,`barangay`,`municipality`,`province`,`latitude`,`longitude`,`official_website`,`facebook_url`,`status`) VALUES
(1,2,'Jolo Events Rental','Ahmad','Hassan','Full-service event equipment rental in Jolo. Chairs, tables, tents and more for weddings, birthdays and barangay events.','09171234567','Rizal Avenue','Busbus','Jolo','Sulu',6.0300000,121.0000000,'https://joloevents.example.com','https://facebook.com/joloevents','approved'),
(2,3,'Sulu Sound & Lights','Fatima','Aldana','Professional sound systems, lighting and stage equipment for concerts, seminars and corporate events.','09181234567','Pioneer Street','Walled City','Jolo','Sulu',6.0200000,121.0100000,'https://sulusound.example.com','https://facebook.com/sulusound','approved'),
(3,4,'Sulu Party Equipment','Rashid','Utak','Party tents, decorations and complete event setups across Sulu province.','09191234567','National Highway','Tong-Tong','Jolo','Sulu',6.0400000,120.9900000,NULL,'https://facebook.com/suluparty','approved');

INSERT INTO `lessor_payment_methods` (`lessor_id`,`gcash_name`,`gcash_number`,`gcash_qr`,`bank_name`,`bank_account_name`,`bank_account_number`,`bank_qr`) VALUES
(1,'Jolo Events Rental GCash','09171234567',NULL,'BDO','Ahmad Hassan','1234567890',NULL),
(2,'Sulu Sound & Lights GCash','09181234567',NULL,'BPI','Fatima Aldana','0987654321',NULL),
(3,'Sulu Party Equipment GCash','09191234567',NULL,NULL,NULL,NULL,NULL);

-- Sample customers (password: customer123)
INSERT INTO `users` (`id`,`username`,`email`,`password`,`role`,`status`) VALUES
(5,'juan_cruz','juan@mail.com','$2y$10$dgkHi3vFkRRY6nY7d1ezy.RZievMN6r2CckoEEc/QcBB7LZzx4gmy','customer','active'),
(6,'maria_santos','maria@mail.com','$2y$10$dgkHi3vFkRRY6nY7d1ezy.RZievMN6r2CckoEEc/QcBB7LZzx4gmy','customer','active'),
(7,'pending_lessor','pending@mail.com','$2y$10$H/IUC6htaAcjZVmeRGtChOY5V.xOrGHRF8XpJs.1R.F84XCnEsxHa','lessor','pending');

INSERT INTO `customers` (`id`,`user_id`,`first_name`,`last_name`,`phone`,`address`,`barangay`,`municipality`,`province`) VALUES
(1,5,'Juan','Cruz','09170001111','Camp Sastre','Nonan','Jolo','Sulu'),
(2,6,'Maria','Santos','09170002222','Poblacion','Pangutaran','Pangutaran','Sulu');

INSERT INTO `lessors` (`id`,`user_id`,`shop_name`,`owner_first_name`,`owner_last_name`,`description`,`phone`,`barangay`,`municipality`,`province`,`status`) VALUES
(4,7,'Pending Shop Co','Pedro','Reyes','Awaiting approval.','09200001111','Poblacion','Jolo','Sulu','pending');

-- Sample equipment (20 items)
INSERT INTO `equipment` (`id`,`lessor_id`,`category_id`,`name`,`description`,`price`,`price_unit`,`quantity`,`available_quantity`,`condition`,`status`) VALUES
(1,1,1,'White Plastic Monoblock Chair','Durable white monoblock chairs perfect for any event. Stackable and easy to transport.',10.00,'chair/day',200,200,'Good','active'),
(2,1,1,'Gold Chiavari Chair','Elegant gold chiavari chairs for weddings and formal events.',35.00,'chair/day',50,50,'Like New','active'),
(3,1,2,'Round Banquet Table 60in','Round banquet table seating up to 8 guests.',80.00,'table/day',30,30,'Good','active'),
(4,1,2,'Rectangular Folding Table','Sturdy folding table 6ft for registrations and buffets.',45.00,'table/day',40,40,'Good','active'),
(5,1,3,'4x6m Party Tent','Waterproof canvas tent with poles and stakes. Fits 40-50 guests.',1500.00,'tent/day',8,8,'Good','active'),
(6,1,3,'3x3m Pop-Up Canopy','Portable canopy tent ideal for small gatherings and booths.',450.00,'tent/day',12,12,'Like New','active'),
(7,2,4,'2-Way Active Speaker Pair','Powered speaker pair with stands. Great for parties up to 200 pax.',2500.00,'set/day',4,4,'Good','active'),
(8,2,4,'Wireless Microphone Set','Two-channel wireless mic set with receiver.',600.00,'set/day',6,6,'New','active'),
(9,2,4,'8-Channel Mixing Console','Compact mixer for live events with EQ and effects.',700.00,'unit/day',3,3,'Good','active'),
(10,2,4,'Powered Subwoofer','15-inch powered sub for deep bass at outdoor events.',1200.00,'unit/day',2,2,'Good','active'),
(11,2,5,'LED Par Can Light','RGBW LED par can with DMX control. Set of 4.',900.00,'set/day',6,6,'Good','active'),
(12,2,5,'Moving Head Light','Professional moving head beam light.',1100.00,'unit/day',4,4,'Like New','active'),
(13,2,5,'LED Truss Stand with Lights','Truss stand with 6 par cans and controller.',2200.00,'set/day',2,2,'Good','active'),
(14,2,6,'Portable Stage Platform 1x1m','Modular stage platforms. Combine to any size.',350.00,'unit/day',16,16,'Good','active'),
(15,2,6,'Stage Monitor Speaker','Wedge monitor for performers.',500.00,'unit/day',4,4,'Good','active'),
(16,3,7,'Balloon Garland Kit','Custom balloon arch/garland in your chosen colors.',1800.00,'set/event',10,10,'New','active'),
(17,3,7,'Backdrop with Flowers','Floral backdrop panel for stages and photo areas.',2500.00,'set/event',5,5,'Like New','active'),
(18,3,7,'Table Centrepiece Set','Set of 10 elegant table centrepieces.',700.00,'set/event',15,15,'Good','active'),
(19,3,8,'Portable Generator 5kVA','Silent type generator for outdoor venues without power.',3000.00,'unit/day',2,2,'Good','active'),
(20,3,8,'Extension Cord Reel 50m','Heavy-duty extension cord reel for event power.',200.00,'unit/day',10,10,'Good','active');

-- Sample rentals
INSERT INTO `rentals` (`id`,`customer_id`,`lessor_id`,`event_name`,`event_type`,`rental_date`,`return_date`,`delivery_address`,`contact_person`,`contact_number`,`subtotal`,`delivery_fee`,`discount`,`deposit`,`total_amount`,`paid_amount`,`balance`,`rental_status`,`payment_status`) VALUES
(1,1,1,'Juan 18th Birthday','Birthday','2026-10-01','2026-10-03','Camp Sastre, Jolo, Sulu','Juan Cruz','09170001111',660.00,150.00,0.00,162.00,810.00,810.00,0.00,'Completed','Fully Paid'),
(2,2,2,'Pangutaran Sports Fest','School Event','2026-11-10','2026-11-12','Poblacion, Pangutaran, Sulu','Maria Santos','09170002222',7300.00,300.00,200.00,1460.00,8660.00,4000.00,4660.00,'Approved','Partial'),
(3,1,3,'Wedding of Aisha & Karim','Wedding','2026-12-05','2026-12-06','Tong-Tong, Jolo, Sulu','Juan Cruz','09170001111',4700.00,250.00,0.00,990.00,5690.00,0.00,5690.00,'Pending','Unpaid');

INSERT INTO `rental_items` (`rental_id`,`equipment_id`,`equipment_name`,`quantity`,`price`,`price_unit`,`days`,`subtotal`) VALUES
(1,1,'White Plastic Monoblock Chair',20,10.00,'chair/day',3,600.00),
(2,7,'2-Way Active Speaker Pair',2,2500.00,'set/day',1,5000.00),
(2,11,'LED Par Can Light',2,900.00,'set/day',1,1800.00),
(2,14,'Portable Stage Platform 1x1m',1,350.00,'unit/day',1,350.00),
(3,5,'4x6m Party Tent',1,1500.00,'tent/day',2,3000.00),
(3,1,'White Plastic Monoblock Chair',50,10.00,'chair/day',2,1000.00),
(3,4,'Rectangular Folding Table',6,45.00,'table/day',2,540.00),
(3,3,'Round Banquet Table 60in',2,80.00,'table/day',2,160.00);

UPDATE `rentals` SET `subtotal`=600.00,`deposit`=150.00,`total_amount`=750.00,`paid_amount`=750.00,`balance`=0.00 WHERE `id`=1;

INSERT INTO `payments` (`rental_id`,`customer_id`,`lessor_id`,`amount`,`payment_method`,`reference_number`,`verification_status`,`verification_date`) VALUES
(1,1,1,750.00,'GCash','GC123456789','Verified',NOW()),
(2,2,2,4000.00,'Bank Transfer','BT987654321','Verified',NOW());

INSERT INTO `payment_proofs` (`payment_id`,`file`) VALUES (1,'demo-proof.png'),(2,'demo-proof.png');

-- Reviews
INSERT INTO `reviews` (`customer_id`,`lessor_id`,`equipment_id`,`rental_id`,`rating`,`comment`) VALUES
(1,1,1,1,5,'Chairs arrived on time and in great condition. Highly recommended!'),
(2,2,7,2,4,'Great sound quality, lessor was very responsive.');

-- Favorites
INSERT INTO `favorites` (`customer_id`,`equipment_id`) VALUES (1,7),(1,2),(2,16);

-- Follows
INSERT INTO `follows` (`customer_id`,`lessor_id`) VALUES (1,1),(1,2),(2,3);

-- Messages
INSERT INTO `messages` (`sender_role`,`sender_id`,`receiver_role`,`receiver_id`,`customer_id`,`lessor_id`,`equipment_id`,`subject`,`body`,`is_read`) VALUES
('customer',5,'lessor',2,1,1,1,'Availability of monoblock chairs','Hi, are 100 chairs available on Oct 1?',0),
('lessor',2,'customer',5,1,1,1,'Re: Availability of monoblock chairs','Yes, we have plenty available. You may proceed to checkout.',1);

-- Notifications
INSERT INTO `notifications` (`user_id`,`title`,`message`,`link`) VALUES
(2,'New Rental Request','Customer Juan Cruz submitted rental #3','lessor/rentals.php?id=3'),
(1,'New Lessor Registration','Pending Shop Co registered and awaits approval','admin/lessors.php'),
(5,'Rental Approved','Your rental #1 has been approved','customer/rentals.php');

-- Activity logs
INSERT INTO `activity_logs` (`user_id`,`username`,`action`,`description`,`ip_address`) VALUES
(1,'admin','login','Admin logged in','127.0.0.1'),
(5,'juan_cruz','register','Customer registered','127.0.0.1'),
(2,'jolo_events','login','Lessor logged in','127.0.0.1');

-- Demo passwords: admin / admin123, lessors / lessor123, customers / customer123

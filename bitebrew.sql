-- ============================================================
--  Bite & Brew — AI-Powered Cafe Management Platform
--  Database: bitebrew
--  Version : 2.0  |  May 2026
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `bitebrew`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `bitebrew`;

-- ============================================================
--  USERS  (replaces old `employee` table)
-- ============================================================
CREATE TABLE `users` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(100)  NOT NULL,
  `username`   VARCHAR(60)   NOT NULL UNIQUE,
  `password`   VARCHAR(255)  NOT NULL COMMENT 'bcrypt hash',
  `role`       ENUM('admin','cashier') NOT NULL DEFAULT 'cashier',
  `gender`     ENUM('M','F','Other') DEFAULT NULL,
  `avatar_url` VARCHAR(255)  DEFAULT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  MENU CATEGORIES
-- ============================================================
CREATE TABLE `categories` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(80)  NOT NULL,
  `slug`        VARCHAR(80)  NOT NULL UNIQUE,
  `icon`        VARCHAR(50)  DEFAULT 'coffee',
  `sort_order`  TINYINT      NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  MENU ITEMS  (unified drinks + pastries table)
-- ============================================================
CREATE TABLE `menu_items` (
  `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id`  INT UNSIGNED NOT NULL,
  `name`         VARCHAR(120) NOT NULL,
  `description`  TEXT         DEFAULT NULL,
  `price`        INT          NOT NULL COMMENT 'IDR, base price',
  `price_hot`    INT          DEFAULT NULL COMMENT 'Hot variant (drinks)',
  `price_iced`   INT          DEFAULT NULL COMMENT 'Iced variant (drinks)',
  `image_url`    VARCHAR(255) DEFAULT NULL,
  `status`       ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `is_featured`  TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_menu_cat` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  INVENTORY  (raw ingredients / supplies)
-- ============================================================
CREATE TABLE `inventory` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`          VARCHAR(120) NOT NULL,
  `unit`          VARCHAR(30)  NOT NULL DEFAULT 'pcs',
  `stock_current` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `stock_minimum` DECIMAL(10,2) NOT NULL DEFAULT 5,
  `cost_per_unit` INT           DEFAULT NULL COMMENT 'IDR per unit',
  `supplier`      VARCHAR(120)  DEFAULT NULL,
  `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  INVENTORY MOVEMENTS  (stock in/out log)
-- ============================================================
CREATE TABLE `inventory_movements` (
  `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `inventory_id` INT UNSIGNED NOT NULL,
  `user_id`      INT UNSIGNED DEFAULT NULL,
  `type`         ENUM('in','out','adjustment') NOT NULL,
  `quantity`     DECIMAL(10,2) NOT NULL,
  `notes`        VARCHAR(255) DEFAULT NULL,
  `moved_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_inv_item` FOREIGN KEY (`inventory_id`) REFERENCES `inventory`(`id`),
  CONSTRAINT `fk_inv_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  ORDERS
-- ============================================================
CREATE TABLE `orders` (
  `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_code`     VARCHAR(20)  NOT NULL UNIQUE,
  `user_id`        INT UNSIGNED DEFAULT NULL,
  `subtotal`       INT          NOT NULL DEFAULT 0,
  `tax`            INT          NOT NULL DEFAULT 0,
  `total`          INT          NOT NULL DEFAULT 0,
  `payment_method` ENUM('Cash','QRIS','Transfer') NOT NULL DEFAULT 'Cash',
  `status`         ENUM('pending','completed','cancelled') NOT NULL DEFAULT 'completed',
  `notes`          VARCHAR(255) DEFAULT NULL,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  ORDER DETAILS
-- ============================================================
CREATE TABLE `order_items` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_id`    INT UNSIGNED NOT NULL,
  `menu_item_id` INT UNSIGNED NOT NULL,
  `variant`     ENUM('hot','iced','regular') NOT NULL DEFAULT 'regular',
  `quantity`    TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `unit_price`  INT          NOT NULL,
  `subtotal`    INT          NOT NULL,
  CONSTRAINT `fk_oi_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oi_item`  FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  SEED DATA
-- ============================================================

-- Users (password = name-in-lowercase + "123$", bcrypt)
-- trrounan123$  |  yangjungwon123$  |  reretrs123$
INSERT INTO `users` (`name`, `username`, `password`, `role`, `gender`) VALUES
('Tr Rounan',     'trrounan',     '$2y$10$435LMqj93RyENocgpJnWoOAC3r7LVEELdUc64RyVjZhrgQh8KvpC.', 'admin',   'F'),
('Yang Jungwon',  'yangjungwon',  '$2y$10$DjYoL.wrc09vbBm7T/AV9uokSLwXTYTT19QJvyd6t4ihixjB0EopW', 'cashier', 'M'),
('Reretrs',       'reretrs',      '$2y$10$xoS8Lesw2x6C7X4uxCYEo.i15nPdY97pJ1qcBT2OoMeikz1wn4Mky', 'cashier', 'F');

-- Categories
INSERT INTO `categories` (`name`, `slug`, `icon`, `sort_order`) VALUES
('Coffee',      'coffee',      'coffee',      1),
('Non-Coffee',  'non-coffee',  'leaf',        2),
('Classic',     'classic',     'croissant',   3),
('Savory',      'savory',      'sandwich',    4),
('Sweet',       'sweet',       'cake',        5);

-- Menu Items
INSERT INTO `menu_items` (`category_id`,`name`,`description`,`price`,`price_hot`,`price_iced`,`image_url`,`status`,`is_featured`) VALUES
-- Coffee (cat 1)
(1,'Espresso',         'Rich single-origin espresso, bold and intense.',    15000, 15000, NULL,  'assets/images/espresso.png', 'active', 0),
(1,'Americano',        'Espresso diluted with hot water for a clean taste.', 18000, 18000, 20000, 'assets/images/americano.png', 'active', 1),
(1,'Cappuccino',       'Espresso with steamed milk and thick foam.',         22000, 22000, 24000, 'assets/images/cappuccino.png', 'active', 1),
(1,'Macchiato',        'Espresso "stained" with a splash of milk foam.',     18000, 18000, NULL,  'assets/images/macchiato.png', 'active', 0),
-- Non-Coffee (cat 2)
(2,'Iced Fruit Tea',   'House-blend fruit tea, refreshing and vibrant.',     25000, NULL,  25000, 'assets/images/iced_fruit_tea.png', 'active', 0),
(2,'Matcha Latte',     'Premium Japanese matcha with creamy oat milk.',      25000, 25000, 28000, 'assets/images/matcha_latte.png', 'active', 1),
(2,'Milk Tea',         'Classic Hong Kong-style milk tea, smooth and bold.', 26000, NULL,  26000, 'assets/images/milk_tea.png', 'active', 0),
-- Classic (cat 3)
(3,'Croissant',               'Buttery, flaky, golden — a Parisian staple.', 20000, NULL, NULL, 'assets/images/default_classic.png', 'active', 0),
(3,'Pain au Chocolat',        'Dark chocolate tucked inside layers of pastry.', 22000, NULL, NULL, 'assets/images/pain_au_chocolat.png', 'active', 1),
(3,'Danish Pastry Cream Cheese','Creamy cheese filling in a delicate Danish shell.', 22000, NULL, NULL, 'assets/images/danish_cream_cheese.png', 'active', 0),
(3,'Cinnamon Roll',           'Soft spiral roll with cinnamon-sugar swirl.',  21000, NULL, NULL, 'assets/images/cinnamon_roll.png', 'active', 0),
-- Savory (cat 4)
(4,'Cheese & Spinach Puff',   'Flaky puff pastry filled with cheese and fresh spinach.', 24000, NULL, NULL, 'assets/images/cheese_spinach_puff.png', 'active', 0),
(4,'Ham & Cheese Croissant',  'Savory croissant layered with premium ham and gouda.',    30000, NULL, NULL, 'assets/images/ham_cheese_croissant.png', 'active', 0),
(4,'Mushroom Quiche Slice',   'Rich egg custard with sautéed mushrooms in a tart shell.', 32000, NULL, NULL, 'assets/images/mushroom_quiche.png', 'active', 0),
-- Sweet (cat 5)
(5,'Mixed Berry Tart',        'Buttery tart shell with pastry cream and fresh berries.', 28000, NULL, NULL, 'assets/images/mixed_berry_tart.png', 'active', 0),
(5,'Lemon Meringue Tart',     'Tangy lemon curd topped with toasted meringue peaks.',    26000, NULL, NULL, 'assets/images/lemon_meringue_tart.png', 'active', 0),
(5,'Nutella Puff Pastry Twists','Twisted puff pastry filled with rich hazelnut spread.', 23000, NULL, NULL, 'assets/images/nutella_puff_pastry.png', 'active', 0),
(5,'Matcha Cream Danish',     'Matcha custard cream folded into a delicate Danish.',     28000, NULL, NULL, 'assets/images/matcha_cream_danish.png', 'active', 0);

-- Inventory
INSERT INTO `inventory` (`name`,`unit`,`stock_current`,`stock_minimum`,`cost_per_unit`,`supplier`) VALUES
('Espresso Beans',      'kg',   4.5,  2.0,  180000, 'Sumatra Arabica Co.'),
('Full Cream Milk',     'liter',12.0, 5.0,   22000, 'Local Dairy'),
('Oat Milk',            'liter', 3.0, 2.0,   38000, 'Oatly Distributor'),
('Matcha Powder',       'kg',   0.8,  0.5,  320000, 'Kyoto Matcha Co.'),
('All-Purpose Flour',   'kg',   8.0,  3.0,   14000, 'Bogasari'),
('Butter (unsalted)',   'kg',   2.5,  1.5,   95000, 'Anchor Foods'),
('Dark Chocolate',      'kg',   1.2,  0.5,  145000, 'Valrhona Import'),
('Cream Cheese',        'kg',   1.0,  0.5,   85000, 'Anchor Foods'),
('Cinnamon',            'kg',   0.3,  0.2,   65000, 'Spice Market'),
('Fruit Tea Blend',     'kg',   1.5,  0.5,   75000, 'Tea House'),
('Sugar',               'kg',  10.0,  3.0,   14000, 'Local Supplier'),
('Paper Cups (8oz)',    'pcs', 120,   50,      800, 'Packaging Store'),
('Paper Cups (12oz)',   'pcs',  85,   50,     1000, 'Packaging Store'),
('Whipping Cream',      'liter', 1.8, 1.0,   55000, 'Local Dairy');

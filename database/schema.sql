-- ============================================
-- ThreadLine Studio
-- Shop Inventory Management System
-- Database Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS threadline_studio
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE threadline_studio;

-- ============================================
-- 1. USERS TABLE
-- Stores administrator and staff account details
-- ============================================

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- 2. PASSWORD RESETS TABLE
-- Stores secure password reset tokens
-- ============================================

CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_password_resets_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- 3. INVENTORY TABLE
-- Stores clothing product information
-- ============================================

CREATE TABLE IF NOT EXISTS inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    description TEXT,
    quantity INT NOT NULL DEFAULT 0,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    image_path VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT chk_inventory_quantity
        CHECK (quantity >= 0),

    CONSTRAINT chk_inventory_price
        CHECK (unit_price >= 0)
) ENGINE=InnoDB;

-- ============================================
-- 4. SAMPLE INVENTORY DATA
-- ThreadLine Studio Clothing Collection
-- ============================================

INSERT INTO inventory
(item_name, category, description, quantity, unit_price, image_path)
VALUES

(
    'Classic White T-Shirt',
    'T-Shirts',
    'Basic cotton white t-shirt suitable for everyday wear.',
    15,
    29.90,
    'uploads/white-tshirt.jpg'
),

(
    'Oversized Black Hoodie',
    'Hoodies',
    'Comfortable oversized hoodie with a minimal design.',
    3,
    89.90,
    'uploads/black-hoodie.jpg'
),

(
    'Blue Denim Jeans',
    'Jeans',
    'Classic blue denim jeans with a slim-fit design.',
    8,
    119.90,
    'uploads/blue-jeans.jpg'
),

(
    'Floral Summer Dress',
    'Dresses',
    'Lightweight floral dress suitable for casual outings.',
    0,
    79.90,
    'uploads/floral-dress.jpg'
),

(
    'Beige Casual Jacket',
    'Jackets',
    'Stylish beige jacket suitable for daily outfits.',
    2,
    139.90,
    'uploads/beige-jacket.jpg'
),

(
    'Black Straight Leg Pants',
    'Pants',
    'Comfortable straight-leg trousers for casual and formal wear.',
    12,
    69.90,
    'uploads/black-pants.jpg'
),

(
    'Pink Cropped Blouse',
    'Blouses',
    'Elegant pink cropped blouse with a modern design.',
    1,
    49.90,
    'uploads/pink-blouse.jpg'
),

(
    'Grey Knit Cardigan',
    'Cardigans',
    'Soft knitted cardigan suitable for layering.',
    6,
    99.90,
    'uploads/grey-cardigan.jpg'
);

-- ============================================
-- END OF DATABASE SCHEMA
-- ============================================
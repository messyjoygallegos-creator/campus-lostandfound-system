-- ============================================================
-- Campus Lost and Found Management System - Database Schema
-- ============================================================


-- -----------------------------------------------------------
-- Users table
-- -----------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'staff', 'security') NOT NULL DEFAULT 'student',
    student_id VARCHAR(50) DEFAULT NULL,
    department VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active TINYINT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- Lost items table
-- -----------------------------------------------------------
CREATE TABLE lost_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_name VARCHAR(150) NOT NULL,
    category ENUM('Electronics', 'Clothing', 'Documents', 'Accessories', 'Books', 'Keys', 'Bags', 'Other') NOT NULL,
    description TEXT,
    date_lost DATE NOT NULL,
    location_lost VARCHAR(255) NOT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    status ENUM('active', 'matched', 'claimed', 'closed') NOT NULL DEFAULT 'active',
    tracking_number VARCHAR(20) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- Found items table
-- -----------------------------------------------------------
CREATE TABLE found_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_name VARCHAR(150) NOT NULL,
    category ENUM('Electronics', 'Clothing', 'Documents', 'Accessories', 'Books', 'Keys', 'Bags', 'Other') NOT NULL,
    description TEXT,
    date_found DATE NOT NULL,
    location_found VARCHAR(255) NOT NULL,
    holding_location VARCHAR(255) DEFAULT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    status ENUM('unclaimed', 'matched', 'returned', 'disposed') NOT NULL DEFAULT 'unclaimed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- Claims table
-- -----------------------------------------------------------
CREATE TABLE claims (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lost_item_id INT NOT NULL,
    found_item_id INT NOT NULL,
    claimant_id INT NOT NULL,
    verified_by INT DEFAULT NULL,
    claim_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    proof_description TEXT,
    admin_notes TEXT DEFAULT NULL,
    claimed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (lost_item_id) REFERENCES lost_items(id) ON DELETE CASCADE,
    FOREIGN KEY (found_item_id) REFERENCES found_items(id) ON DELETE CASCADE,
    FOREIGN KEY (claimant_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- Notifications table
-- -----------------------------------------------------------
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    type ENUM('match_found', 'claim_submitted', 'claim_approved', 'claim_rejected', 'general') NOT NULL DEFAULT 'general',
    is_read TINYINT DEFAULT 0,
    related_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- Matches table
-- -----------------------------------------------------------
CREATE TABLE matches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lost_item_id INT NOT NULL,
    found_item_id INT NOT NULL,
    match_score TINYINT NOT NULL DEFAULT 0,
    is_confirmed TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lost_item_id) REFERENCES lost_items(id) ON DELETE CASCADE,
    FOREIGN KEY (found_item_id) REFERENCES found_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Password for all seed accounts: "password" (bcrypt hash)
INSERT INTO users (full_name, email, password, role, student_id, department, phone, is_active) VALUES
('Security Admin', 'admin@campus.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'security', 'SEC001', 'Security Office', '555-0100', 1),
('John Smith', 'john.smith@campus.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'STU001', 'Computer Science', '555-0101', 1),
('Jane Doe', 'jane.doe@campus.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'STF001', 'Library Services', '555-0102', 1);

INSERT INTO lost_items (user_id, item_name, category, description, date_lost, location_lost, status, tracking_number) VALUES
(2, 'HP Laptop Charger', 'Electronics', 'Black HP laptop charger with USB-C adapter. Lost in the library.', '2026-05-15', 'Main Library - 2nd Floor', 'active', 'LF-2026-00001'),
(2, 'Blue Hoodie', 'Clothing', 'Navy blue Nike hoodie, size L, with a small stain on left sleeve.', '2026-05-18', 'Student Center - Cafeteria', 'active', 'LF-2026-00002'),
(3, 'Student ID Card', 'Documents', 'Student ID card for Jane Doe, ID# STF001.', '2026-05-19', 'Parking Lot B', 'active', 'LF-2026-00003');

INSERT INTO found_items (user_id, item_name, category, description, date_found, location_found, holding_location, status) VALUES
(1, 'Black Laptop Charger', 'Electronics', 'Black HP charger found on a desk in the library.', '2026-05-16', 'Main Library - 2nd Floor', 'Security Office - Lost & Found', 'unclaimed'),
(1, 'Navy Blue Hoodie', 'Clothing', 'Size L Nike hoodie found in cafeteria.', '2026-05-19', 'Student Center Cafeteria', 'Security Office - Lost & Found', 'unclaimed'),
(1, 'USB Flash Drive', 'Electronics', '32GB SanDisk USB drive found in computer lab.', '2026-05-17', 'CS Building - Lab 101', 'Security Office - Lost & Found', 'unclaimed'),
(1, 'Set of Keys', 'Keys', 'Set of 3 keys on a red keychain with a campus fob.', '2026-05-20', 'Parking Lot A', 'Security Office - Lost & Found', 'unclaimed'),
(1, 'Textbook - Calculus III', 'Books', 'Calculus III textbook by Stewart, 8th edition. Name written inside.', '2026-05-14', 'Science Building - Room 301', 'Security Office - Lost & Found', 'unclaimed');

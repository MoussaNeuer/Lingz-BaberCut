-- ============================================================
-- LINGZ BARBERCUT — Schema MySQL
-- ============================================================
CREATE DATABASE IF NOT EXISTS lingz_barbercut CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lingz_barbercut;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category ENUM('child','adult','vip') NOT NULL,
    price INT NOT NULL,
    description TEXT,
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS daily_slots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    day_date DATE NOT NULL UNIQUE,
    day_label VARCHAR(100) NOT NULL,
    max_reservations INT NOT NULL DEFAULT 40,
    current_reservations INT NOT NULL DEFAULT 0,
    is_closed TINYINT(1) DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_code VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    client_type ENUM('child','adult','vip') NOT NULL,
    service_id INT NOT NULL,
    service_name VARCHAR(100) NOT NULL,
    price INT NOT NULL,
    selected_day DATE NOT NULL,
    status ENUM('pending','confirmed','cancelled','done') DEFAULT 'pending',
    cancel_token VARCHAR(64),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT
) ENGINE=InnoDB;

-- Admin par défaut : admin / lingz2026
INSERT IGNORE INTO admins (username, password_hash) VALUES
('admin', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Services
INSERT IGNORE INTO services (id, name, category, price, description, sort_order) VALUES
(1, 'Coupe Simple', 'child', 2000, 'Coupe classique nette', 1),
(2, 'Dégradé',      'child', 2500, 'Dégradé moderne', 2),
(3, 'Taiper',       'child', 2500, 'Finition des contours', 3),
(4, 'Coupe Simple', 'adult', 2500, 'Coupe classique nette', 1),
(5, 'Dégradé',      'adult', 3000, 'Dégradé moderne', 2),
(6, 'Taiper',       'adult', 3000, 'Finition des contours', 3),
(7, 'Accès VIP',    'vip',   5000, 'Priorité absolue, zéro attente', 1);

-- Jours
INSERT IGNORE INTO daily_slots (day_date, day_label, max_reservations) VALUES
('2026-03-17', 'Mardi 17 Mars',    40),
('2026-03-18', 'Mercredi 18 Mars', 40),
('2026-03-19', 'Jeudi 19 Mars',    50),
('2026-03-20', 'Vendredi 20 Mars', 70),
('2026-03-21', 'Samedi 21 Mars',   80);

-- Paramètres
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('whatsapp_number', '221700000000'),
('project_name',    'Lingz BarberCut');

CREATE INDEX IF NOT EXISTS idx_res_day    ON reservations(selected_day);
CREATE INDEX IF NOT EXISTS idx_res_status ON reservations(status);
CREATE INDEX IF NOT EXISTS idx_res_phone  ON reservations(phone);

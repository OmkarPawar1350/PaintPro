-- ============================================================
-- PaintPro AI — Database Schema
-- Painting Business Management + AI Platform
-- ============================================================

CREATE DATABASE IF NOT EXISTS paintpro_ai;
USE paintpro_ai;

-- ------------------------------------------------------------
-- USERS (authentication)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(100),
    business_name VARCHAR(150),
    role          ENUM('Admin','Manager','User') DEFAULT 'User',
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_login    DATETIME
);

-- Default admin user (password: admin123)
INSERT IGNORE INTO users (username, password_hash, full_name, email, role, business_name) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@paintpro.com', 'Admin', 'Satish Pawar Enterprises');

-- ------------------------------------------------------------
-- LOGIN ATTEMPTS (brute-force protection)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
    attempt_id     INT AUTO_INCREMENT PRIMARY KEY,
    username       VARCHAR(50) NOT NULL,
    ip_address     VARCHAR(45) NOT NULL,
    success        BOOLEAN NOT NULL DEFAULT FALSE,
    attempted_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_ip (ip_address),
    INDEX idx_attempted_at (attempted_at)
);

-- ------------------------------------------------------------
-- CUSTOMERS
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS customers (
    customer_id     INT AUTO_INCREMENT PRIMARY KEY,
    owner_id        INT NOT NULL,
    name            VARCHAR(150) NOT NULL,
    phone           VARCHAR(20) NOT NULL,
    email           VARCHAR(150),
    address         VARCHAR(255),
    property_type   ENUM('Residential','Commercial') NOT NULL DEFAULT 'Residential',
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_owner (owner_id)
);

-- ------------------------------------------------------------
-- PROJECTS
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS projects (
    project_id        INT AUTO_INCREMENT PRIMARY KEY,
    owner_id          INT NOT NULL,
    customer_id       INT NOT NULL,
    project_name      VARCHAR(150) NOT NULL,
    location          VARCHAR(255),
    start_date        DATE,
    end_date          DATE,
    status            ENUM(
                          'Enquiry','Site Visit','Quotation Sent','Approved',
                          'Work Started','In Progress','Completed','Payment Completed'
                      ) NOT NULL DEFAULT 'Enquiry',
    total_area_sqft   DECIMAL(10,2) DEFAULT 0,
    quotation_amount  DECIMAL(12,2) DEFAULT 0,
    created_at        DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE,
    INDEX idx_owner (owner_id),
    INDEX idx_customer (customer_id)
);

-- ------------------------------------------------------------
-- SITE MEASUREMENTS
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS measurements (
    measurement_id  INT AUTO_INCREMENT PRIMARY KEY,
    owner_id        INT NOT NULL,
    project_id      INT NOT NULL,
    room_name       VARCHAR(100),
    length_ft       DECIMAL(8,2) NOT NULL,
    width_ft        DECIMAL(8,2) NOT NULL,
    height_ft       DECIMAL(8,2) NOT NULL,
    doors           INT DEFAULT 0,
    windows         INT DEFAULT 0,
    door_area_sqft  DECIMAL(8,2) DEFAULT 21,
    window_area_sqft DECIMAL(8,2) DEFAULT 12,
    wall_area_sqft  DECIMAL(10,2),
    ceiling_area_sqft DECIMAL(10,2),
    coats           INT DEFAULT 2,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE,
    INDEX idx_owner (owner_id),
    INDEX idx_project (project_id)
);

-- ------------------------------------------------------------
-- MATERIALS (catalog + stock)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS materials (
    material_id   INT AUTO_INCREMENT PRIMARY KEY,
    owner_id      INT NOT NULL,
    name          VARCHAR(150) NOT NULL,
    brand         VARCHAR(100),
    unit          VARCHAR(20) NOT NULL,
    price_per_unit DECIMAL(10,2) NOT NULL,
    stock_qty     DECIMAL(10,2) DEFAULT 0,
    coverage_sqft_per_unit DECIMAL(10,2),
    FOREIGN KEY (owner_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_owner (owner_id)
);

-- ------------------------------------------------------------
-- LABOUR
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS labour (
    labour_id    INT AUTO_INCREMENT PRIMARY KEY,
    owner_id     INT NOT NULL,
    name         VARCHAR(150) NOT NULL,
    phone        VARCHAR(20),
    skill        VARCHAR(100),
    daily_rate   DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (owner_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_owner (owner_id)
);

CREATE TABLE IF NOT EXISTS attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    labour_id     INT NOT NULL,
    project_id    INT NOT NULL,
    date          DATE NOT NULL,
    status        ENUM('Present','Absent','Half Day') DEFAULT 'Present',
    advance_paid  DECIMAL(10,2) DEFAULT 0,
    notes         TEXT,
    recorded_by   INT,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (labour_id) REFERENCES labour(labour_id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(user_id) ON DELETE SET NULL,
    UNIQUE KEY unique_attendance (labour_id, project_id, date),
    INDEX idx_attendance_project_date (project_id, date),
    INDEX idx_attendance_labour_date (labour_id, date)
);

-- ------------------------------------------------------------
-- ESTIMATION / QUOTATION
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS quotations (
    quotation_id     INT AUTO_INCREMENT PRIMARY KEY,
    project_id       INT NOT NULL,
    material_cost    DECIMAL(12,2) DEFAULT 0,
    labour_cost      DECIMAL(12,2) DEFAULT 0,
    transport_cost   DECIMAL(12,2) DEFAULT 0,
    misc_cost        DECIMAL(12,2) DEFAULT 0,
    profit_margin_pct DECIMAL(5,2) DEFAULT 15,
    total_amount     DECIMAL(12,2) DEFAULT 0,
    validity_days    INT DEFAULT 15,
    terms            TEXT,
    created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- EXPENSES
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS expenses (
    expense_id   INT AUTO_INCREMENT PRIMARY KEY,
    owner_id     INT NOT NULL,
    project_id   INT NOT NULL,
    category     ENUM('Material','Labour','Transport','Other') NOT NULL,
    amount       DECIMAL(12,2) NOT NULL,
    date         DATE NOT NULL,
    description  VARCHAR(255),
    FOREIGN KEY (owner_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE,
    INDEX idx_owner (owner_id),
    INDEX idx_project (project_id)
);

-- ------------------------------------------------------------
-- PAYMENTS
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    payment_id    INT AUTO_INCREMENT PRIMARY KEY,
    owner_id      INT NOT NULL,
    project_id    INT NOT NULL,
    amount        DECIMAL(12,2) NOT NULL,
    date          DATE NOT NULL,
    payment_type  ENUM('Advance','Partial','Final') NOT NULL,
    mode          VARCHAR(50),
    FOREIGN KEY (owner_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE,
    INDEX idx_owner (owner_id),
    INDEX idx_project (project_id)
);

-- ------------------------------------------------------------
-- Sample seed materials (will be seeded per user via auth.php)
-- ------------------------------------------------------------
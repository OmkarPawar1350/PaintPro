-- ============================================================
-- PaintPro AI — Database Schema
-- Painting Business Management + AI Platform
-- ============================================================

CREATE DATABASE IF NOT EXISTS paintpro_ai;
USE paintpro_ai;

-- ------------------------------------------------------------
-- CUSTOMERS
-- ------------------------------------------------------------
CREATE TABLE customers (
    customer_id     INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(150) NOT NULL,
    phone           VARCHAR(20) NOT NULL,
    email           VARCHAR(150),
    address         VARCHAR(255),
    property_type   ENUM('Residential','Commercial') NOT NULL DEFAULT 'Residential',
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- PROJECTS
-- ------------------------------------------------------------
CREATE TABLE projects (
    project_id        INT AUTO_INCREMENT PRIMARY KEY,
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
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- SITE MEASUREMENTS
-- ------------------------------------------------------------
CREATE TABLE measurements (
    measurement_id  INT AUTO_INCREMENT PRIMARY KEY,
    project_id      INT NOT NULL,
    room_name       VARCHAR(100),
    length_ft       DECIMAL(8,2) NOT NULL,
    width_ft        DECIMAL(8,2) NOT NULL,
    height_ft       DECIMAL(8,2) NOT NULL,
    doors           INT DEFAULT 0,
    windows         INT DEFAULT 0,
    door_area_sqft  DECIMAL(8,2) DEFAULT 21,   -- default 3x7 ft per door, editable
    window_area_sqft DECIMAL(8,2) DEFAULT 12,  -- default 3x4 ft per window, editable
    wall_area_sqft  DECIMAL(10,2),             -- computed & stored
    ceiling_area_sqft DECIMAL(10,2),           -- computed & stored
    coats           INT DEFAULT 2,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- MATERIALS (catalog + stock)
-- ------------------------------------------------------------
CREATE TABLE materials (
    material_id   INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(150) NOT NULL,
    brand         VARCHAR(100),
    unit          VARCHAR(20) NOT NULL,        -- litre, kg, bag etc
    price_per_unit DECIMAL(10,2) NOT NULL,
    stock_qty     DECIMAL(10,2) DEFAULT 0,
    coverage_sqft_per_unit DECIMAL(10,2)        -- used by estimation engine
);

-- ------------------------------------------------------------
-- LABOUR
-- ------------------------------------------------------------
CREATE TABLE labour (
    labour_id    INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(150) NOT NULL,
    phone        VARCHAR(20),
    skill        VARCHAR(100),               -- painter, helper, supervisor
    daily_rate   DECIMAL(10,2) NOT NULL
);

CREATE TABLE attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    labour_id     INT NOT NULL,
    project_id    INT NOT NULL,
    date          DATE NOT NULL,
    status        ENUM('Present','Absent','Half Day') DEFAULT 'Present',
    advance_paid  DECIMAL(10,2) DEFAULT 0,
    FOREIGN KEY (labour_id) REFERENCES labour(labour_id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- ESTIMATION / QUOTATION
-- ------------------------------------------------------------
CREATE TABLE quotations (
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
CREATE TABLE expenses (
    expense_id   INT AUTO_INCREMENT PRIMARY KEY,
    project_id   INT NOT NULL,
    category     ENUM('Material','Labour','Transport','Other') NOT NULL,
    amount       DECIMAL(12,2) NOT NULL,
    date         DATE NOT NULL,
    description  VARCHAR(255),
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- PAYMENTS
-- ------------------------------------------------------------
CREATE TABLE payments (
    payment_id    INT AUTO_INCREMENT PRIMARY KEY,
    project_id    INT NOT NULL,
    amount        DECIMAL(12,2) NOT NULL,
    date          DATE NOT NULL,
    payment_type  ENUM('Advance','Partial','Final') NOT NULL,
    mode          VARCHAR(50),   -- Cash, UPI, Bank Transfer etc
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- Sample seed data (optional, for testing the app quickly)
-- ------------------------------------------------------------
INSERT INTO materials (name, brand, unit, price_per_unit, stock_qty, coverage_sqft_per_unit) VALUES
('Putty', 'Birla White', 'kg', 28.00, 500, 15),
('Primer', 'Asian Paints', 'litre', 180.00, 100, 120),
('Emulsion Paint', 'Asian Paints Tractor', 'litre', 320.00, 100, 140);

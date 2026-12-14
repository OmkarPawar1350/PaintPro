-- ============================================================
-- PaintPro AI Authentication Schema
-- ============================================================

-- Add authentication columns to users table
ALTER TABLE users ADD COLUMN IF NOT EXISTS mobile_number VARCHAR(20) NULL AFTER email;
ALTER TABLE users ADD COLUMN IF NOT EXISTS google_id VARCHAR(100) NULL AFTER mobile_number;
ALTER TABLE users ADD COLUMN IF NOT EXISTS email_verified TINYINT(1) DEFAULT 0 NULL AFTER google_id;

-- Add OTP verification tracking
CREATE TABLE IF NOT EXISTS otp_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    identifier VARCHAR(100) NOT NULL,
    otp_code VARCHAR(10) NOT NULL,
    purpose ENUM('login', 'register', 'email_verify') NOT NULL DEFAULT 'login',
    attempts INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    ip_address VARCHAR(45) NULL,
    user_id INT NULL,
    INDEX idx_identifier (identifier),
    INDEX idx_expires (expires_at)
);

-- Add enhanced login attempt tracking
CREATE TABLE IF NOT EXISTS login_attempts (
    attempt_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    identifier VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    success BOOLEAN NOT NULL DEFAULT FALSE,
    attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    purpose ENUM('mobile', 'password', 'google') NOT NULL DEFAULT 'password',
    INDEX idx_identifier (identifier),
    INDEX idx_ip (ip_address),
    INDEX idx_attempted_at (attempted_at)
);

-- Insert default admin user (password: admin123, email verified)
INSERT INTO users (username, password_hash, full_name, email, mobile_number, google_id, email_verified, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@paintpro.com', NULL, NULL, 1, 'Admin');

-- Insert default manager user
INSERT INTO users (username, password_hash, full_name, email, mobile_number, google_id, email_verified, role) VALUES
('manager', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Manager User', 'manager@paintpro.com', NULL, NULL, 1, 'Manager');

-- Insert default regular user
INSERT INTO users (username, password_hash, full_name, email, mobile_number, google_id, email_verified, role) VALUES
('user', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Regular User', 'user@paintpro.com', NULL, NULL, 1, 'User');

-- Note: Mobile numbers and Google IDs should be added/updated after onboarding
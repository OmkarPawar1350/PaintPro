-- Attendance tracking schema
USE paintpro_ai;

-- Attendance table already exists in schema.sql, but let's ensure it has the right structure
-- The attendance table tracks worker attendance per project per day
CREATE TABLE IF NOT EXISTS attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    labour_id     INT NOT NULL,
    project_id    INT NOT NULL,
    date          DATE NOT NULL,
    status        ENUM('Present','Absent','Half Day') DEFAULT 'Present',
    advance_paid  DECIMAL(10,2) DEFAULT 0,
    notes         TEXT,
    recorded_by   INT,  -- user_id who recorded this
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (labour_id) REFERENCES labour(labour_id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(user_id) ON DELETE SET NULL,
    UNIQUE KEY unique_attendance (labour_id, project_id, date)
);

-- Indexes for common queries
CREATE INDEX IF NOT EXISTS idx_attendance_project_date ON attendance(project_id, date);
CREATE INDEX IF NOT EXISTS idx_attendance_labour_date ON attendance(labour_id, date);
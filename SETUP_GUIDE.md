# PaintPro AI — Complete Setup Guide

Professional Painting Business Management System with AI Cost Prediction

---

## 📋 Requirements

- **PHP** 8.0+ (with `mysqli`, `session`, `json` extensions)
- **MySQL/MariaDB** 5.7+ or 8.0+
- **Web Server**: Apache (with mod_rewrite) or Nginx
- **HTTPS** recommended for production (passwords are hashed with bcrypt)

---

## 🚀 Quick Start

### 1. Database Setup

1. Create a MySQL database:
   ```sql
   CREATE DATABASE paintpro_ai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Import the schema:
   ```bash
   mysql -u your_user -p paintpro_ai < schema.sql
   ```
   Or run the SQL commands from `schema.sql` in phpMyAdmin / MySQL Workbench.

3. The schema includes:
   - `users` table with default admin (username: `admin`, password: `admin123`)
   - All business tables: customers, projects, measurements, materials, labour, attendance, quotations, expenses, payments
   - `login_attempts` table for brute-force protection

### 2. Configure Database Connection

Edit `config/db.php` with your database credentials:

```php
$DB_HOST = "localhost";           // or your DB host
$DB_USER = "your_db_username";
$DB_PASS = "your_db_password";
$DB_NAME = "paintpro_ai";
```

### 3. Web Server Configuration

#### Apache (.htaccess handles routing)
Ensure `mod_rewrite` is enabled and `AllowOverride All` is set for your document root.

#### Nginx
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/paintpro;
    index index.php home.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
    }

    # Deny access to sensitive files
    location ~ /(config|migrate_multiuser\.php) {
        deny all;
    }
}
```

### 4. File Permissions

```bash
chmod 644 config/db.php
chmod 644 config/auth.php
# Ensure the web server can read all PHP files
```

### 5. First Login & Multi-User Setup

1. Open `https://your-domain.com/paintpro/login.php`
2. Login with default credentials:
   - **Username**: `admin`
   - **Password**: `admin123`
3. **Immediately** run the migration: Visit `https://your-domain.com/paintpro/migrate_multiuser.php`
   - Enter your business name
   - Click "Run Setup" — this assigns all existing data to your account
   - Click "Delete Demo Accounts" to remove the default `admin`, `manager`, `user` accounts
4. **Delete `migrate_multiuser.php`** from your server for security

### 6. Create Your Own Account

1. Go to `https://your-domain.com/paintpro/signup.php`
2. Register with your own username/password
3. Login with your new credentials

---

## 🔐 Security Checklist

- [ ] Change default admin password immediately after first login
- [ ] Delete `migrate_multiuser.php` after running it
- [ ] Use HTTPS in production (SSL/TLS certificate)
- [ ] Set strong MySQL passwords
- [ ] Restrict database user privileges (no DROP, ALTER if possible)
- [ ] Keep PHP and MySQL updated
- [ ] Consider adding a WAF (Web Application Firewall)

---

## 📁 Project Structure

```
paintpro/
├── index.php                 # Dashboard (protected)
├── home.php                  # Public landing page
├── login.php                 # Login with brute-force protection
├── signup.php                # User registration
├── logout.php                # Logout handler
├── migrate_multiuser.php     # One-time setup (DELETE AFTER USE)
├── schema.sql                # Complete database schema
├── auth_schema.sql           # Auth-specific schema
├── attendance_schema.sql     # Attendance table schema
├── config/
│   ├── db.php                # Database connection (EDIT THIS)
│   ├── auth.php              # Authentication helpers
│   └── app.php               # App configuration
├── assets/
│   ├── custom.css            # Main stylesheet (glassmorphism design)
│   └── hero-bg.jpg           # Hero background image
├── includes_header.php       # Shared header + sidebar navigation
├── includes_footer.php       # Shared footer + scripts
├── attendance/               # NEW: Dedicated attendance folder
│   ├── record.php            # Record/edit attendance
│   ├── view.php              # View/filter all attendance records
│   ├── project_summary.php   # Labour cost summary per project
│   └── delete.php            # Delete attendance record
├── customers/
│   ├── add.php, list.php, delete.php
├── projects/
│   ├── add.php, list.php, delete.php
├── labour/
│   ├── add.php, list.php, delete.php
│   ├── attendance.php        # Legacy (redirects to new attendance/)
│   └── project_summary.php   # Legacy (redirects to new attendance/)
├── materials/
│   ├── add.php, list.php, delete.php
├── measurements/
│   ├── add.php, list.php, delete.php
├── quotations/
│   ├── create.php, list.php, view.php, delete.php
├── expenses/
│   ├── add.php, list.php, delete.php
├── payments/
│   ├── add.php, list.php, delete.php
├── reports/
│   └── profit.php
├── analytics/
│   └── profit.php
├── ml_models/                # Python ML models (optional)
│   ├── train_models.py
│   ├── predict.py
│   └── requirements.txt
├── ml_prep/
│   ├── export_data.php
│   └── predict.php
└── data_entry/
    ├── quick_project.php
    └── generate_sample_data.php
```

---

## 🔧 Key Features Implemented

### 1. Home Page (`home.php`)
- Professional landing page with hero section
- Services showcase (6 service cards: Interior, Exterior, Waterproofing, Textures, Colour Consultation, Repair)
- Why Choose Us features (Quality, On-Time, Transparent Pricing, Post-Care)
- Statistics bar (15+ Years, 500+ Projects, 200+ Clients, 50+ Workers)
- CTA section with smooth scroll
- Complete footer with contact info and social links
- Fully responsive, modern design matching app theme
- Scroll animations via IntersectionObserver

### 2. Secure Login (`login.php`)
- **Server-side brute-force protection**: After 3 failed attempts, locks out for 5 minutes
- Tracks by username + IP combination
- Clear "Please try again later" message with countdown
- Automatic cleanup of old failed attempts on successful login
- Password hashing with bcrypt (PHP `password_hash`/`password_verify`)
- Consistent design with signup page

### 3. User Registration (`signup.php`)
- Matching design to login page
- Validation: username (min 3 chars), password (min 6 chars), confirm password
- Optional email field
- Success message with link to login

### 4. Dashboard (`index.php`)
- **Key metrics**: Customers, Active Projects, Revenue, Net Profit
- **Secondary metrics**: Completed Projects, Pending Quotations, Workers, Monthly Attendance
- **Quick Actions** panel with common tasks (Add Customer, Create Project, Record Attendance, AI Predictor, etc.)
- **Recent Projects** table with status badges and quick actions
- **Smart Insights** panel with contextual recommendations
- All data scoped to logged-in user

### 5. Labour Attendance System (`attendance/` folder)
**New dedicated folder** with persistent storage:

| File | Purpose |
|------|---------|
| `record.php` | Record/edit attendance (worker, project, date, status, advance, notes) |
| `view.php` | Filterable, paginated list of all attendance records |
| `project_summary.php` | Labour cost summary per project (wages, advances, balance) |
| `delete.php` | Delete attendance records |

**Features:**
- Prevents duplicate entries (unique constraint on worker+project+date)
- Updates existing records if re-submitting same day
- Tracks who recorded each entry (`recorded_by` field)
- Filter by project, worker, date range, status
- Summary cards with total wages, advances, balance owed
- Worker-wise breakdown (present, half-day, absent, wages, advances, balance)
- Pagination for large datasets

### 6. Multi-User Data Isolation
- Every table has `owner_id` linking to `users.user_id`
- All queries automatically filter by current user
- Migration script assigns existing data to your account
- Demo accounts can be removed after setup

### 7. Enhanced Navigation
- Added Attendance and Labour Summary links to sidebar
- Updated role display in sidebar (shows actual role from database)
- Modern favicon and theme color

---

## 🛠 Troubleshooting

### "Database connection failed"
- Check `config/db.php` credentials
- Ensure MySQL server is running
- Verify database `paintpro_ai` exists
- Check firewall/security groups allow connection

### Login not working / redirects to login
- Run `migrate_multiuser.php` to add `owner_id` columns
- Ensure `session_start()` works (check PHP session.save_path permissions)
- Clear browser cookies

### "Too many failed attempts" on fresh install
- Wait 5 minutes or clear `login_attempts` table:
  ```sql
  TRUNCATE TABLE login_attempts;
  ```

### Attendance not saving
- Ensure `attendance` table has `recorded_by` column (run migration)
- Check unique constraint: one record per worker/project/date
- Verify `labour` and `projects` have data

### Styles not loading
- Verify `/paintpro/assets/custom.css` is accessible
- Check web server serves static files correctly
- Clear browser cache

---

## 📝 Database Maintenance

### Backup
```bash
mysqldump -u user -p paintpro_ai > backup_$(date +%F).sql
```

### Reset Login Attempts (if locked out)
```sql
DELETE FROM login_attempts WHERE username = 'your_username';
```

### Add Sample Data
Visit `/paintpro/data_entry/generate_sample_data.php` after login.

---

## 🤖 AI Cost Predictor (Optional)

Requires Python 3.8+:
```bash
cd ml_models
pip install -r requirements.txt
python train_models.py
```
Then visit `/paintpro/ml_prep/predict.php` in the app.

---

## 📄 License

Proprietary — Satish Pawar Enterprises. For internal use only.

---

**Need help?** Check the error logs in your web server (Apache: `/var/log/apache2/error.log`, Nginx: `/var/log/nginx/error.log`) and PHP error log.
# PaintPro AI — Professional Painting Business Management

A complete business management system for painting contractors with AI-powered cost prediction.

**Stack**: PHP 8+ • MySQL 8+ • Bootstrap 5 • Custom Glassmorphism Design • Python ML (optional)

---

## ✨ Features

### 🏠 Public Website (`home.php`)
- Professional landing page with hero, services, stats, testimonials
- 6 service offerings: Interior, Exterior, Waterproofing, Textures, Colour Consultation, Repair
- Why Choose Us: Quality, On-Time, Transparent Pricing, Post-Care
- Statistics bar: 15+ Years, 500+ Projects, 200+ Clients, 50+ Workers
- Fully responsive with smooth scroll animations

### 🔐 Authentication System
- **Login (`login.php`)** with server-side brute-force protection
  - 3 failed attempts → 5 minute lockout (by username + IP)
  - Clear "Please try again later" message with countdown
  - Bcrypt password hashing
- **Registration (`signup.php`)** with validation
  - Username (min 3), password (min 6), confirm password
  - Optional email, success redirect to login
- **Session management** with role-based access (Admin/Manager/User)

### 📊 Dashboard (`index.php`)
- Key metrics: Customers, Active Projects, Revenue, Net Profit
- Secondary: Completed Projects, Pending Quotations, Workers, Monthly Attendance
- Quick Actions: Add Customer, Create Project, Record Attendance, AI Predictor, etc.
- Recent Projects table with status badges and quick links
- Smart Insights panel with contextual recommendations

### 👥 Customer Management
- Add/Search/Delete customers
- Property type (Residential/Commercial)
- Linked to projects

### 🚀 Project Management
- Full pipeline: Enquiry → Site Visit → Quotation → Approved → Work Started → In Progress → Completed → Payment Completed
- Area tracking, quotation amounts
- Linked measurements, expenses, payments, attendance

### 📐 Measurements
- Per-room calculator with live preview
- Auto-updates project total area
- Door/window deductions

### 📄 Quotations
- Auto-estimates materials from measurements
- Editable labour, transport, misc, profit margin
- Line-item breakdown, print-ready view
- Multiple quotations per project

### 👷 Labour & Attendance (`attendance/` folder)
- **Worker management**: Add workers with skills, daily rates
- **Attendance recording** (`record.php`):
  - Worker, project, date, status (Present/Half Day/Absent)
  - Advance paid, notes, recorded-by tracking
  - Prevents duplicates (unique constraint)
- **Attendance viewing** (`view.php`):
  - Filter by project, worker, date range, status
  - Pagination (20 per page)
  - Summary cards: Total wages, advances, balance
- **Project Labour Summary** (`project_summary.php`):
  - Worker-wise breakdown (present, half, absent, wages, advances, balance)
  - Project totals for quotation labour cost

### 📦 Materials
- Catalog with stock levels
- Brand, unit, price, coverage per unit
- Quick restock

### 💰 Expenses & Payments
- Per-project logging with categories
- Payment types: Advance/Partial/Final
- Outstanding balance tracking

### 📈 Reports & Analytics
- Profit report (revenue - expenses)
- Per-project and overall
- Analytics dashboard with charts

### 🤖 AI Cost Predictor (Optional)
- Python ML models (Random Forest + Linear Regression)
- Predicts cost, duration, profit from area/rooms/type
- Train on your own completed project data

---

## 📋 Requirements

- **PHP** 8.0+ (mysqli, session, json)
- **MySQL/MariaDB** 5.7+ or 8.0+
- **Web Server**: Apache (mod_rewrite) or Nginx
- **HTTPS** recommended for production

---

## 🚀 Installation

### 1. Database Setup

```sql
CREATE DATABASE paintpro_ai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
mysql -u your_user -p paintpro_ai < schema.sql
```

### 2. Configure Database

Edit `config/db.php`:
```php
$DB_HOST = "localhost";
$DB_USER = "your_db_username";
$DB_PASS = "your_db_password";
$DB_NAME = "paintpro_ai";
```

### 3. Web Server

**Apache**: Ensure `mod_rewrite` enabled, `AllowOverride All`

**Nginx**:
```nginx
server {
    listen 80;
    root /path/to/paintpro;
    index index.php home.php;

    location / { try_files $uri $uri/ /index.php?$query_string; }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
    }

    location ~ /(config|migrate_multiuser\.php) { deny all; }
}
```

### 4. First Login & Setup

1. Visit `https://paintproai.page.gd/paintpro/login.php`
2. Default credentials: `admin` / `admin123`
3. **Run migration**: `https://paintproai.page.gd/paintpro/migrate_multiuser.php`
   - Enter business name → Click "Run Setup"
   - Click "Delete Demo Accounts"
4. **DELETE `migrate_multiuser.php`** from server
5. Create your account at `https://paintproai.page.gd/paintpro/login.php`

---

## 🔐 Security Notes

- All queries use prepared statements (SQL injection prevention)
- Passwords hashed with bcrypt (`PASSWORD_BCRYPT`)
- Session-based auth with `requireLogin()` on all protected pages
- Brute-force protection: 3 attempts → 5 min lockout (server-side)
- Data isolation via `owner_id` on every table
- Delete `migrate_multiuser.php` after use!

---

## 📁 Project Structure

```
paintpro/
├── index.php                 # Dashboard
├── home.php                  # Public landing page
├── login.php                 # Secure login
├── signup.php                # Registration
├── logout.php                # Logout
├── migrate_multiuser.php     # One-time setup (DELETE AFTER USE)
├── schema.sql                # Full database schema
├── auth_schema.sql           # Auth tables
├── attendance_schema.sql     # Attendance table
├── config/
│   ├── db.php                # DB config (EDIT THIS)
│   ├── auth.php              # Auth helpers
│   └── app.php               # App config
├── assets/
│   ├── custom.css            # Glassmorphism design system
│   └── hero-bg.jpg
├── includes_header.php       # Header + sidebar nav
├── includes_footer.php       # Footer + scripts
├── attendance/               # Dedicated attendance folder
│   ├── record.php            # Record/edit attendance
│   ├── view.php              # Filterable attendance list
│   ├── project_summary.php   # Labour cost summary
│   └── delete.php            # Delete attendance
├── customers/
│   ├── add.php, list.php, delete.php
├── projects/
│   ├── add.php, list.php, delete.php
├── labour/
│   ├── add.php, list.php, delete.php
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
├── ml_models/                # Python ML (optional)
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

## 🛠 Troubleshooting

| Issue | Solution |
|-------|----------|
| Database connection failed | Check `config/db.php`, MySQL running, DB exists |
| Redirects to login | Run `migrate_multiuser.php`, check session permissions |
| "Too many failed attempts" | Wait 5 min or `TRUNCATE login_attempts;` |
| Attendance not saving | Run migration for `recorded_by` column, check unique constraint |
| Styles not loading | Verify `/paintpro/assets/custom.css` accessible |

---

## 📝 Database Maintenance

```bash
# Backup
mysqldump -u user -p paintpro_ai > backup_$(date +%F).sql

# Reset login lockout
DELETE FROM login_attempts WHERE username = 'your_username';
```

---

## 🤖 AI Predictor Setup (Optional)

```bash
cd ml_models
pip install -r requirements.txt
python train_models.py
```
Then visit `/paintpro/ml_prep/predict.php`

---

## 📄 License

Proprietary — Satish Pawar Enterprises. Internal use only.

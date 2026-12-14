# PaintPro AI — Starter

Core stack: PHP + MySQL + Bootstrap 5 (matches your CEP project stack)

## Setup (using XAMPP/WAMP/MAMP)

1. Install XAMPP (or WAMP) and start Apache + MySQL.
2. Copy this `paintpro` folder into `htdocs/` (XAMPP) or `www/` (WAMP).
3. Open phpMyAdmin → Import → select `schema.sql`. This creates the `paintpro_ai`
   database with all tables and a few sample materials.
4. Edit `config/db.php` if your MySQL username/password differ from the defaults
   (root / no password is standard for local XAMPP).
5. Visit `http://localhost/paintpro/index.php`

## What's working right now

- Sidebar-based UI with a custom design system (`assets/custom.css`) — Fraunces
  serif for headings, Inter for body/data, a teal/ochre/brick paint-swatch
  palette instead of default Bootstrap blue.
- Dashboard with live stats (customers, active projects, revenue, profit)
- Customers — add/search
- Projects — add/list, status pipeline, linked to a customer
- Measurements — per-room area calculator (live preview), auto-updates project total area
- Quotations — auto-estimates materials from area, editable labour/transport/misc/margin,
  saves a line-item breakdown, generates a print-ready quotation page
- Labour — workers + daily rates, per-project attendance log with wage/advance totals
- Materials — catalog with stock levels and quick restock
- Expenses — logged per project, filterable, running total
- Payments — logged per project (advance/partial/final), shows outstanding balance
- Profit Report — revenue minus expenses, per project and overall

## What's left

1. **ML layer (Phase 6)** — once you have 10-20 real completed projects, export
   the data (a simple `SELECT` → CSV works fine) and train in Python/Scikit-learn
   separately from the PHP app. Keep it as its own small script/notebook — you
   don't need to merge Python into the PHP app for a college demo; showing the
   trained model's predictions alongside the app is enough.
2. **Polish (optional)** — role-based login, before/after project photos,
   PDF export via a library instead of browser print, WhatsApp templates.

## Notes

- Table names/fields exactly match the schema in your roadmap PDF, so the report
  diagrams (ER diagram, DB design section) can reference this schema directly.
- All forms use prepared statements (like your CEP project) — keep that pattern
  for every new module, examiners will likely ask about SQL injection prevention.

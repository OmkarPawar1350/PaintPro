<?php
// Login check runs BEFORE any HTML is sent (needed for redirects to work)
require_once __DIR__ . "/config/auth.php";
requireLogin();

$displayName = htmlspecialchars(getUserName(), ENT_QUOTES, 'UTF-8');
$initial     = strtoupper(substr(getUserName(), 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="PaintPro AI - Modern painting business management system with AI-powered cost prediction">
<meta name="theme-color" content="#0D9488">
<title>PaintPro AI</title>

<!-- Preconnect for performance -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://cdn.jsdelivr.net">

<!-- Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<!-- Custom styles -->
<link href="/paintpro/assets/custom.css" rel="stylesheet">

<!-- PWA Manifest -->
<link rel="manifest" href="/paintpro/manifest.json">

<!-- Favicon -->
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect fill='%230D9488' width='100' height='100'/><text y='75' font-size='70' fill='white'>🎨</text></svg>">

<!-- Mobile layout: on phones the sidebar becomes a slide-in menu -->
<style>
.mobile-topbar, .sidebar-backdrop { display: none; }

/* Decorative background layers must never block clicks */
body::before, body::after,
.app-shell::before, .app-shell::after,
.main-content::before, .main-content::after { pointer-events: none !important; }
.main-content { position: relative; z-index: 1; }

@media (max-width: 991.98px) {
  html, body { overflow-x: hidden; }

  /* Top bar with menu button */
  .mobile-topbar {
    display: flex;
    align-items: center;
    gap: 12px;
    position: fixed;
    top: 0; left: 0; right: 0;
    height: 56px;
    padding: 0 14px;
    background: #0F172A;
    color: #fff;
    z-index: 1040;
    box-shadow: 0 2px 10px rgba(0,0,0,0.25);
  }
  .mobile-topbar .menu-btn {
    width: 40px; height: 40px;
    border: 0; border-radius: 10px;
    background: rgba(255,255,255,0.1);
    color: #fff;
    font-size: 1.4rem;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer;
  }
  .mobile-topbar .menu-btn:focus-visible { outline: 3px solid #FBBF24; outline-offset: 2px; }
  .mobile-topbar .topbar-title {
    font-family: 'Fraunces', serif;
    font-weight: 700;
    font-size: 1.2rem;
  }

  /* Stack layout: sidebar leaves the page flow */
  .app-shell { display: block !important; z-index: auto !important; position: static !important; }
  .main-content {
    margin-left: 0 !important;
    width: 100% !important;
    max-width: 100% !important;
    padding: 72px 14px 24px !important;
  }

  /* Sidebar slides in from the left */
  .sidebar {
    position: fixed !important;
    top: 0; left: 0; bottom: 0;
    width: 280px;
    max-width: 85vw;
    height: 100% !important;
    overflow-y: auto;
    transform: translateX(-100%);
    transition: transform 0.25s ease;
    z-index: 1060;

    /* Force a vertical menu (older styles may make it a horizontal strip) */
    display: flex !important;
    flex-direction: column !important;
    flex-wrap: nowrap !important;
    align-items: stretch !important;
    justify-content: flex-start !important;
    padding: 0 !important;
  }
  .sidebar.open { transform: translateX(0); }
  .sidebar > * {
    position: static !important;
    width: 100% !important;
    max-width: 100% !important;
    flex-shrink: 0;
  }
  .sidebar .sidebar-nav {
    display: flex !important;
    flex-direction: column !important;
    flex: 1 1 auto;
    height: auto !important;
    max-height: none !important;
    overflow: visible !important;
    padding: 8px 12px;
  }
  .sidebar .sidebar-nav a { white-space: nowrap; }

  .sidebar-backdrop {
    position: fixed; inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 1050;
  }
  .sidebar-backdrop.show { display: block; }

  /* Wide tables scroll sideways instead of breaking the page */
  .main-content table { display: block; overflow-x: auto; white-space: nowrap; }

  /* Smaller headings on phones */
  .main-content h2 { font-size: 1.8rem !important; }
}

@media (prefers-reduced-motion: reduce) {
  .sidebar { transition: none; }
}
</style>
</head>
<body>

<!-- Phone-only top bar -->
<div class="mobile-topbar">
  <button type="button" class="menu-btn" id="menuBtn" aria-label="Open menu" aria-expanded="false" aria-controls="sidebar">
    <i class="bi bi-list"></i>
  </button>
  <span class="topbar-title">PaintPro AI</span>
</div>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<div class="app-shell">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <div class="swatch-strip"><span></span><span></span><span></span></div>
      <h1>PaintPro AI</h1>
      <div class="tagline">Satish Pawar Enterprises</div>
    </div>
    <nav class="sidebar-nav">
      <a href="/paintpro/index.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
      <a href="/paintpro/customers/list.php"><i class="bi bi-people me-2"></i>Customers</a>
      <a href="/paintpro/projects/list.php"><i class="bi bi-briefcase me-2"></i>Projects</a>
      <a href="/paintpro/attendance/view.php"><i class="bi bi-calendar-check me-2"></i>Attendance</a>
      <a href="/paintpro/attendance/project_summary.php"><i class="bi bi-clipboard-data me-2"></i>Labour Summary</a>
      <a href="/paintpro/labour/list.php"><i class="bi bi-person-gear me-2"></i>Workers</a>
      <a href="/paintpro/materials/list.php"><i class="bi bi-box-seam me-2"></i>Materials</a>
      <a href="/paintpro/expenses/list.php"><i class="bi bi-receipt me-2"></i>Expenses</a>
      <a href="/paintpro/payments/list.php"><i class="bi bi-credit-card me-2"></i>Payments</a>
      <a href="/paintpro/reports/profit.php"><i class="bi bi-file-earmark-bar-graph me-2"></i>Profit Report</a>
      <a href="/paintpro/quotations/list.php"><i class="bi bi-file-earmark-text me-2"></i>Quotations</a>
      <hr style="border-color: rgba(255,255,255,0.1); margin: 8px 12px;">
      <a href="/paintpro/analytics/profit.php" style="color: #FBBF24; background: rgba(251, 191, 36, 0.1); border-radius: 10px;">
        <i class="bi bi-bar-chart-fill me-2"></i>Analytics
        <span class="ms-auto badge" style="background: rgba(251,191,36,0.2); color: #FBBF24; font-size:0.7rem; padding:3px 8px; border-radius:20px;">PRO</span>
      </a>
      <a href="/paintpro/ml_prep/predict.php" style="color: #A78BFA; background: rgba(167, 139, 250, 0.1); border-radius: 10px;">
        <i class="bi bi-robot me-2"></i>AI Predictor
        <span class="ms-auto badge" style="background: rgba(167,139,250,0.2); color: #A78BFA; font-size:0.7rem; padding:3px 8px; border-radius:20px;">AI</span>
      </a>
      <a href="/paintpro/data_entry/quick_project.php" style="color: #F87171; background: rgba(248, 113, 113, 0.1); border-radius: 10px;">
        <i class="bi bi-lightning-fill me-2"></i>Quick Entry
      </a>
    </nav>
    <div style="padding: 16px 20px; border-top: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2);">
      <div style="display:flex; align-items:center; gap:10px; margin-bottom:12px;">
        <div style="width:36px; height:36px; border-radius:50%; background: linear-gradient(135deg, #0D9488 0%, #8B5CF6 100%); display:flex; align-items:center; justify-content:center; font-size:1rem; font-weight:700; color:white; flex-shrink:0;">
          <?= $initial ?>
        </div>
        <div>
          <div style="color:#fff; font-size:0.875rem; font-weight:600; line-height:1.2;"><?= $displayName ?></div>
          <div style="color:#94A3B8; font-size:0.75rem;"><?= htmlspecialchars(getUserRole()) ?></div>
        </div>
      </div>
      <a href="/paintpro/logout.php" class="btn btn-sm w-100"
         style="background:rgba(239,68,68,0.15); color:#F87171; border:1px solid rgba(239,68,68,0.3); border-radius:8px; font-weight:600; transition:all 0.3s ease;"
         onmouseover="this.style.background='rgba(239,68,68,0.3)'"
         onmouseout="this.style.background='rgba(239,68,68,0.15)'">
        <i class="bi bi-box-arrow-right me-1"></i> Sign Out
      </a>
    </div>
  </aside>

  <main class="main-content">

<script>
// Open / close the menu on phones
(function () {
  var btn = document.getElementById('menuBtn');
  var sidebar = document.getElementById('sidebar');
  var backdrop = document.getElementById('sidebarBackdrop');
  if (!btn || !sidebar || !backdrop) return;

  function setOpen(open) {
    sidebar.classList.toggle('open', open);
    backdrop.classList.toggle('show', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  btn.addEventListener('click', function () { setOpen(!sidebar.classList.contains('open')); });
  backdrop.addEventListener('click', function () { setOpen(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
  sidebar.addEventListener('click', function (e) { if (e.target.closest('a')) setOpen(false); });
})();
</script>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Satish Pawar Enterprises - Professional Painting & Waterproofing Services in Mumbai">
<title>Satish Pawar Enterprises | Professional Painting Services</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect fill='%23D97706' width='100' height='100'/><text y='75' font-size='70' fill='white'>🎨</text></svg>">

<style>
:root {
  --primary: #D97706; /* Warm Ochre */
  --primary-dark: #B45309;
  --primary-light: #FEF3C7;
  --secondary: #0F766E; /* Teal Accent */
  --ink: #1C1917;
  --ink-soft: #44403C;
  --bg-light: #FAFAF9;
  --bg-white: #FFFFFF;
  --border: #E7E5E4;
  --text-muted: #78716C;
}

*, *::before, *::after { box-sizing: border-box; }

body {
  font-family: 'Inter', sans-serif;
  color: var(--ink);
  background: var(--bg-light);
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

h1, h2, h3, h4, h5, .serif {
  font-family: 'Fraunces', serif;
}

/* Navbar */
.navbar {
  background: rgba(255, 255, 255, 0.98);
  backdrop-filter: blur(12px);
  box-shadow: 0 2px 20px rgba(0,0,0,0.04);
  padding: 14px 0;
  border-bottom: 1px solid var(--border);
}
.navbar-brand {
  font-family: 'Fraunces', serif;
  font-weight: 800;
  font-size: 1.5rem;
  color: var(--ink) !important;
  display: flex;
  align-items: center;
  gap: 10px;
}
.navbar-brand .logo-icon {
  width: 40px; height: 40px;
  background: var(--primary);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.25rem;
  color: white;
}
.nav-link {
  font-weight: 600;
  color: var(--ink-soft) !important;
  padding: 8px 16px !important;
  border-radius: 8px;
  transition: all 0.2s;
}
.nav-link:hover { color: var(--primary) !important; background: var(--primary-light); }
.btn-login {
  background: var(--ink);
  color: #fff;
  font-weight: 600;
  padding: 10px 22px;
  border-radius: 8px;
  text-decoration: none;
  transition: all 0.2s;
  border: 2px solid var(--ink);
}
.btn-login:hover {
  background: var(--primary);
  border-color: var(--primary);
  color: #fff;
  transform: translateY(-1px);
}

/* Hero Section */
.hero {
  position: relative;
  padding: 100px 0;
  background: url('assets/hero-bg.jpg') center/cover no-repeat;
  color: white;
}
.hero::before {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(90deg, rgba(28,25,23,0.9) 0%, rgba(28,25,23,0.7) 40%, rgba(28,25,23,0.2) 100%);
}
.hero .container { position: relative; z-index: 1; }
.hero h1 {
  font-size: clamp(2.5rem, 5vw, 4rem);
  font-weight: 900;
  line-height: 1.1;
  margin-bottom: 24px;
  text-shadow: 0 4px 20px rgba(0,0,0,0.3);
}
.hero p {
  font-size: 1.15rem;
  color: #D6D3D1;
  max-width: 550px;
  margin-bottom: 36px;
  line-height: 1.7;
}
.btn-hero {
  background: var(--primary);
  color: #fff;
  font-size: 1.05rem;
  font-weight: 700;
  padding: 16px 36px;
  border-radius: 10px;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 10px;
  transition: all 0.2s;
  box-shadow: 0 4px 20px rgba(217, 119, 6, 0.3);
}
.btn-hero:hover {
  background: var(--primary-dark);
  color: #fff;
  transform: translateY(-2px);
  box-shadow: 0 8px 28px rgba(217, 119, 6, 0.4);
}
.btn-hero-outline {
  background: transparent;
  color: #fff;
  font-size: 1.05rem;
  font-weight: 700;
  padding: 16px 36px;
  border-radius: 10px;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 10px;
  border: 2px solid rgba(255,255,255,0.4);
  transition: all 0.2s;
  margin-left: 16px;
}
.btn-hero-outline:hover {
  background: rgba(255,255,255,0.1);
  border-color: #fff;
  color: #fff;
}

/* Stats Bar */
.stats-bar {
  background: var(--ink);
  color: white;
  padding: 48px 0;
  margin-top: -40px;
  position: relative;
  z-index: 10;
  border-radius: 24px 24px 0 0;
}
.stat-item {
  text-align: center;
  padding: 0 16px;
}
.stat-number {
  font-family: 'Fraunces', serif;
  font-size: clamp(2rem, 4vw, 3rem);
  font-weight: 800;
  color: #FBBF24;
  line-height: 1;
  margin-bottom: 6px;
}
.stat-label {
  font-size: 0.9rem;
  color: #A8A29E;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  font-weight: 600;
}

/* Sections */
.section-padding { padding: 100px 0; }
.section-title {
  text-align: center;
  margin-bottom: 60px;
  max-width: 700px;
  margin-left: auto;
  margin-right: auto;
}
.section-title h2 {
  font-size: clamp(2rem, 4vw, 2.75rem);
  font-weight: 800;
  margin-bottom: 16px;
  color: var(--ink);
}
.section-title p {
  color: var(--text-muted);
  font-size: 1.1rem;
  line-height: 1.6;
}

/* Service Cards */
.service-card {
  background: var(--bg-white);
  border-radius: 20px;
  padding: 48px 40px;
  box-shadow: 0 8px 32px rgba(0,0,0,0.04);
  transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  height: 100%;
  border: 1px solid var(--border);
  position: relative;
  overflow: hidden;
}
.service-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 4px;
  background: linear-gradient(90deg, var(--primary), var(--secondary));
  transform: scaleX(0);
  transform-origin: left;
  transition: transform 0.4s ease;
}
.service-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 20px 48px rgba(0,0,0,0.08);
  border-color: var(--primary);
}
.service-card:hover::before {
  transform: scaleX(1);
}
.service-icon {
  width: 72px; height: 72px;
  background: var(--primary-light);
  color: var(--primary);
  border-radius: 18px;
  display: flex; align-items: center; justify-content: center;
  font-size: 2.25rem;
  margin-bottom: 24px;
  transition: all 0.3s;
}
.service-card:hover .service-icon {
  background: var(--primary);
  color: white;
  transform: scale(1.05);
}
.service-card h3 { font-size: 1.5rem; font-weight: 700; margin-bottom: 16px; color: var(--ink); }
.service-card p { color: var(--ink-soft); line-height: 1.7; margin: 0; font-size: 1rem; }

/* Features Section */
.features-section { background: var(--bg-white); }
.feature-item {
  text-align: center;
  padding: 32px 24px;
}
.feature-icon {
  width: 64px; height: 64px;
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
  border-radius: 16px;
  display: inline-flex; align-items: center; justify-content: center;
  font-size: 1.75rem;
  margin-bottom: 20px;
  box-shadow: 0 8px 24px rgba(217, 119, 6, 0.3);
}
.feature-item h4 { font-size: 1.25rem; font-weight: 700; margin-bottom: 12px; }
.feature-item p { color: var(--text-muted); margin: 0; line-height: 1.6; }

/* CTA Section */
.cta-section {
  background: linear-gradient(135deg, var(--ink) 0%, #2D2A27 100%);
  color: white;
  padding: 100px 0;
  position: relative;
  overflow: hidden;
}
.cta-section::before {
  content: '';
  position: absolute;
  top: -50%; right: -20%;
  width: 800px; height: 800px;
  background: radial-gradient(circle, rgba(217, 119, 6, 0.15) 0%, transparent 70%);
  border-radius: 50%;
  pointer-events: none;
}
.cta-section .container { position: relative; z-index: 1; }
.cta-section h2 { font-size: clamp(2rem, 4vw, 3rem); font-weight: 800; margin-bottom: 16px; }
.cta-section p { color: #D6D3D1; font-size: 1.15rem; max-width: 600px; margin: 0 auto 32px; line-height: 1.7; }
.btn-cta {
  background: var(--primary);
  color: #fff;
  font-size: 1.1rem;
  font-weight: 700;
  padding: 18px 44px;
  border-radius: 10px;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 12px;
  transition: all 0.2s;
  box-shadow: 0 6px 28px rgba(217, 119, 6, 0.4);
}
.btn-cta:hover { background: var(--primary-dark); color: #fff; transform: translateY(-2px); }

/* Footer */
footer {
  background: #0C0A09;
  color: #A8A29E;
  padding: 70px 0 30px;
  margin-top: auto;
}
footer h4 { color: #fff; font-family: 'Inter', sans-serif; font-weight: 700; margin-bottom: 24px; font-size: 1.1rem; }
footer .brand-name { font-family: 'Fraunces', serif; font-size: 1.75rem; color: var(--primary); margin-bottom: 12px; }
footer ul { list-style: none; padding: 0; }
footer ul li { margin-bottom: 14px; }
footer a { color: #A8A29E; text-decoration: none; transition: color 0.2s; display: inline-flex; align-items: center; gap: 8px; }
footer a:hover { color: var(--primary); }
footer .social-links a {
  width: 40px; height: 40px;
  background: rgba(255,255,255,0.05);
  border-radius: 10px;
  display: inline-flex; align-items: center; justify-content: center;
  color: #A8A29E;
  transition: all 0.2s;
}
footer .social-links a:hover { background: var(--primary); color: #fff; }
footer hr { border-color: #1C1917; margin: 40px 0 24px; }

/* Scroll animations */
@keyframes fadeUp {
  from { opacity: 0; transform: translateY(30px); }
  to { opacity: 1; transform: translateY(0); }
}
.animate-in { animation: fadeUp 0.8s ease-out both; }
.delay-1 { animation-delay: 0.1s; }
.delay-2 { animation-delay: 0.2s; }
.delay-3 { animation-delay: 0.3s; }
.delay-4 { animation-delay: 0.4s; }

/* Responsive */
@media (max-width: 768px) {
  .hero { padding: 80px 0; }
  .btn-hero-outline { margin-left: 0; margin-top: 16px; }
  .stats-bar { border-radius: 16px 16px 0 0; margin-top: -24px; padding: 32px 0; }
  .service-card { padding: 36px 28px; }
  .section-padding { padding: 70px 0; }
}
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg sticky-top">
  <div class="container">
    <a class="navbar-brand" href="#home">
      <span class="logo-icon"><i class="bi bi-paint-bucket"></i></span> PaintPro
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navLinks" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navLinks">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="#services">Services</a></li>
        <li class="nav-item"><a class="nav-link" href="#features">Why Us</a></li>
        <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
      </ul>
      <a href="login.php" class="btn-login ms-lg-3"><i class="bi bi-person-fill me-2"></i> Sign In</a>
      <a href="login.php?tab=register" class="btn-login ms-lg-2" style="background:var(--primary);border-color:var(--primary)"><i class="bi bi-person-plus-fill me-2"></i> Register</a>
      <a href="login.php" class="btn-login ms-lg-2"><i class="bi bi-lock-fill me-2"></i> Staff Portal</a>
    </div>
  </div>
</nav>

<!-- Hero -->
<section id="home" class="hero">
  <div class="container">
    <div class="row">
      <div class="col-lg-7">
        <h1 class="animate-in">Transform Your Space With Perfect Colors</h1>
        <p class="animate-in delay-1">Satish Pawar Enterprises delivers premium residential and commercial painting services. We combine precision, quality materials, and expert craftsmanship for flawless finishes.</p>
        <div class="animate-in delay-2">
          <a href="#services" class="btn-hero"><i class="bi bi-arrow-right-circle"></i> Explore Services</a>
          <a href="#contact" class="btn-hero-outline"><i class="bi bi-telephone"></i> Get a Quote</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Stats Bar -->
<div class="stats-bar animate-in delay-3">
  <div class="container">
    <div class="row">
      <div class="col-6 col-md-3">
        <div class="stat-item">
          <div class="stat-number">15+</div>
          <div class="stat-label">Years Experience</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-item">
          <div class="stat-number">500+</div>
          <div class="stat-label">Projects Completed</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-item">
          <div class="stat-number">200+</div>
          <div class="stat-label">Happy Clients</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-item">
          <div class="stat-number">50+</div>
          <div class="stat-label">Skilled Workers</div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Services -->
<section id="services" class="section-padding">
  <div class="container">
    <div class="section-title animate-in">
      <h2>Professional Painting Services</h2>
      <p>Delivering excellence in every coat — from surface preparation to final finish.</p>
    </div>
    <div class="row g-4">
      <div class="col-lg-4 col-md-6">
        <div class="service-card animate-in delay-1">
          <div class="service-icon"><i class="bi bi-house-door-fill"></i></div>
          <h3>Interior Painting</h3>
          <p>Complete interior transformation with premium emulsions, enamels, and textures. We handle wall prep, putty, primer, and flawless coating with zero mess.</p>
        </div>
      </div>
      <div class="col-lg-4 col-md-6">
        <div class="service-card animate-in delay-2">
          <div class="service-icon"><i class="bi bi-building-fill"></i></div>
          <h3>Exterior Painting</h3>
          <p>Weather-resistant exterior coatings using Asian Paints Apex, Dulux Weathershield, and Berger WeatherCoat. Protects against rain, UV, and pollution.</p>
        </div>
      </div>
      <div class="col-lg-4 col-md-6">
        <div class="service-card animate-in delay-3">
          <div class="service-icon"><i class="bi bi-droplet-fill"></i></div>
          <h3>Waterproofing</h3>
          <p>Advanced solutions for terraces, bathrooms, basements, and exterior walls. Dr. Fixit, Fosroc, and Sika systems with 10-year warranty options.</p>
        </div>
      </div>
      <div class="col-lg-4 col-md-6">
        <div class="service-card animate-in delay-4">
          <div class="service-icon"><i class="bi bi-brush-fill"></i></div>
          <h3>Textures & Finishes</h3>
          <p>Designer wall textures — stucco, marble finish, metallic, suede, and canvas effects. Create signature accent walls that define your space.</p>
        </div>
      </div>
      <div class="col-lg-4 col-md-6">
        <div class="service-card animate-in delay-1">
          <div class="service-icon"><i class="bi bi-palette"></i></div>
          <h3>Colour Consultation</h3>
          <p>Expert colour guidance with Asian Paints ColourNext, Dulux Visualizer, and custom shade matching. Digital previews before you commit.</p>
        </div>
      </div>
      <div class="col-lg-4 col-md-6">
        <div class="service-card animate-in delay-2">
          <div class="service-icon"><i class="bi bi-tools"></i></div>
          <h3>Repair & Maintenance</h3>
          <p>Crack repair, dampness treatment, efflorescence removal, and periodic maintenance contracts to keep your property looking fresh year-round.</p>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Why Choose Us -->
<section id="features" class="features-section section-padding">
  <div class="container">
    <div class="section-title animate-in">
      <h2>Why Choose PaintPro</h2>
      <p>Quality, reliability, and transparency — the pillars of every project we deliver.</p>
    </div>
    <div class="row g-4">
      <div class="col-md-3">
        <div class="feature-item animate-in delay-1">
          <div class="feature-icon"><i class="bi bi-shield-check"></i></div>
          <h4>Quality Assured</h4>
          <p>ISO-standard processes with branded materials only — Asian Paints, Berger, Dulux, Dr. Fixit.</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="feature-item animate-in delay-2">
          <div class="feature-icon"><i class="bi bi-calendar-check"></i></div>
          <h4>On-Time Delivery</h4>
          <p>Realistic timelines, daily progress updates, and dedicated project supervisors on every site.</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="feature-item animate-in delay-3">
          <div class="feature-icon"><i class="bi bi-cash-stack"></i></div>
          <h4>Transparent Pricing</h4>
          <p>Detailed quotations with itemised costs — no hidden charges, no surprise invoices.</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="feature-item animate-in delay-4">
          <div class="feature-icon"><i class="bi bi-heart-pulse"></i></div>
          <h4>Post-Care Support</h4>
          <p>Free touch-up within 6 months, maintenance guidance, and priority service for repeat clients.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
  <div class="container text-center">
    <h2 class="animate-in">Ready to Transform Your Space?</h2>
    <p class="animate-in delay-1">Get a free site inspection and detailed quotation. Our experts will assess your property and recommend the best solution for your budget and style.</p>
    <a href="#contact" class="btn-cta animate-in delay-2"><i class="bi bi-calendar-plus"></i> Schedule Free Inspection</a>
  </div>
</section>

<!-- Contact / Footer -->
<footer id="contact">
  <div class="container">
    <div class="row gy-5">
      <div class="col-lg-5">
        <div class="brand-name">PaintPro</div>
        <p style="max-width:320px; line-height:1.7;">Satish Pawar Enterprises — Mumbai's trusted name in professional painting & waterproofing since 2009. Quality materials, skilled craftsmanship, and transparent service.</p>
        <div class="social-links mt-4">
          <a href="#" aria-label="WhatsApp"><i class="bi bi-whatsapp" style="font-size:1.25rem;"></i></a>
          <a href="#" aria-label="Instagram"><i class="bi bi-instagram" style="font-size:1.25rem;"></i></a>
          <a href="#" aria-label="Facebook"><i class="bi bi-facebook" style="font-size:1.25rem;"></i></a>
          <a href="#" aria-label="Phone"><i class="bi bi-telephone" style="font-size:1.25rem;"></i></a>
        </div>
      </div>
      <div class="col-lg-3">
        <h4>Services</h4>
        <ul>
          <li><a href="#services"><i class="bi bi-chevron-right"></i> Interior Painting</a></li>
          <li><a href="#services"><i class="bi bi-chevron-right"></i> Exterior Painting</a></li>
          <li><a href="#services"><i class="bi bi-chevron-right"></i> Waterproofing</a></li>
          <li><a href="#services"><i class="bi bi-chevron-right"></i> Textures & Finishes</a></li>
        </ul>
      </div>
      <div class="col-lg-4">
        <h4>Contact Us</h4>
        <ul>
          <li><i class="bi bi-geo-alt me-2"></i> Andheri West, Mumbai, Maharashtra 400058</li>
          <li><i class="bi bi-telephone me-2"></i> <a href="tel:+919876543210">+91 98765 43210</a></li>
          <li><i class="bi bi-envelope me-2"></i> <a href="mailto:contact@paintpro.in">contact@paintpro.in</a></li>
          <li><i class="bi bi-clock me-2"></i> Mon–Sat: 9:00 AM – 7:00 PM</li>
        </ul>
      </div>
    </div>
    <hr>
    <div class="row align-items-center">
      <div class="col-md-6">
        <small>&copy; <?= date('Y') ?> Satish Pawar Enterprises. All rights reserved.</small>
      </div>
      <div class="col-md-6 text-md-end">
        <a href="login.php" class="btn btn-sm btn-outline-secondary" style="border-color:#44403C; color:#A8A29E;">
           <i class="bi bi-person-fill me-1"></i> Sign In</a> &nbsp;<a href="login.php?tab=register" style="color:#FBBF24;text-decoration:none;font-weight:600"><i class="bi bi-person-plus me-1"></i>Register
        </a>
      </div>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Intersection Observer for scroll animations
const observer = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('animate-in');
      observer.unobserve(entry.target);
    }
  });
}, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

document.querySelectorAll('.service-card, .feature-item, .section-title, .hero h1, .hero p, .hero .btn-hero, .hero .btn-hero-outline, .stats-bar .stat-item, .cta-section h2, .cta-section p, .cta-section .btn-cta').forEach(el => observer.observe(el));

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
  anchor.addEventListener('click', function (e) {
    const target = document.querySelector(this.getAttribute('href'));
    if (target) {
      e.preventDefault();
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
});
</script>
</body>
</html>
<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/config/auth.php";

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    header("Location: /paintpro/index.php");
    exit;
}

$error = "";
$success = "";
$username = "";
$full_name = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);

    // Validation
    if (empty($username) || empty($password) || empty($full_name)) {
        $error = "Username, password, and full name are required";
    } elseif (strlen($username) < 3) {
        $error = "Username must be at least 3 characters";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } else {
        // Check if username already exists
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Username already taken. Please choose another.";
        } else {
            // Create account
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            $role = "User"; // Default role

            $stmt = $conn->prepare("INSERT INTO users (username, password_hash, full_name, email, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $username, $password_hash, $full_name, $email, $role);

            if ($stmt->execute()) {
                $success = "Account created successfully! You can now login.";
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign Up - PaintPro AI</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="/paintpro/assets/custom.css" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; }

:root {
  --brand-color: #D97706;
  --brand-dark: #B45309;
  --ink: #1C1917;
}

body {
  margin: 0;
  font-family: 'Inter', -apple-system, sans-serif;
  min-height: 100vh;
  background: #F5F5F4;
  overflow: hidden;
}

/* Page layout */
.page-wrapper {
  position: relative;
  z-index: 1;
  min-height: 100vh;
  display: flex;
  align-items: stretch;
}

/* Left panel: imagery */
.brand-panel {
  flex: 1;
  position: relative;
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
  padding: 60px;
  background: url('https://images.unsplash.com/photo-1581578731548-c64695cc6952?w=1600&q=80') center/cover no-repeat;
}

.brand-panel::before {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, rgba(28, 25, 23, 0.2) 0%, rgba(28, 25, 23, 0.9) 100%);
  z-index: 0;
}

.brand-content {
  position: relative;
  z-index: 1;
  color: white;
  max-width: 500px;
}

.brand-title {
  font-family: 'Fraunces', serif;
  font-size: clamp(2rem, 4vw, 3.5rem);
  font-weight: 800;
  line-height: 1.1;
  margin-bottom: 16px;
}
.brand-title .accent {
  color: #FBBF24;
}

.brand-subtitle {
  font-size: 1.1rem;
  color: #D6D3D1;
  line-height: 1.6;
  margin-bottom: 30px;
}

/* Right panel: form */
.form-panel {
  width: 500px;
  flex-shrink: 0;
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 60px 48px;
  background: #FFFFFF;
  box-shadow: -10px 0 30px rgba(0,0,0,0.05);
  position: relative;
}

.back-link {
  position: absolute;
  top: 30px;
  right: 48px;
  font-size: 0.85rem;
  font-weight: 600;
  color: #78716C;
  text-decoration: none;
  display: flex;
  align-items: center;
  gap: 6px;
  transition: color 0.2s;
}
.back-link:hover {
  color: var(--brand-color);
}

.form-header {
  margin-bottom: 36px;
}
.form-header .icon-box {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  background: #FEF3C7;
  color: #D97706;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  margin-bottom: 20px;
}
.form-header h2 {
  font-family: 'Fraunces', serif;
  font-size: 2rem;
  font-weight: 800;
  color: #1C1917;
  margin-bottom: 8px;
}
.form-header p {
  color: #78716C;
  font-size: 0.95rem;
  margin: 0;
}

.form-group {
  margin-bottom: 24px;
}
.form-group label {
  display: block;
  font-weight: 700;
  font-size: 0.85rem;
  color: #44403C;
  margin-bottom: 8px;
}

.form-input {
  width: 100%;
  padding: 14px 16px;
  font-size: 1rem;
  font-weight: 500;
  font-family: 'Inter', sans-serif;
  border: 2px solid #E7E5E4;
  border-radius: 8px;
  background: #FAFAF9;
  color: #1C1917;
  transition: all 0.3s ease;
  outline: none;
}
.form-input:focus {
  border-color: var(--brand-color);
  background: #fff;
  box-shadow: 0 0 0 4px rgba(217, 119, 6, 0.1);
}

.error-banner {
  display: flex;
  align-items: center;
  gap: 12px;
  background: #FEF2F2;
  border: 2px solid #FECACA;
  border-radius: 8px;
  padding: 14px 18px;
  font-size: 0.9rem;
  font-weight: 600;
  color: #DC2626;
  margin-bottom: 24px;
}

.success-banner {
  display: flex;
  align-items: center;
  gap: 12px;
  background: #F0FDF4;
  border: 2px solid #BBF7D0;
  border-radius: 8px;
  padding: 14px 18px;
  font-size: 0.9rem;
  font-weight: 600;
  color: #166534;
  margin-bottom: 24px;
}

.btn-signup {
  width: 100%;
  padding: 16px;
  font-size: 1rem;
  font-weight: 700;
  font-family: 'Inter', sans-serif;
  border: none;
  border-radius: 8px;
  background: var(--brand-color);
  color: #fff;
  cursor: pointer;
  transition: all 0.3s ease;
  margin-top: 8px;
}
.btn-signup:hover {
  background: var(--brand-dark);
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(217, 119, 6, 0.3);
}

.login-link {
  text-align: center;
  margin-top: 24px;
  padding-top: 24px;
  border-top: 2px solid #E7E5E4;
}
.login-link a {
  color: var(--brand-color);
  font-weight: 700;
  text-decoration: none;
}
.login-link a:hover {
  text-decoration: underline;
}

.hint-text {
  font-size: 0.8rem;
  color: #78716C;
  margin-top: 6px;
}

.swatch-group {
  display: flex;
  gap: 6px;
  margin-top: 40px;
}
.swatch {
  width: 24px; height: 24px; border-radius: 4px;
}

/* Responsive */
@media (max-width: 900px) {
  .brand-panel { display: none; }
  .form-panel { width: 100%; padding: 48px 32px; }
  body { overflow: auto; }
}

/* Entrance animation */
.form-panel > * { animation: slideUp 0.6s ease both; }
.form-panel > *:nth-child(1) { animation-delay: 0.1s; }
.form-panel > *:nth-child(2) { animation-delay: 0.2s; }
.form-panel > *:nth-child(3) { animation-delay: 0.3s; }
@keyframes slideUp {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}
</style>
</head>
<body>

<div class="page-wrapper">

  <!-- Brand panel (left photo) -->
  <div class="brand-panel">
    <div class="brand-content">
      <div class="brand-title">
        The Art of<br><span class="accent">Professional Painting</span>
      </div>
      <p class="brand-subtitle">
        Satish Pawar Enterprises Internal Portal. Manage projects, monitor site labor, and construct premium quotations for our customers.
      </p>

      <div class="swatch-group">
        <div class="swatch" style="background:#0F766E;"></div>
        <div class="swatch" style="background:#D97706;"></div>
        <div class="swatch" style="background:#BE123C;"></div>
        <div class="swatch" style="background:#4338CA;"></div>
      </div>
    </div>
  </div>

  <!-- Form panel (right) -->
  <div class="form-panel">

    <a href="home.php" class="back-link">
      <i class="bi bi-arrow-left"></i> Back to Website
    </a>

    <div class="form-header">
      <div class="icon-box">
        <i class="bi bi-person-plus"></i>
      </div>
      <h2>Create Account</h2>
      <p>Join the PaintPro team portal</p>
    </div>

    <?php if ($error): ?>
    <div class="error-banner">
      <i class="bi bi-exclamation-triangle-fill"></i>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="success-banner">
      <i class="bi bi-check-circle-fill"></i>
      <?= htmlspecialchars($success) ?>
    </div>
    <?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST" action="">
      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input type="text" class="form-input" id="full_name" name="full_name"
               placeholder="Enter your full name" required
               value="<?= htmlspecialchars($full_name) ?>">
      </div>

      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" class="form-input" id="username" name="username"
               placeholder="Choose a username" required minlength="3"
               value="<?= htmlspecialchars($username) ?>">
        <div class="hint-text">At least 3 characters</div>
      </div>

      <div class="form-group">
        <label for="email">Email (Optional)</label>
        <input type="email" class="form-input" id="email" name="email"
               placeholder="your.email@example.com"
               value="<?= htmlspecialchars($email) ?>">
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" class="form-input" id="password" name="password"
               placeholder="Create a password" required minlength="6">
        <div class="hint-text">At least 6 characters</div>
      </div>

      <div class="form-group">
        <label for="confirm_password">Confirm Password</label>
        <input type="password" class="form-input" id="confirm_password" name="confirm_password"
               placeholder="Re-enter your password" required minlength="6">
      </div>

      <button type="submit" class="btn-signup">
        Create Account →
      </button>

    </form>

    <div class="login-link">
      Already have an account? <a href="/paintpro/login.php">Sign In</a>
    </div>
    <?php endif; ?>

  </div>

</div>

</body>
</html>
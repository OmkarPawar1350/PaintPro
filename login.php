<?php
// ============================================================
// PaintPro — Sign in / Register
// Methods: Username+Password | Mobile OTP | Google (optional)
// Defensive by design: every new feature degrades gracefully
// instead of causing a 500 error if a table/column is missing.
// ============================================================
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/config/auth.php";

// ---- Google OAuth settings (leave blank to hide Google button) ----
// Create these FREE at https://console.cloud.google.com
// APIs & Services > Credentials > Create OAuth client ID (Web application)
// Authorized redirect URI must be exactly:
//   https://YOUR-DOMAIN/login.php?google_login=1
define('GOOGLE_CLIENT_ID', '');
define('GOOGLE_CLIENT_SECRET', '');

// ---- SMS gateway settings for OTP (leave blank = demo mode) ----
// Demo mode: the OTP is shown on screen (for testing only).
// For real SMS, fill these (e.g. Fast2SMS / Twilio) — see sendOtpSms().
define('SMS_API_URL', '');
define('SMS_API_KEY', '');

if (isLoggedIn()) {
    header("Location: index.php");
    exit;
}

// Pretend google error variable always exists
$googleError = '';

// ------------------------------------------------------------
// Helpers
// ------------------------------------------------------------
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function clientIp() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) return $_SERVER['HTTP_CLIENT_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function tableExists($conn, $table) {
    $stmt = $conn->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    if (!$stmt) return false;
    $stmt->bind_param("s", $table);
    $stmt->execute();
    $ok = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $ok;
}

function columnExists($conn, $table, $column) {
    $stmt = $conn->prepare("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    if (!$stmt) return false;
    $stmt->bind_param("ss", $table, $column);
    $stmt->execute();
    $ok = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $ok;
}

// Make sure the new auth tables/columns exist (best-effort, never fatal)
function ensureAuthSchema($conn) {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        if (columnExists($conn, 'users', 'mobile_number') === false) {
            @$conn->query("ALTER TABLE users ADD COLUMN mobile_number VARCHAR(20) NULL");
        }
        if (columnExists($conn, 'users', 'google_id') === false) {
            @$conn->query("ALTER TABLE users ADD COLUMN google_id VARCHAR(100) NULL");
        }
        @$conn->query("CREATE TABLE IF NOT EXISTS otp_verifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            mobile VARCHAR(15) NOT NULL,
            otp_hash VARCHAR(255) NOT NULL,
            attempts INT NOT NULL DEFAULT 0,
            expires_at DATETIME NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_mobile (mobile)
        )");
        @$conn->query("CREATE TABLE IF NOT EXISTS login_attempts (
            attempt_id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            success TINYINT(1) NOT NULL DEFAULT 0,
            attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_u (username),
            INDEX idx_ip (ip_address)
        )");
    } catch (Throwable $e) { /* schema is best-effort only */ }
}
ensureAuthSchema($conn);

function loginSuccess($conn, $user) {
    $_SESSION['user_id'] = (int)$user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'] ?? 'User';
    $_SESSION['business_name'] = $user['business_name'] ?? '';
    @$conn->query("UPDATE users SET last_login = NOW() WHERE user_id = " . (int)$user['user_id']);
    session_regenerate_id(true);
    header("Location: index.php");
    exit;
}

// ------------------------------------------------------------
// OTP helpers
// ------------------------------------------------------------
function normalizeMobile($m) {
    $digits = preg_replace('/\D+/', '', (string)$m);
    if (strlen($digits) === 12 && substr($digits, 0, 2) === '91') $digits = substr($digits, 2);
    if (strlen($digits) === 11 && substr($digits, 0, 1) === '0') $digits = substr($digits, 1);
    return $digits;
}
function validMobile($m) { return preg_match('/^[6-9]\d{9}$/', $m) === 1; }

function sendOtpSms($mobile, $otp) {
    if (SMS_API_URL === '' || SMS_API_KEY === '') return false; // demo mode
    if (!function_exists('curl_init')) return false;
    $ch = curl_init(SMS_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_POSTFIELDS => http_build_query([
            'apikey' => SMS_API_KEY, 'numbers' => '91' . $mobile,
            'message' => "Your PaintPro login OTP is $otp. Valid for 5 minutes. Do not share.",
            'sender' => 'PNTPR0',
        ]),
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    return $res !== false;
}

function createOtp($conn, $mobile) {
    $conn->query("DELETE FROM otp_verifications WHERE mobile = '" . $conn->real_escape_string($mobile) . "'");
    $otp = (string)random_int(100000, 999999);
    $hash = hash('sha256', $otp . $mobile);
    $exp = date('Y-m-d H:i:s', time() + 300);
    $stmt = $conn->prepare("INSERT INTO otp_verifications (mobile, otp_hash, expires_at) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $mobile, $hash, $exp);
    $stmt->execute();
    $stmt->close();
    return $otp;
}

function verifyOtp($conn, $mobile, $otp) {
    $stmt = $conn->prepare("SELECT id, otp_hash, attempts, expires_at FROM otp_verifications WHERE mobile = ? ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("s", $mobile);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) return 'none';
    if (strtotime($row['expires_at']) < time()) return 'expired';
    if ((int)$row['attempts'] >= 5) return 'locked';
    if (hash_equals($row['otp_hash'], hash('sha256', $otp . $mobile))) {
        $conn->query("DELETE FROM otp_verifications WHERE id = " . (int)$row['id']);
        return 'ok';
    }
    $conn->query("UPDATE otp_verifications SET attempts = attempts + 1 WHERE id = " . (int)$row['id']);
    return 'wrong';
}

// ------------------------------------------------------------
// Google OAuth (server-side, no Composer needed)
// ------------------------------------------------------------
function googleConfigured() { return GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== ''; }
function siteBaseUrl() {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    return ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}
function googleRedirectUri() { return siteBaseUrl() . '/login.php?google_login=1'; }

if (isset($_GET['google_login']) && googleConfigured()) {
    if (isset($_GET['code'])) {
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
            CURLOPT_POSTFIELDS => http_build_query([
                'code' => $_GET['code'], 'client_id' => GOOGLE_CLIENT_ID,
                'client_secret' => GOOGLE_CLIENT_SECRET,
                'redirect_uri' => googleRedirectUri(), 'grant_type' => 'authorization_code',
            ]),
        ]);
        $resp = curl_exec($ch);
        curl_close($ch);
        $tok = $resp ? json_decode($resp, true) : null;

        if (!empty($tok['id_token'])) {
            $parts = explode('.', $tok['id_token']);
            $payload = isset($parts[1]) ? json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true) : null;
            $gid = $payload['sub'] ?? '';
            $email = $payload['email'] ?? '';
            $name = $payload['name'] ?? 'PaintPro User';

            if ($gid !== '' && $email !== '') {
                $stmt = $conn->prepare("SELECT * FROM users WHERE google_id = ? OR email = ? LIMIT 1");
                $stmt->bind_param("ss", $gid, $email);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$user) {
                    $base = preg_replace('/[^a-z0-9_]/i', '', strtolower(strtok($email, '@')));
                    $uname = $base !== '' ? $base : 'user' . random_int(1000, 9999);
                    $cand = $uname; $i = 1;
                    $check = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
                    do {
                        $cand = $uname . ($i > 1 ? $i : '');
                        $check->bind_param("s", $cand); $check->execute();
                        $taken = $check->get_result()->num_rows > 0; $i++;
                    } while ($taken);
                    $check->close();
                    $randHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);
                    $stmt = $conn->prepare("INSERT INTO users (username, password_hash, full_name, email, google_id, role) VALUES (?, ?, ?, ?, ?, 'User')");
                    $stmt->bind_param("sssss", $cand, $randHash, $name, $email, $gid);
                    $stmt->execute();
                    $newId = $stmt->insert_id;
                    $stmt->close();
                    seedStarterMaterials($conn, $newId);
                    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
                    $stmt->bind_param("i", $newId); $stmt->execute();
                    $user = $stmt->get_result()->fetch_assoc(); $stmt->close();
                } elseif (empty($user['google_id'])) {
                    $u = $conn->prepare("UPDATE users SET google_id = ? WHERE user_id = ?");
                    $u->bind_param("si", $gid, $user['user_id']); $u->execute(); $u->close();
                }
                if ($user) loginSuccess($conn, $user);
            }
        }
        $googleError = "Google sign-in could not be completed. Please use password or mobile OTP.";
    } else {
        $_SESSION['oauth_state'] = bin2hex(random_bytes(16));
        $url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => GOOGLE_CLIENT_ID,
            'redirect_uri' => googleRedirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $_SESSION['oauth_state'],
            'prompt' => 'select_account',
        ]);
        header("Location: $url");
        exit;
    }
}

// ------------------------------------------------------------
// Brute-force protection (same behaviour as before)
// ------------------------------------------------------------
define('MAX_FAILED_ATTEMPTS', 3);
define('LOCKOUT_DURATION_SECONDS', 300);

function isLockedOut($conn, $identifier, $ip) {
    if (!tableExists($conn, 'login_attempts')) return false;
    $since = date('Y-m-d H:i:s', time() - LOCKOUT_DURATION_SECONDS);
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM login_attempts WHERE username = ? AND ip_address = ? AND success = 0 AND attempted_at > ?");
    if (!$stmt) return false;
    $stmt->bind_param("sss", $identifier, $ip, $since);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int)$row['cnt'] >= MAX_FAILED_ATTEMPTS;
}
function recordAttempt($conn, $identifier, $ip, $success) {
    if (!tableExists($conn, 'login_attempts')) return;
    $stmt = $conn->prepare("INSERT INTO login_attempts (username, ip_address, success) VALUES (?, ?, ?)");
    if (!$stmt) return;
    $s = $success ? 1 : 0;
    $stmt->bind_param("ssi", $identifier, $ip, $s);
    $stmt->execute(); $stmt->close();
}
function clearAttempts($conn, $identifier, $ip) {
    if (!tableExists($conn, 'login_attempts')) return;
    $stmt = $conn->prepare("DELETE FROM login_attempts WHERE username = ? AND ip_address = ? AND success = 0");
    if (!$stmt) return;
    $stmt->bind_param("ss", $identifier, $ip);
    $stmt->execute(); $stmt->close();
}

$ip = clientIp();
$tab = $_GET['tab'] ?? 'password';
$error = '';
$successMsg = '';
$demoOtp = '';
$old = ['username' => '', 'full_name' => '', 'email' => '', 'mobile' => ''];

// ------------------------------------------------------------
// Actions
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'password';

    if ($action === 'request_otp') {
        $tab = 'otp';
        $mobile = normalizeMobile($_POST['mobile'] ?? '');
        $old['mobile'] = $mobile;
        if (!validMobile($mobile)) {
            $error = "Please enter a valid 10-digit mobile number.";
        } elseif (isLockedOut($conn, $mobile, $ip)) {
            $error = "Too many attempts for this mobile number. Please wait 5 minutes.";
        } else {
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE mobile_number = ?");
            $stmt->bind_param("s", $mobile); $stmt->execute();
            $exists = $stmt->get_result()->num_rows > 0; $stmt->close();
            if (!$exists) {
                $error = "No account is registered with this mobile number. Please register first.";
            } else {
                $otp = createOtp($conn, $mobile);
                $_SESSION['otp_mobile'] = $mobile;
                if (sendOtpSms($mobile, $otp)) {
                    $successMsg = "OTP sent to +91 $mobile. It is valid for 5 minutes.";
                } else {
                    $demoOtp = $otp;
                    $successMsg = "Demo mode: your OTP is shown below. Configure an SMS gateway in login.php for live OTP.";
                }
            }
        }
    }

    if ($action === 'verify_otp') {
        $tab = 'otp';
        $mobile = normalizeMobile($_POST['mobile'] ?? ($_SESSION['otp_mobile'] ?? ''));
        $otp = trim($_POST['otp'] ?? '');
        $old['mobile'] = $mobile;
        if (!validMobile($mobile) || !preg_match('/^\d{6}$/', $otp)) {
            $error = "Enter your 10-digit mobile number and the 6-digit OTP.";
        } elseif (isLockedOut($conn, $mobile, $ip)) {
            $error = "Too many attempts. Please wait 5 minutes.";
        } else {
            $res = verifyOtp($conn, $mobile, $otp);
            if ($res === 'ok') {
                $stmt = $conn->prepare("SELECT * FROM users WHERE mobile_number = ?");
                $stmt->bind_param("s", $mobile); $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc(); $stmt->close();
                if ($user) { clearAttempts($conn, $mobile, $ip); loginSuccess($conn, $user); }
                $error = "No account found for this mobile number.";
            } elseif ($res === 'expired') {
                recordAttempt($conn, $mobile, $ip, false);
                $error = "OTP expired. Please request a new OTP.";
            } elseif ($res === 'locked') {
                $error = "Too many wrong OTP attempts. Please request a new OTP.";
            } elseif ($res === 'none') {
                $error = "No OTP was requested for this number. Tap Send OTP first.";
            } else {
                recordAttempt($conn, $mobile, $ip, false);
                $error = "Wrong OTP. Please check and try again.";
            }
        }
    }

    if ($action === 'password') {
        $tab = 'password';
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $old['username'] = $username;
        if ($username === '' || $password === '') {
            $error = "Please enter both username and password.";
        } elseif (isLockedOut($conn, $username, $ip)) {
            $error = "Too many failed attempts. Please wait 5 minutes.";
        } else {
            $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ? OR mobile_number = ? LIMIT 1");
            $stmt->bind_param("sss", $username, $username, $username);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($user && password_verify($password, $user['password_hash'])) {
                recordAttempt($conn, $username, $ip, true);
                clearAttempts($conn, $username, $ip);
                loginSuccess($conn, $user);
            } else {
                recordAttempt($conn, $username, $ip, false);
                $error = "Invalid username or password.";
            }
        }
    }

    if ($action === 'register') {
        $tab = 'register';
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim(strtolower($_POST['email'] ?? ''));
        $mobile = normalizeMobile($_POST['mobile'] ?? '');
        $username = trim(strtolower($_POST['username'] ?? ''));
        $biz = trim($_POST['business_name'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $old = ['username' => $username, 'full_name' => $fullName, 'email' => $email, 'mobile' => $mobile];

        if ($fullName === '' || $email === '' || $mobile === '' || $username === '' || $password === '') {
            $error = "All fields are required.";
        } elseif (!validMobile($mobile)) {
            $error = "Please enter a valid 10-digit Indian mobile number.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif (!preg_match('/^[a-z0-9_]{3,50}$/', $username)) {
            $error = "Username must be at least 3 characters (letters, numbers, underscore).";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } elseif ($password !== $confirm) {
            $error = "Passwords do not match.";
        } else {
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ? OR mobile_number = ?");
            $stmt->bind_param("sss", $username, $email, $mobile);
            $stmt->execute();
            $dup = $stmt->get_result()->num_rows > 0;
            $stmt->close();
            if ($dup) {
                $error = "An account with this username, email or mobile already exists. Please sign in instead.";
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                if (columnExists($conn, 'users', 'business_name')) {
                    $stmt = $conn->prepare("INSERT INTO users (username, password_hash, full_name, email, mobile_number, business_name, role) VALUES (?, ?, ?, ?, ?, ?, 'User')");
                    $stmt->bind_param("ssssss", $username, $hash, $fullName, $email, $mobile, $biz);
                } else {
                    $stmt = $conn->prepare("INSERT INTO users (username, password_hash, full_name, email, mobile_number, role) VALUES (?, ?, ?, ?, ?, 'User')");
                    $stmt->bind_param("sssss", $username, $hash, $fullName, $email, $mobile);
                }
                if ($stmt->execute()) {
    $newId = $stmt->insert_id;
    $stmt->close();
    // Safety check: only call if function exists in config/auth.php
    if (function_exists('seedStarterMaterials')) {
        seedStarterMaterials($conn, $newId);
    }
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $newId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc(); 
    $stmt->close();
    loginSuccess($conn, $user);
} else {
                    $error = "Could not create your account. Please try again.";
                    $stmt->close();
                }
            }
        }
    }
}
if ($googleError !== '' && $error === '') $error = $googleError;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign In — PaintPro</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root{--brand:#D97706;--brand-dark:#B45309;--ink:#1C1917;--muted:#78716C;--border:#E7E5E4}
*{box-sizing:border-box}
body{margin:0;font-family:'Inter',system-ui,sans-serif;background:#F5F5F4;min-height:100vh}
.page-wrapper{display:flex;min-height:100vh}
.brand-panel{flex:1;display:flex;flex-direction:column;justify-content:flex-end;padding:60px;position:relative;color:#fff;background:url('https://images.unsplash.com/photo-1581578731548-c64695cc6952?w=1600&q=80') center/cover}
.brand-panel::before{content:'';position:absolute;inset:0;background:linear-gradient(180deg,rgba(28,25,23,.25),rgba(28,25,23,.92))}
.brand-content{position:relative;z-index:1;max-width:500px}
.brand-title{font-family:'Fraunces',serif;font-size:clamp(2rem,4vw,3.4rem);font-weight:800;line-height:1.08}
.brand-title .accent{color:#FBBF24}
.brand-subtitle{color:#D6D3D1;font-size:1.05rem;line-height:1.6;margin-top:14px}
.form-panel{width:500px;max-width:100%;background:#fff;padding:44px 44px 32px;box-shadow:-10px 0 30px rgba(0,0,0,.05);overflow-y:auto}
.back-link{font-size:.85rem;font-weight:600;color:var(--muted);text-decoration:none}
.back-link:hover{color:var(--brand)}
h2.title{font-family:'Fraunces',serif;font-size:2rem;font-weight:800;margin:14px 0 6px;color:var(--ink)}
.sub{color:var(--muted);font-size:.95rem;margin-bottom:22px}
.nav-tabs .nav-link{color:var(--muted);font-weight:700;border:none;border-bottom:3px solid transparent;border-radius:0;padding:.6rem .9rem}
.nav-tabs .nav-link.active{color:var(--brand);background:none;border-bottom-color:var(--brand)}
.form-label{font-weight:700;font-size:.85rem;color:#44403C}
.form-control{padding:13px 15px;border:2px solid var(--border);border-radius:9px;background:#FAFAF9}
.form-control:focus{border-color:var(--brand);box-shadow:0 0 0 4px rgba(217,119,6,.12);background:#fff}
.btn-brand{background:var(--brand);color:#fff;font-weight:700;border:none;width:100%;padding:15px;border-radius:9px}
.btn-brand:hover{background:var(--brand-dark);color:#fff}
.btn-outline-soft{width:100%;padding:13px;border-radius:9px;border:2px solid var(--border);background:#fff;font-weight:700;color:var(--ink)}
.btn-outline-soft:hover{border-color:var(--brand);color:var(--brand)}
.btn-google{width:100%;padding:13px;border-radius:9px;border:2px solid var(--border);background:#fff;font-weight:600;display:flex;align-items:center;justify-content:center;gap:10px;color:#3c4043;text-decoration:none}
.btn-google:hover{border-color:#4285F4;color:#3c4043;background:#F8F9FA}
.divider{display:flex;align-items:center;gap:12px;color:var(--muted);font-size:.8rem;font-weight:600;margin:18px 0}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--border)}
.alert{border-radius:9px;font-weight:600;font-size:.9rem}
.otp-row{display:flex;gap:8px;justify-content:space-between}
.otp-row input{width:100%;text-align:center;font-size:1.3rem;font-weight:800;padding:10px 0}
.demo-otp{background:#FFFBEB;border:2px dashed #F59E0B;color:#92400E;border-radius:9px;padding:12px 16px;text-align:center;font-weight:700;margin-bottom:16px}
.demo-otp span{font-size:1.5rem;letter-spacing:.35em}
.hint{font-size:.8rem;color:var(--muted)}
@media(max-width:900px){.brand-panel{display:none}.form-panel{width:100%;padding:36px 24px}}
</style>
</head>
<body>
<div class="page-wrapper">
  <div class="brand-panel">
    <div class="brand-content">
      <div class="brand-title">The Art of<br><span class="accent">Professional Painting</span></div>
      <p class="brand-subtitle">Satish Pawar Enterprises — manage projects, teams and quotations from one portal.</p>
    </div>
  </div>

  <div class="form-panel">
    <a href="home.php" class="back-link"><i class="bi bi-arrow-left"></i> Back to Website</a>
    <div class="mt-3 mb-1"><span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:48px;height:48px;background:#FEF3C7;color:#D97706;font-size:1.4rem"><i class="bi bi-paint-bucket"></i></span></div>
    <h2 class="title">Welcome to PaintPro</h2>
    <p class="sub">Sign in to the Staff Portal, or create a new account below.</p>

    <?php if ($error): ?>
      <div class="alert alert-danger d-flex align-items-center gap-2"><i class="bi bi-exclamation-triangle-fill"></i><?= h($error) ?></div>
    <?php endif; ?>
    <?php if ($successMsg): ?>
      <div class="alert alert-success d-flex align-items-center gap-2"><i class="bi bi-check-circle-fill"></i><?= h($successMsg) ?></div>
    <?php endif; ?>
    <?php if ($demoOtp): ?>
      <div class="demo-otp">Your OTP (demo mode):<br><span><?= h($demoOtp) ?></span><br><small>Valid for 5 minutes. Add an SMS gateway in login.php to send real OTPs.</small></div>
    <?php endif; ?>

    <ul class="nav nav-tabs mb-4" role="tablist">
      <li class="nav-item"><button class="nav-link <?= $tab==='password'?'active':'' ?>" data-bs-toggle="tab" data-bs-target="#tab-password" type="button">Sign In</button></li>
      <li class="nav-item"><button class="nav-link <?= $tab==='otp'?'active':'' ?>" data-bs-toggle="tab" data-bs-target="#tab-otp" type="button">Mobile OTP</button></li>
      <li class="nav-item"><button class="nav-link <?= $tab==='register'?'active':'' ?>" data-bs-toggle="tab" data-bs-target="#tab-register" type="button">Register</button></li>
    </ul>

    <div class="tab-content">
      <!-- PASSWORD -->
      <div class="tab-pane fade <?= $tab==='password'?'show active':'' ?>" id="tab-password">
        <form method="POST">
          <input type="hidden" name="action" value="password">
          <div class="mb-3">
            <label class="form-label" for="username">Username, Email or Mobile</label>
            <input class="form-control" id="username" name="username" placeholder="Enter username / email / mobile" value="<?= h($old['username']) ?>" required autofocus>
          </div>
          <div class="mb-4">
            <label class="form-label" for="password">Password</label>
            <input class="form-control" id="password" name="password" type="password" placeholder="Enter your password" required>
          </div>
          <button class="btn-brand" type="submit">Sign In to Portal →</button>
        </form>

        <?php if (googleConfigured()): ?>
          <div class="divider">OR</div>
          <a class="btn-google" href="?google_login=1">
            <svg width="18" height="18" viewBox="0 0 48 48"><path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 8 3l5.7-5.7C34.3 6.1 29.3 4 24 4 13 4 4 13 4 24s9 20 20 20 20-9 20-20c0-1.3-.1-2.6-.4-3.9z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 8 3l5.7-5.7C34.3 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.8-2 13.3-5.2l-6.1-5.2C29.2 35.4 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.6 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.1 5.2C36.9 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/></svg>
            Continue with Google
          </a>
        <?php endif; ?>
        <p class="hint text-center mt-3">New here? Open the <strong>Register</strong> tab above to create your account.</p>
      </div>

      <!-- OTP -->
      <div class="tab-pane fade <?= $tab==='otp'?'show active':'' ?>" id="tab-otp">
        <form method="POST" id="otp-form">
          <input type="hidden" name="action" id="otp-action" value="request_otp">
          <div class="mb-3">
            <label class="form-label" for="otp-mobile">Mobile Number</label>
            <div class="input-group">
              <span class="input-group-text fw-bold">+91</span>
              <input class="form-control" id="otp-mobile" name="mobile" inputmode="numeric" maxlength="10" placeholder="10-digit mobile number" value="<?= h($old['mobile']) ?>" required>
            </div>
            <div class="hint mt-1">Must be the mobile number you registered with.</div>
          </div>
          <button class="btn-outline-soft mb-3" type="button" id="btn-send-otp">Send OTP</button>

          <label class="form-label">Enter OTP</label>
          <div class="otp-row mb-3" id="otp-boxes">
            <?php for ($i = 0; $i < 6; $i++): ?><input class="form-control otp-digit" inputmode="numeric" maxlength="1" aria-label="OTP digit <?= $i + 1 ?>"><?php endfor; ?>
          </div>
          <input type="hidden" name="otp" id="otp-hidden">
          <button class="btn-brand" type="submit" id="btn-verify-otp">Verify &amp; Sign In →</button>
          <p class="hint text-center mt-3">OTP is valid for 5 minutes.</p>
        </form>
      </div>

      <!-- REGISTER -->
      <div class="tab-pane fade <?= $tab==='register'?'show active':'' ?>" id="tab-register">
        <form method="POST">
          <input type="hidden" name="action" value="register">
          <div class="mb-3">
            <label class="form-label" for="reg-name">Full Name *</label>
            <input class="form-control" id="reg-name" name="full_name" placeholder="e.g. Omkar Pawar" value="<?= h($old['full_name']) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label" for="reg-email">Email *</label>
            <input class="form-control" id="reg-email" name="email" type="email" placeholder="you@example.com" value="<?= h($old['email']) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label" for="reg-mobile">Mobile Number *</label>
            <div class="input-group">
              <span class="input-group-text fw-bold">+91</span>
              <input class="form-control" id="reg-mobile" name="mobile" inputmode="numeric" maxlength="10" placeholder="10-digit mobile number" value="<?= h($old['mobile']) ?>" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="reg-username">Choose Username *</label>
            <input class="form-control" id="reg-username" name="username" placeholder="at least 3 characters" value="<?= h($old['username']) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label" for="reg-biz">Business Name (optional)</label>
            <input class="form-control" id="reg-biz" name="business_name" placeholder="e.g. Satish Pawar Enterprises">
          </div>
          <div class="row">
            <div class="col-6 mb-3">
              <label class="form-label" for="reg-pass">Password *</label>
              <input class="form-control" id="reg-pass" name="password" type="password" placeholder="Min. 6 characters" required minlength="6">
            </div>
            <div class="col-6 mb-4">
              <label class="form-label" for="reg-pass2">Confirm *</label>
              <input class="form-control" id="reg-pass2" name="confirm_password" type="password" placeholder="Repeat password" required minlength="6">
            </div>
          </div>
          <button class="btn-brand" type="submit">Create Account →</button>
        </form>
        <?php if (googleConfigured()): ?>
          <div class="divider">OR</div>
          <a class="btn-google" href="?google_login=1">Continue with Google</a>
        <?php endif; ?>
        <p class="hint text-center mt-3">After registering you will be signed in automatically.</p>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
  var digits = document.querySelectorAll('.otp-digit');
  var hidden = document.getElementById('otp-hidden');
  var actionInput = document.getElementById('otp-action');
  var form = document.getElementById('otp-form');
  function sync() {
    var v = '';
    digits.forEach(function (d) { v += d.value; });
    hidden.value = v;
  }
  digits.forEach(function (d, i) {
    d.addEventListener('input', function () {
      d.value = d.value.replace(/\D/g, '').slice(0, 1);
      sync();
      if (d.value && i < digits.length - 1) digits[i + 1].focus();
    });
    d.addEventListener('keydown', function (e) {
      if (e.key === 'Backspace' && !d.value && i > 0) digits[i - 1].focus();
    });
    d.addEventListener('paste', function (e) {
      e.preventDefault();
      var txt = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
      txt.split('').forEach(function (ch, j) { if (digits[j]) digits[j].value = ch; });
      sync();
      var nx = digits[Math.min(txt.length, 5)]; if (nx) nx.focus();
    });
  });
  document.getElementById('btn-send-otp').addEventListener('click', function () {
    if (!document.getElementById('otp-mobile').value.trim()) {
      document.getElementById('otp-mobile').focus();
      return;
    }
    actionInput.value = 'request_otp';
    form.submit();
  });
  form.addEventListener('submit', function (e) {
    sync();
    if (actionInput.value === 'verify_otp' && hidden.value.length !== 6) {
      e.preventDefault();
      alert('Please enter the complete 6-digit OTP.');
      return;
    }
  });
  document.getElementById('btn-verify-otp').addEventListener('click', function () {
    actionInput.value = 'verify_otp';
  });
  ['otp-mobile', 'reg-mobile'].forEach(function (id) {
    var el = document.getElementById(id);
    if (el) el.addEventListener('input', function () { el.value = el.value.replace(/\D/g, '').slice(0, 10); });
  });
})();
</script>
</body>
</html>

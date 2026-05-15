<?php
session_start();

$username = 'flight';
$password = '12345';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $uname = $_POST['Username'] ?? '';
    $pass  = $_POST['Password'] ?? '';
    if ($uname === $username && $pass === $password) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['Username'] = $uname;
        header('Location: admin2.php');
        exit();
    } else {
        $error_message = "Invalid username or password. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login — Udaan Air</title>
<link rel="stylesheet" href="global.css">
<link rel="stylesheet" href="plane-cursor.css">
<style>
.admin-hero{
  background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #1d4ed8 100%);
  padding:50px 20px 80px;
  text-align:center;color:#fff;
}
.admin-hero h1{font-size:30px;font-weight:700;margin-bottom:6px;}
.admin-hero p{font-size:14px;opacity:.7;}

.admin-badge{
  display:inline-flex;align-items:center;gap:6px;
  background:rgba(255,255,255,.12);
  border:1px solid rgba(255,255,255,.2);
  border-radius:20px;padding:5px 14px;
  font-size:12px;font-weight:600;
  margin-bottom:16px;letter-spacing:.5px;
}

.card-wrap{max-width:400px;margin:-44px auto 40px;padding:0 20px;position:relative;z-index:10;}
.card{background:#fff;border-radius:20px;padding:32px 28px;box-shadow:0 8px 40px rgba(0,0,0,.15);}
.card-head{text-align:center;margin-bottom:24px;}
.card-head .icon{font-size:40px;margin-bottom:8px;}
.card-head h2{font-size:20px;font-weight:700;color:#111;}
.card-head p{font-size:13px;color:#6b7280;margin-top:4px;}

.hint{
  background:#f8faff;border:1px solid #e0e7ff;border-radius:10px;
  padding:12px 16px;margin-bottom:20px;font-size:12px;color:#4338ca;
  display:flex;gap:10px;align-items:flex-start;
}
.hint strong{display:block;font-size:11px;margin-bottom:2px;color:#312e81;}

.back-link{
  display:block;text-align:center;
  margin-top:16px;font-size:13px;color:#6b7280;text-decoration:none;
}
.back-link:hover{color:#2563eb;}
</style>
</head>
<body>

<!-- NAV -->
<nav class="g-nav">
  <a href="home.php" class="g-nav-logo">✈ Udaan Air</a>
  <ul class="g-nav-links">
    <li><a href="home.php">Home</a></li>
    <li><a href="search.php">Flight</a></li>
  </ul>
  <div class="g-nav-right">
    <button class="g-nav-btn outline" onclick="location.href='login.php'">User Login</button>
  </div>
</nav>

<!-- HERO -->
<div class="admin-hero">
  <div class="admin-badge">🔒 ADMIN PORTAL</div>
  <h1>Admin Control Panel</h1>
  <p>Authorised person only</p>
</div>

<!-- LOGIN CARD -->
<div class="card-wrap">
  <div class="card">
    <div class="card-head">
      <div class="icon">🛡️</div>
      <h2>Admin Login</h2>
      <p>Enter your credentials to access the dashboard</p>
    </div>

    <?php if(isset($error_message)): ?>
      <div class="g-error">⚠️ <?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="g-field">
        <label>👤 Username</label>
        <input type="text" name="Username" placeholder="Enter admin username" required autofocus>
      </div>
      <div class="g-field">
        <label>🔑 Password</label>
        <input type="password" name="Password" placeholder="Enter password" required>
      </div>
      <button type="submit" class="g-btn g-btn-primary g-btn-full g-btn-lg" style="margin-top:8px;background:#1e3a8a;">
        🔒 Login to Dashboard
      </button>
    </form>

    <a href="home.php" class="back-link">← Back to Home</a>
  </div>
</div>

</body>
</html>

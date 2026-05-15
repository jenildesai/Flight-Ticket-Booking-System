<?php
session_start();
$conn = mysqli_connect("localhost","root","","airline_reservation");
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = $_POST['Email'];
    $password = $_POST['Password'];
    if (!empty($email) && !empty($password)) {
        $result = mysqli_query($conn, "SELECT * FROM signup WHERE Email='$email' LIMIT 1");
        if ($result && mysqli_num_rows($result) > 0) {
            $userdata = mysqli_fetch_assoc($result);
            if ($userdata['Password'] == $password) {
                $_SESSION['user_logged_in'] = true;
                $_SESSION['user_name']  = $userdata['FullName'];
                $_SESSION['user_email'] = $userdata['Email'];
                header("Location: home.php"); exit();
            }
        }
        $error = "Wrong email or password. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login — Udaan Air</title>
<link rel="stylesheet" href="global.css">
<link rel="stylesheet" href="plane-cursor.css">
<link rel="stylesheet" href="login.css">
</head>
<body>
<nav class="g-nav">
  <a href="home.php" class="g-nav-logo">✈ Udaan Air</a>
  <ul class="g-nav-links">
    <li><a href="home.php">Home</a></li>
    <li><a href="search.php">Flight</a></li>
    <li><a href="pass.php">Pass</a></li>
    <li><a href="seats.php">Seats</a></li>
    <li><a href="tictet.php">Cancel Ticket</a></li>
    <li><a href="contact.php">Contact</a></li>
  </ul>
  <div class="g-nav-right">
    <button class="g-nav-btn outline" onclick="location.href='Signup.php'">Sign Up</button>
  </div>
</nav>

<div class="login-hero">
  <h1>Welcome Back ✈</h1>
  <p>Login to your Udaan Air account</p>
</div>

<div class="login-card-wrap">
  <div class="login-card">
    <h2>Login</h2>
    <p>Enter your credentials to continue</p>

    <?php if(isset($error)): ?>
      <div class="g-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="g-field">
        <label>Email Address</label>
        <input type="email" name="Email" placeholder="you@email.com" required>
      </div>
      <div class="g-field">
        <label>Password</label>
        <input type="password" name="Password" placeholder="Enter password" required>
      </div>
      <button type="submit" class="g-btn g-btn-primary g-btn-full g-btn-lg" style="margin-top:6px;">
        Login →
      </button>
    </form>

    <div class="divider-or">or</div>

    <div class="signup-link">
      Don't have an account? <a href="Signup.php">Sign Up</a>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>
</body>
</html>

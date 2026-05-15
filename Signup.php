<?php
session_start();
$conn = mysqli_connect("localhost","root","","airline_reservation");
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = $_POST['FullName'];
    $email    = $_POST['Email'];
    $password = $_POST['Password'];
    $gender   = $_POST['Gender'];
    if(!empty($name)&&!empty($email)&&!empty($password)&&!empty($gender)){
        $check = mysqli_query($conn,"SELECT id FROM signup WHERE Email='$email' LIMIT 1");
        if(mysqli_num_rows($check)>0){
            $error = "Email already registered. Please login.";
        } else {
            mysqli_query($conn,"INSERT INTO signup (FullName,Email,Password,Gender) VALUES('$name','$email','$password','$gender')");
            header("Location: login.php"); exit();
        }
    } else { $error = "All fields are required."; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign Up — Udaan Air</title>
<link rel="stylesheet" href="global.css">
<link rel="stylesheet" href="plane-cursor.css">
<link rel="stylesheet" href="signup.css">
</head>
<body>
<nav class="g-nav">
  <a href="home.php" class="g-nav-logo">✈ Udaan Air</a>
  <ul class="g-nav-links">
    <li><a href="home.php">Home</a></li>
    <li><a href="search.php">Flight</a></li>
  </ul>
  <div class="g-nav-right">
    <button class="g-nav-btn outline" onclick="location.href='login.php'">Login</button>
  </div>
</nav>

<div class="login-hero">
  <h1>Create Account ✈</h1>
  <p>Join Udaan Air and start booking flights</p>
</div>

<div class="login-card-wrap">
  <div class="login-card">
    <h2>Sign Up</h2>
    <p class="sub">Fill in your details to create an account</p>

    <?php if(isset($error)): ?>
      <div class="g-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="g-field">
        <label>Full Name</label>
        <input type="text" name="FullName" placeholder="Your full name" required>
      </div>
      <div class="g-field">
        <label>Email Address</label>
        <input type="email" name="Email" placeholder="you@email.com" required>
      </div>
      <div class="g-grid2">
        <div class="g-field">
          <label>Password</label>
          <input type="password" name="Password" placeholder="Create password" required>
        </div>
        <div class="g-field">
          <label>Gender</label>
          <select name="Gender" required>
            <option value="">Select</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
            <option value="Other">Other</option>
          </select>
        </div>
      </div>
      <button type="submit" class="g-btn g-btn-primary g-btn-full g-btn-lg" style="margin-top:6px;">
        Create Account →
      </button>
    </form>

    <div class="login-link" style="margin-top:16px;">
      Already have an account? <a href="login.php">Login</a>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>
</body>
</html>

<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Contact Us — Udaan Air</title>
<link rel="stylesheet" href="global.css">
<link rel="stylesheet" href="plane-cursor.css">
<link rel="stylesheet" href="contact.css">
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
    <li><a href="contact.php" class="active">Contact</a></li>
  </ul>
  <div class="g-nav-right">
    <?php if(isset($_SESSION['user_logged_in'])): ?>
      <span class="g-nav-user">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
      <button class="g-nav-btn" onclick="location.href='logout.php'">Logout</button>
    <?php else: ?>
      <button class="g-nav-btn outline" onclick="location.href='login.php'">Login</button>
    <?php endif; ?>
  </div>
</nav>

<div class="g-hero">
  <h1>📬 Contact Us</h1>
  <p>We're here to help. Reach out to the Udaan Air support team anytime.</p>
</div>

<div style="max-width:520px;margin:32px auto 60px;padding:0 20px;">

  <?php if(isset($_GET['sent'])): ?>
    <div class="success-msg">✅ Thank you! Your message has been sent. Our team will contact you within 24 hours.</div>
  <?php endif; ?>

  <div class="contact-grid">

    <!-- Contact Info -->
    <div class="info-card">
      <div class="g-card-title" style="font-size:17px;font-weight:700;margin-bottom:20px;">📋 Contact Information</div>

      <div class="info-item">
        <div class="info-icon">📍</div>
        <div>
          <div class="info-label">Head Office</div>
          <div class="info-value">Udaan Air Headquarters</div>
          <div class="info-sub">Civil Lines, Ahmedabad — 380009<br>Gujarat, India</div>
        </div>
      </div>

      <div class="info-item">
        <div class="info-icon">📞</div>
        <div>
          <div class="info-label">Phone Support</div>
          <div class="info-value">+91 98765 43210</div>
          <div class="info-sub">Mon–Sat, 9:00 AM – 6:00 PM IST</div>
        </div>
      </div>

      <div class="info-item">
        <div class="info-icon">📧</div>
        <div>
          <div class="info-label">Email Support</div>
          <div class="info-value">support@udaanair.in</div>
          <div class="info-sub">Response within 24 hours</div>
        </div>
      </div>

      <div class="info-item" style="margin-bottom:0;">
        <div class="info-icon">⏰</div>
        <div>
          <div class="info-label">Customer Care Hours</div>
          <div class="info-value">24 × 7 Online Support</div>
          <div class="info-sub">Flight emergencies handled round the clock</div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- FOOTER -->
<?php include 'footer.php'; ?>

</body>
</html>

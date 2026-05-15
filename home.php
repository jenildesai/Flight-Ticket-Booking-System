<?php
session_start();
$conn = new mysqli("localhost","root","","airline_reservation");
$flights = [];
$r = $conn->query("SELECT * FROM flight ORDER BY flight_number LIMIT 20");
if($r) while($row=$r->fetch_assoc()) $flights[]=$row;
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Udaan Air</title>
<link rel="stylesheet" href="global.css">
<link rel="stylesheet" href="plane-cursor.css">
<link rel="stylesheet" href="home.css">
</head>
<body>
<nav class="g-nav">
  <a href="home.php" class="g-nav-logo">✈ Udaan Air</a>
  <ul class="g-nav-links">
    <li><a href="home.php" class="active">Home</a></li>
    <li><a href="search.php">Flight</a></li>
    <li><a href="pass.php">Pass</a></li>
    <li><a href="seats.php">Seats</a></li>
    <li><a href="tictet.php">Cancel Ticket</a></li>
    <li><a href="contact.php">Contact</a></li>
  </ul>
  <div class="g-nav-right">
    <?php if(isset($_SESSION['user_logged_in'])): ?>
      <span class="g-nav-user">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
      <button class="g-nav-btn" onclick="location.href='logout.php'">Logout</button>
    <?php else: ?>
      <button class="g-nav-btn outline" onclick="location.href='login.php'">Login</button>
      <button class="g-nav-btn" style="background:#1e3a8a;" onclick="location.href='admin.php'">🔒 Admin</button>
    <?php endif; ?>
  </div>
</nav>

<!-- HERO -->
<div class="home-hero">
  <h1>Fly Smarter with Udaan Air ✈</h1>
  <p>Book domestic flights across India at the best prices, instantly.</p>
  <div class="hero-btns">
    <button class="hero-btn-white" onclick="location.href='search.php'">🔍 Search Flights</button>
    <button class="hero-btn-outline" onclick="location.href='pass.php'">🎫 My Boarding Pass</button>
  </div>
</div>

<!-- QUICK SEARCH -->
<div class="quick-card-wrap">
  <div class="quick-card">
    <h3>✈ Quick Search</h3>
    <form method="GET" action="search.php">
      <input type="hidden" name="s" value="1">
      <div class="quick-form">
        <div>
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--muted);margin-bottom:5px;">From</div>
          <?php
            $hconn = new mysqli("localhost","root","","airline_reservation");
            $hs = $hconn->query("SELECT DISTINCT source FROM flight ORDER BY source");
          ?>
          <select name="source" style="background:var(--bg);border:1.5px solid var(--border);border-radius:10px;padding:11px 14px;font-size:14px;font-family:'Poppins';color:var(--ink);width:100%;appearance:none;">
            <option value="">-- Departure --</option>
            <?php if($hs) while($row=$hs->fetch_assoc()): ?>
              <option value="<?= htmlspecialchars($row['source']) ?>"><?= htmlspecialchars($row['source']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div>
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--muted);margin-bottom:5px;">To</div>
          <?php $hd = $hconn->query("SELECT DISTINCT destination FROM flight ORDER BY destination"); ?>
          <select name="destination" style="background:var(--bg);border:1.5px solid var(--border);border-radius:10px;padding:11px 14px;font-size:14px;font-family:'Poppins';color:var(--ink);width:100%;appearance:none;">
            <option value="">-- Destination --</option>
            <?php if($hd) while($row=$hd->fetch_assoc()): ?>
              <option value="<?= htmlspecialchars($row['destination']) ?>"><?= htmlspecialchars($row['destination']) ?></option>
            <?php endwhile; $hconn->close(); ?>
          </select>
        </div>
        <div>
          <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--muted);margin-bottom:5px;">Date</div>
          <input type="date" name="d" min="<?= date('Y-m-d') ?>">
        </div>
        <button type="submit" name="s" value="1" class="g-btn g-btn-primary" style="white-space:nowrap;height:44px;">Search</button>
      </div>
    </form>
  </div>
</div>

<!-- FEATURES -->
<div class="features-section">
  <div class="section-title">Why Choose Udaan Air?</div>
  <div class="section-sub">Fast, reliable and affordable domestic air travel</div>
  <div class="features-grid">
    <div class="feature-card"><div class="feature-icon">💺</div><div class="feature-title">Choose Your Seat</div><div class="feature-desc">Pick your preferred seat from our interactive plane map before booking.</div></div>
    <div class="feature-card"><div class="feature-icon">🎫</div><div class="feature-title">Instant Boarding Pass</div><div class="feature-desc">Download your boarding pass instantly after booking confirmation.</div></div>
    <div class="feature-card"><div class="feature-icon">🔒</div><div class="feature-title">Secure Payments</div><div class="feature-desc">256-bit SSL encrypted transactions for your complete peace of mind.</div></div>
    <div class="feature-card"><div class="feature-icon">✏️</div><div class="feature-title">Easy Changes</div><div class="feature-desc">Update or cancel your ticket anytime with our simple ticket manager.</div></div>
    <div class="feature-card"><div class="feature-icon">💰</div><div class="feature-title">Best Prices</div><div class="feature-desc">Economy, Business and First Class options for every budget.</div></div>
    <div class="feature-card"><div class="feature-icon">🛫</div><div class="feature-title">15+ Routes</div><div class="feature-desc">Connecting major cities across India with frequent departures daily.</div></div>
  </div>
</div>

<!-- FLIGHTS LIST -->
<div class="flights-section">
  <h2>Available Flights</h2>
  <p>Browse and book from our current schedule</p>
  <?php foreach($flights as $fl): ?>
  <div class="ft-card">
    <div><div class="ft-airline"><?= htmlspecialchars($fl['flight']) ?></div><div class="ft-num"><?= htmlspecialchars($fl['flight_number']) ?></div></div>
    <div class="ft-route"><?= htmlspecialchars($fl['source']) ?> <span class="ft-arr">→</span> <?= htmlspecialchars($fl['destination']) ?></div>
    <div class="ft-times"><?= htmlspecialchars($fl['departure_time']) ?> — <?= htmlspecialchars($fl['arrival_time']) ?></div>
    <div class="ft-price">₹<?= number_format($fl['price'],0) ?></div>
    <?php if(isset($_SESSION['user_logged_in'])): ?>
    <a href="search.php?source=<?= urlencode($fl['source']) ?>&destination=<?= urlencode($fl['destination']) ?>&s=1" class="ft-book">Book Now →</a>
    <?php else: ?>
    <a href="login.php" class="ft-book" style="background:#f59e0b;">🔒 Login to Book</a>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<?php include 'footer.php'; ?>
</body>
</html>

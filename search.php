<?php
session_start();
$conn = new mysqli("localhost","root","","airline_reservation");
$results = []; $searched = false;

// Handle BOTH POST (from search page) and GET (from home quick search)
$src  = ''; $dest = ''; $date = '';
if (isset($_POST['s']) || isset($_GET['s'])) {
  $searched = true;
  $src  = isset($_POST['source'])      ? $_POST['source']      : ($_GET['source']      ?? '');
  $dest = isset($_POST['destination']) ? $_POST['destination'] : ($_GET['destination'] ?? '');
  $date = isset($_POST['d'])           ? $_POST['d']           : ($_GET['d']           ?? '');
  $stmt = $conn->prepare("SELECT * FROM flight WHERE source=? AND destination=?");
  if ($stmt) { $stmt->bind_param("ss",$src,$dest); $stmt->execute(); $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); }
}
$cities_src = []; $cities_dst = [];
$r = $conn->query("SELECT DISTINCT source AS c FROM flight ORDER BY source");
if ($r) while ($row=$r->fetch_assoc()) $cities_src[] = $row['c'];
$r2 = $conn->query("SELECT DISTINCT destination AS c FROM flight ORDER BY destination");
if ($r2) while ($row=$r2->fetch_assoc()) $cities_dst[] = $row['c'];
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Search Flights</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="plane-cursor.css">
<link rel="stylesheet" href="search.css">
</head>
<body>

<!-- NAV -->
<nav>
  <div class="nav-logo">✈ Udaan Air</div>
  <ul class="nav-links">
    <li><a href="home.php">Home</a></li>
    <li><a href="search.php" class="active">Flight</a></li>
    <li><a href="pass.php">Pass</a></li>
    <li><a href="seats.php">Seats</a></li>
    <li><a href="tictet.php">Cancel Ticket</a></li>
    <li><a href="contact.php">Contact</a></li>
  </ul>
  <?php if(isset($_SESSION['user_logged_in'])): ?>
    <div style="display:flex;align-items:center;gap:12px;">
      <span class="nav-user">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
      <button class="nav-btn" onclick="location.href='logout.php'">Logout</button>
    </div>
  <?php else: ?>
    <button class="nav-btn" onclick="location.href='login.php'">Login</button>
  <?php endif; ?>
</nav>

<!-- HERO -->
<div class="hero">
  <h1>Find & Book Domestic Flights</h1>
  <p>Search from hundreds of routes across India</p>
</div>

<!-- SEARCH CARD -->
<div class="search-card-wrap">
  <div class="search-card">
    <h2>✈ Search Flights</h2>
    <form method="POST">
      <div class="fields-row">
        <div class="field">
          <label>🛫 Departure City</label>
          <select name="source" required>
            <option value="">-- Select Departure --</option>
            <?php foreach($cities_src as $c): ?>
              <option value="<?= htmlspecialchars($c) ?>" <?= ($src===$c)?'selected':'' ?>>
                <?= htmlspecialchars($c) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label>🛬 Destination City</label>
          <select name="destination" required>
            <option value="">-- Select Destination --</option>
            <?php foreach($cities_dst as $c): ?>
              <option value="<?= htmlspecialchars($c) ?>" <?= ($dest===$c)?'selected':'' ?>>
                <?= htmlspecialchars($c) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="date-field field">
        <label>📅 Travel Date</label>
        <input type="date" name="d" value="<?= htmlspecialchars($date) ?>" min="<?= date('Y-m-d') ?>" required>
      </div>

      <button type="submit" name="s" class="search-btn">🔍 Search Flights</button>
    </form>
  </div>
</div>

<!-- RESULTS -->
<?php if($searched): ?>
<div class="results-wrap" id="resultsSection">
  <div class="results-header">Available Flights</div>
  <div class="results-sub">
    <?= htmlspecialchars($src) ?> → <?= htmlspecialchars($dest) ?>
    <?= !empty($date) ? ' &nbsp;·&nbsp; '.htmlspecialchars($date) : '' ?>
    &nbsp;·&nbsp; <?= count($results) ?> flight<?= count($results)!=1?'s':'' ?> found
  </div>

  <?php if(count($results)): ?>
    <?php foreach($results as $row): ?>
    <div class="flight-card">
      <div class="fc-left">
        <div class="fc-airline"><?= htmlspecialchars($row['flight']) ?></div>
        <div class="fc-num"><?= htmlspecialchars($row['flight_number']) ?></div>
      </div>
      <div class="fc-route">
        <div class="fc-city">
          <div class="fc-city-name"><?= htmlspecialchars($row['source']) ?></div>
          <div class="fc-city-time"><?= htmlspecialchars($row['departure_time']) ?></div>
        </div>
        <div class="fc-mid">
          <div class="fc-line"></div>
          <div class="fc-direct">Direct</div>
        </div>
        <div class="fc-city">
          <div class="fc-city-name"><?= htmlspecialchars($row['destination']) ?></div>
          <div class="fc-city-time"><?= htmlspecialchars($row['arrival_time']) ?></div>
        </div>
      </div>
      <div class="fc-price">
        ₹<?= number_format($row['price'],0) ?>
        <small>per seat</small>
      </div>
      <?php
        $url = 'a.php?flight_number='.urlencode($row['flight_number'])
             .'&source='.urlencode($row['source'])
             .'&destination='.urlencode($row['destination'])
             .'&flight='.urlencode($row['flight'])
             .'&departure_time='.urlencode($row['departure_time'])
             .'&arrival_time='.urlencode($row['arrival_time'])
             .'&price='.urlencode($row['price'])
             .'&date='.urlencode($date);
      ?>
      <?php
        // If not logged in, redirect to login with return URL
        if (isset($_SESSION['user_logged_in'])) {
          $book_href = $url;
        } else {
          $book_href = 'login.php?redirect=' . urlencode($url) . '&msg=login_to_book';
        }
      ?>
      <a href="<?= $book_href ?>" class="fc-book">Book Now →</a>
    </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="no-results">
      ✈ No flights found for <strong><?= htmlspecialchars($src) ?> → <?= htmlspecialchars($dest) ?></strong><br>
      <span style="font-size:12px;margin-top:6px;display:block;">Try different cities or check the date</span>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>


<?php include 'footer.php'; ?>
</body>
</html>

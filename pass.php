<?php
session_start();
$pdo = new PDO("mysql:host=127.0.0.1;dbname=airline_reservation","root","");
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$searchError=''; $data=null;
if($_SERVER["REQUEST_METHOD"]=="POST"){
  $searchInput=trim($_POST['search_input']);
  $searchType=$_POST['search_type'];
  if(empty($searchInput)){$searchError="Please enter a value to search.";}
  else{
    try{
      // Fetch the LATEST confirmed booking for this phone/email
      $col = ($searchType==='phone') ? 'p.phone_number' : 'p.email';
      $stmt=$pdo->prepare("
        SELECT b.*, p.full_name, p.phone_number, p.email
        FROM booking b
        INNER JOIN passenger p ON b.id = p.booking_id
        WHERE $col = ?
          AND (b.status IS NULL OR b.status != 'canceled')
        ORDER BY b.id DESC
        LIMIT 1
      ");
      $stmt->execute([$searchInput]);
      $row=$stmt->fetch(PDO::FETCH_ASSOC);

      if($row){
        $flightNum=$row['flight_number'];
        $stmt2=$pdo->prepare("SELECT * FROM flight WHERE flight_number=?");
        $stmt2->execute([$flightNum]);
        $flight=$stmt2->fetch(PDO::FETCH_ASSOC);
        $data=[
          'passenger_name'=>$row['full_name'],
          'flight_number' =>$flightNum,
          'from'          =>$flight['source']??'',
          'to'            =>$flight['destination']??'',
          'departure_date'=>$row['departure_date'],
          'departure_time'=>$row['departure_time'],
          'seat'          =>$row['seat'],
          'class'         =>$row['preferred_seating'],
          'phone'         =>$row['phone_number'],
          'email'         =>$row['email']
        ];
      } else {
        // Check if they have bookings but all cancelled
        $col2 = ($searchType==='phone') ? 'p.phone_number' : 'p.email';
        $chk=$pdo->prepare("SELECT COUNT(*) FROM booking b INNER JOIN passenger p ON b.id=p.booking_id WHERE $col2=?");
        $chk->execute([$searchInput]);
        if($chk->fetchColumn()>0){
          $searchError="❌ All bookings for this ".($searchType==='phone'?'phone number':'email')." have been cancelled.";
        } else {
          $searchError="No booking found for the provided ".($searchType==='phone'?'phone number':'email').".";
        }
      }
    } catch(PDOException $e){$searchError="Database error: ".$e->getMessage();}
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Boarding Pass — Udaan Air</title>
<link rel="stylesheet" href="global.css">
<link rel="stylesheet" href="plane-cursor.css">
<link rel="stylesheet" href="pass.css">
</head>
<body>
<nav class="g-nav">
  <a href="home.php" class="g-nav-logo">✈ Udaan Air</a>
  <ul class="g-nav-links">
    <li><a href="home.php">Home</a></li>
    <li><a href="search.php">Flight</a></li>
    <li><a href="pass.php" class="active">Pass</a></li>
    <li><a href="seats.php">Seats</a></li>
    <li><a href="tictet.php">Cancel Ticket</a></li>
    <li><a href="contact.php">Contact</a></li>
  </ul>
  <div class="g-nav-right">
    <?php if(isset($_SESSION['user_logged_in'])): ?>
      <span class="g-nav-user">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
      <button class="g-nav-btn" onclick="location.href='logout.php'">Logout</button>
    <?php else: ?>
      <button class="g-nav-btn" onclick="location.href='login.php'">Login</button>
    <?php endif; ?>
  </div>
</nav>

<div class="g-hero">
  <h1>🎫 Boarding Pass</h1>
  <p>Search your ticket using phone number or email</p>
</div>

<div class="g-hero-card-wrap">
  <div class="g-card">
    <div class="g-card-title"><span>🔍</span> Find Your Ticket</div>
    <form method="POST">
      <div class="g-grid2" style="margin-bottom:14px;">
        <div class="g-field">
          <label>Search By</label>
          <select name="search_type">
            <option value="phone">Phone Number</option>
            <option value="email">Email Address</option>
          </select>
        </div>
        <div class="g-field">
          <label>Enter Value</label>
          <input type="text" name="search_input" placeholder="Phone or Email" value="<?= htmlspecialchars($_POST['search_input']??'') ?>" required>
        </div>
      </div>
      <button type="submit" class="g-btn g-btn-primary g-btn-full">🔍 Find Boarding Pass</button>
    </form>
  </div>
</div>

<?php if($searchError): ?>
  <div class="g-wrap"><div class="g-error"><?= $searchError ?></div></div>
<?php endif; ?>

<?php if($data): ?>
<div class="g-wrap" style="margin-top:0;">
  <div class="boarding-pass">
    <div class="bp-header">
      <div>
        <div class="bp-airline">✈ INDIGO AIRLINES — BOARDING PASS</div>
        <h2><?= $data['passenger_name'] ?></h2>
      </div>
      <div style="text-align:right;">
        <div style="font-size:11px;opacity:.7;">FLIGHT</div>
        <div style="font-size:22px;font-weight:700;"><?= $data['flight_number'] ?></div>
      </div>
    </div>
    <div class="bp-body">
      <div class="bp-route">
        <div class="bp-city">
          <div class="bp-iata"><?= strtoupper(substr($data['from'],0,3)) ?></div>
          <div class="bp-city-name"><?= $data['from'] ?></div>
        </div>
        <div class="bp-mid">✈</div>
        <div class="bp-city">
          <div class="bp-iata"><?= strtoupper(substr($data['to'],0,3)) ?></div>
          <div class="bp-city-name"><?= $data['to'] ?></div>
        </div>
      </div>
      <div class="bp-grid">
        <div class="bp-item"><label>Date</label><span><?= $data['departure_date'] ?></span></div>
        <div class="bp-item"><label>Time</label><span><?= $data['departure_time'] ?></span></div>
        <div class="bp-item">
          <label>Seat</label>
          <span>
            <?php
              $seatVal = $data['seat'] ?? '';
              if ($seatVal && $seatVal !== '—') {
                $seatArr = explode(',', $seatVal);
                foreach ($seatArr as $s) {
                  $s = trim($s);
                  if ($s) echo '<span style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;padding:2px 8px;border-radius:5px;font-size:13px;font-weight:700;margin-right:4px;">'.$s.'</span>';
                }
              } else {
                echo '—';
              }
            ?>
          </span>
        </div>
        <div class="bp-item"><label>Class</label><span><?= $data['class']?:'Economy' ?></span></div>
        <div class="bp-item"><label>Phone</label><span><?= $data['phone'] ?></span></div>
        <div class="bp-item"><label>Email</label><span style="font-size:12px;"><?= $data['email'] ?></span></div>
      </div>
    </div>
    <div class="bp-footer">
      <div class="bp-barcode">| ||| | || ||| | ||</div>
      <div style="display:flex;align-items:center;gap:12px;">
        <span class="bp-status">✓ CONFIRMED</span>
        <button class="print-btn" onclick="window.print()">🖨 Print</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php include 'footer.php'; ?>
</body>
</html>

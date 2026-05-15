<?php
session_start();
$host='localhost';$dbname='airline_reservation';$username='root';$password='';
try{$pdo=new PDO("mysql:host=$host;dbname=$dbname",$username,$password);$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);}
catch(PDOException $e){die("DB error: ".$e->getMessage());}
$message='';$flights=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
  $source=$_POST['source']??'';$destination=$_POST['destination']??'';$departure_date=$_POST['departure_date']??'';
  if(!empty($source)&&!empty($destination)){
    $sql="SELECT * FROM flight WHERE source=:source AND destination=:destination";
    if(!empty($departure_date)) $sql.=" AND DATE(departure_time)=:departure_date";
    $stmt=$pdo->prepare($sql);$stmt->bindParam(':source',$source);$stmt->bindParam(':destination',$destination);
    if(!empty($departure_date))$stmt->bindParam(':departure_date',$departure_date);
    $stmt->execute();$flights=$stmt->fetchAll(PDO::FETCH_ASSOC);
    if(empty($flights))$message='no_results';
  } else $message='fill_fields';
}
function getBookedSeats($pdo,$fn,$dd){
  $sql="SELECT COUNT(*) FROM booking WHERE flight_number=:fn";
  if(!empty($dd))$sql.=" AND departure_date=:dd";
  $stmt=$pdo->prepare($sql);$stmt->bindParam(':fn',$fn);
  if(!empty($dd))$stmt->bindParam(':dd',$dd);
  $stmt->execute();return $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Seat Availability — Udaan Air</title>
<link rel="stylesheet" href="global.css">
<link rel="stylesheet" href="plane-cursor.css">
<link rel="stylesheet" href="seats.css">
</head>
<body>
<nav class="g-nav">
  <a href="home.php" class="g-nav-logo">✈ Udaan Air</a>
  <ul class="g-nav-links">
    <li><a href="home.php">Home</a></li>
    <li><a href="search.php">Flight</a></li>
    <li><a href="pass.php">Pass</a></li>
    <li><a href="seats.php" class="active">Seats</a></li>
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
  <h1>💺 Check Seat Availability</h1>
  <p>See available seats on any flight in real-time</p>
</div>

<div class="g-hero-card-wrap">
  <div class="g-card">
    <form method="POST">
      <div class="g-grid3">
        <div class="g-field">
          <label>🛫 Source</label>
          <select name="source" required>
            <option value="">-- Select Source --</option>
            <?php
              $conn2 = new mysqli("localhost","root","","airline_reservation");
              $rs = $conn2->query("SELECT DISTINCT source FROM flight ORDER BY source");
              if ($rs) while ($row=$rs->fetch_assoc()):
            ?>
              <option value="<?= htmlspecialchars($row['source']) ?>" <?= (($_POST['source']??'')===$row['source'])?'selected':'' ?>>
                <?= htmlspecialchars($row['source']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="g-field">
          <label>🛬 Destination</label>
          <select name="destination" required>
            <option value="">-- Select Destination --</option>
            <?php
              $rd = $conn2->query("SELECT DISTINCT destination FROM flight ORDER BY destination");
              if ($rd) while ($row=$rd->fetch_assoc()):
            ?>
              <option value="<?= htmlspecialchars($row['destination']) ?>" <?= (($_POST['destination']??'')===$row['destination'])?'selected':'' ?>>
                <?= htmlspecialchars($row['destination']) ?>
              </option>
            <?php endwhile;
              $conn2->close();
            ?>
          </select>
        </div>
        <div class="g-field">
          <label>📅 Date (optional)</label>
          <input type="date" name="departure_date" value="<?= htmlspecialchars($_POST['departure_date']??'') ?>" min="<?= date('Y-m-d') ?>">
        </div>
      </div>
      <button type="submit" class="g-btn g-btn-primary g-btn-full" style="margin-top:4px;">🔍 Check Availability</button>
    </form>
  </div>
</div>

<?php if($message==='fill_fields'): ?>
  <div class="g-wrap"><div class="g-error">⚠️ Please enter both source and destination.</div></div>
<?php elseif($message==='no_results'): ?>
  <div class="g-wrap"><div class="g-card" style="text-align:center;padding:40px;color:var(--muted);">No flights found for this route.</div></div>
<?php elseif(!empty($flights)): ?>
  <div class="g-wrap-wide" style="margin-top:0;">
    <?php foreach($flights as $fl):
      $dep=$_POST['departure_date']??null;
      $booked=getBookedSeats($pdo,$fl['flight_number'],$dep);
      $total=$fl['seats_available'];
      $avail=max(0,$total-$booked);
      $pct=($total>0)?round(($avail/$total)*100):0;
    ?>
    <div class="seat-result">
      <div>
        <div class="sr-flight"><?= htmlspecialchars($fl['flight_number']) ?></div>
        <div style="font-size:11px;color:var(--muted);"><?= htmlspecialchars($fl['flight']) ?></div>
      </div>
      <div class="sr-route"><?= htmlspecialchars($fl['source']) ?> → <?= htmlspecialchars($fl['destination']) ?></div>
      <div class="divider-v"></div>
      <div class="sr-stat"><div class="sr-num total"><?= $total ?></div><div class="sr-lbl">Total</div></div>
      <div class="sr-stat"><div class="sr-num booked"><?= $booked ?></div><div class="sr-lbl">Booked</div></div>
      <div class="sr-stat"><div class="sr-num avail"><?= $avail ?></div><div class="sr-lbl">Available</div></div>
      <div style="flex:1;min-width:100px;">
        <div style="font-size:11px;color:var(--muted);margin-bottom:5px;"><?= $pct ?>% available</div>
        <div class="bar-wrap"><div class="bar-fill" style="width:<?= $pct ?>%;background:<?= $pct>40?'var(--green)':($pct>15?'var(--gold)':'var(--red)') ?>;"></div></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include 'footer.php'; ?>
</body>
</html>

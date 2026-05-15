<?php
session_start();
$pdo = new PDO("mysql:host=localhost;dbname=airline_reservation","root","");
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$message=''; $msgType='error'; $flightDetails=[]; $showCancelBtn=false; $updateId=null;

if($_SERVER['REQUEST_METHOD']==='POST'){
  $action=$_POST['action']??'';
  $phone=$_POST['phone_number']??'';
  $email=$_POST['email']??'';
  if($action==='fetch'){
    // Search by phone OR email — not both required
    $stmt=$pdo->prepare("
      SELECT b.*,p.full_name,p.phone_number,p.email
      FROM booking b
      INNER JOIN passenger p ON b.id=p.booking_id
      WHERE (p.phone_number=:p OR p.email=:e)
        AND (b.status IS NULL OR b.status='' OR b.status='confirmed' OR b.status NOT IN ('canceled'))
      ORDER BY b.id DESC
    ");
    $stmt->bindParam(':p',$phone);$stmt->bindParam(':e',$email);$stmt->execute();
    $result=$stmt->fetchAll(PDO::FETCH_ASSOC);
    if(!empty($result)){$flightDetails=$result;$msgType='success';$message='Booking found!';$showCancelBtn=true;}
    else{$message='No active booking found. Please check your phone number or email.';}
  } elseif($action==='update'){
    $updateId=(int)$_POST['update_id'];
    $stmt=$pdo->prepare("UPDATE booking SET seat=:s,preferred_seating=:ps,departure_date=:dd,departure_time=:dt WHERE id=:id");
    $stmt->execute([':s'=>$_POST['seat'],':ps'=>$_POST['preferred_seating'],':dd'=>$_POST['departure_date'],':dt'=>$_POST['departure_time'],':id'=>$updateId]);
    $stmt2=$pdo->prepare("UPDATE passenger SET full_name=:fn,phone_number=:ph,email=:em WHERE booking_id=:id");
    $stmt2->execute([':fn'=>$_POST['full_name'],':ph'=>$_POST['phone_number'],':em'=>$_POST['email'],':id'=>$updateId]);
    $msgType='success';$message='✅ Ticket updated successfully!';
  }
}
if($_SERVER['REQUEST_METHOD']==='GET'&&isset($_GET['delete'])){
  $deleteId=(int)$_GET['delete'];
  $stmt=$pdo->prepare("SELECT payment_amount FROM booking WHERE id=:id");
  $stmt->bindParam(':id',$deleteId);$stmt->execute();
  $result=$stmt->fetch(PDO::FETCH_ASSOC);
  if($result){
    $refund=$result['payment_amount']*0.3;
    $pdo->prepare("UPDATE booking SET status='canceled',refund_amount=:r WHERE id=:id")->execute([':r'=>$refund,':id'=>$deleteId]);
    $msgType='success';$message='✅ Ticket cancelled. Refund of ₹'.number_format($refund,2).' will be processed within 5-7 business days.';
  } else $message='Booking not found.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Cancel Ticket — Udaan Air</title>
<link rel="stylesheet" href="global.css">
<link rel="stylesheet" href="plane-cursor.css">
<link rel="stylesheet" href="tictet.css">
</head>
<body>
<nav class="g-nav">
  <a href="home.php" class="g-nav-logo">✈ Udaan Air</a>
  <ul class="g-nav-links">
    <li><a href="home.php">Home</a></li>
    <li><a href="search.php">Flight</a></li>
    <li><a href="pass.php">Pass</a></li>
    <li><a href="seats.php">Seats</a></li>
    <li><a href="tictet.php" class="active">Cancel Ticket</a></li>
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
  <h1>✈ Manage Your Ticket</h1>
  <p>Cancel or update your flight booking</p>
</div>

<div class="g-hero-card-wrap">
  <div class="g-card">
    <div class="g-card-title"><span>🔍</span> Find Your Booking</div>
    <form method="POST">
      <input type="hidden" name="action" value="fetch">
      <div class="g-grid2" style="margin-bottom:14px;">
        <div class="g-field">
          <label>📞 Phone Number</label>
          <input type="text" name="phone_number" placeholder="Registered phone (or leave blank)">
        </div>
        <div class="g-field">
          <label>📧 Email Address</label>
          <input type="email" name="email" placeholder="Registered email (or leave blank)">
        </div>
      </div>
      <div style="font-size:12px;color:var(--muted);margin-bottom:12px;">💡 Enter phone number <strong>or</strong> email — either one is enough to find your booking.</div>
      <button type="submit" class="g-btn g-btn-primary g-btn-full">🔍 Find Booking</button>
    </form>
  </div>
</div>

<?php if($message): ?>
  <div class="g-wrap" style="margin-bottom:16px;">
    <div class="<?= $msgType==='success'?'g-success':'g-error' ?>"><?= $message ?></div>
  </div>
<?php endif; ?>

<?php if(!empty($flightDetails)): ?>
<div class="g-wrap-wide" style="margin-top:0;">
  <div class="refund-note">⚠️ Cancellation Policy: 30% of the ticket price will be refunded. Refunds are processed within 5–7 business days.</div>

  <?php foreach($flightDetails as $fd): ?>
  <div class="ticket-card" style="margin-top:14px;">
    <h4>🎫 Booking #<?= $fd['id'] ?> — <?= htmlspecialchars($fd['flight_number']) ?></h4>
    <form method="POST">
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="update_id" value="<?= $fd['id'] ?>">
      <input type="hidden" name="phone_number" value="<?= htmlspecialchars($fd['phone_number']) ?>">
      <input type="hidden" name="email" value="<?= htmlspecialchars($fd['email']) ?>">
      <div class="ticket-row">
        <div class="ticket-field">
          <label>Passenger Name</label>
          <input type="text" name="full_name" value="<?= htmlspecialchars($fd['full_name']) ?>">
        </div>
        <div class="ticket-field">
          <label>From → To</label>
          <span><?= htmlspecialchars($fd['from_location']) ?> → <?= htmlspecialchars($fd['to_location']) ?></span>
        </div>
        <div class="ticket-field">
          <label>Seat</label>
          <input type="text" name="seat" value="<?= htmlspecialchars($fd['seat']) ?>">
        </div>
      </div>
      <div class="ticket-row">
        <div class="ticket-field">
          <label>Class</label>
          <select name="preferred_seating">
            <option <?= $fd['preferred_seating']==='Economy Class'?'selected':'' ?>>Economy Class</option>
            <option <?= $fd['preferred_seating']==='Business Class'?'selected':'' ?>>Business Class</option>
            <option <?= $fd['preferred_seating']==='First Class'?'selected':'' ?>>First Class</option>
          </select>
        </div>
        <div class="ticket-field">
          <label>Departure Date</label>
          <input type="date" name="departure_date" value="<?= htmlspecialchars($fd['departure_date']) ?>" min="<?= date('Y-m-d') ?>">
        </div>
        <div class="ticket-field">
          <label>Departure Time</label>
          <input type="time" name="departure_time" value="<?= htmlspecialchars($fd['departure_time']) ?>">
        </div>
      </div>
      <div style="display:flex;align-items:center;justify-content:space-between;margin-top:8px;">
        <div style="font-size:13px;color:var(--muted);">
          Amount Paid: <strong style="color:var(--blue);">₹<?= number_format($fd['payment_amount']??0,0) ?></strong>
          &nbsp;|&nbsp; Refund (30%): <strong style="color:var(--green);">₹<?= number_format(($fd['payment_amount']??0)*0.3,0) ?></strong>
        </div>
        <div class="action-row" style="margin-top:0;">
          <button type="submit" class="btn-update">✏️ Update</button>
        </div>
      </div>
    </form>
    <div style="margin-top:8px;">
      <a href="tictet.php?delete=<?= $fd['id'] ?>" class="btn-cancel-ticket" onclick="return confirm('Are you sure you want to cancel this ticket? 30% refund will be processed.')">🗑 Cancel Ticket</a>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include 'footer.php'; ?>
</body>
</html>

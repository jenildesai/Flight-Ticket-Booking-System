<?php
session_start();
$pdo = new PDO("mysql:host=localhost;dbname=airline_reservation","root","");
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$error=''; $success='';
$price    = isset($_GET['price'])&&is_numeric($_GET['price']) ? $_GET['price'] : (isset($_POST['price'])?$_POST['price']:'');
$passname = isset($_GET['full_name'])    ? htmlspecialchars($_GET['full_name'])    : '';
$passnum  = isset($_GET['phone_number']) ? htmlspecialchars($_GET['phone_number']): '';

if($_SERVER['REQUEST_METHOD']==='POST'){
  $cardNumber=$_POST['card_number'];$expiry=$_POST['expiry_date'];$cvv=$_POST['cvv'];$amount=$_POST['price'];
  $passname=$_POST['pname'];$passnum=$_POST['pphone'];
  if(empty($cardNumber)||empty($expiry)||empty($cvv)){$error='All fields are required.';}
  elseif(!preg_match('/^\d{16}$/',$cardNumber)){$error='Card number must be 16 digits.';}
  elseif(!preg_match('/^\d{2}\/\d{2}$/',$expiry)){$error='Expiry format must be MM/YY.';}
  elseif(!preg_match('/^\d{3}$/',$cvv)){$error='CVV must be 3 digits.';}
  else{
    try{
      $pdo->prepare("INSERT INTO payments (full_name,phone_number,card_number,expiry__date,cvv,price,payment_status) VALUES(?,?,?,?,?,?,?)")
          ->execute([$passname,$passnum,$cardNumber,$expiry,$cvv,$amount,'success']);
      $success="Payment successful! ₹".number_format($amount,0)." paid. Booking confirmed.";
    }catch(Exception $e){$error="Payment failed. Please try again.";}
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Payment — Udaan Air</title>
<link rel="stylesheet" href="global.css">
<link rel="stylesheet" href="plane-cursor.css">
<link rel="stylesheet" href="payment.css">
</head>
<body>
<nav class="g-nav">
  <a href="home.php" class="g-nav-logo">✈ Udaan Air</a>
  <ul class="g-nav-links">
    <li><a href="home.php">Home</a></li>
    <li><a href="search.php">Flight</a></li>
    <li><a href="pass.php">Pass</a></li>
  </ul>
  <div class="g-nav-right">
    <?php if(isset($_SESSION['user_logged_in'])): ?>
      <span class="g-nav-user">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
    <?php endif; ?>
  </div>
</nav>

<div class="g-hero">
  <h1>💳 Secure Payment</h1>
  <p>Complete your booking — 256-bit SSL encrypted</p>
</div>

<div class="pay-wrap">
  <div class="pay-card">

    <?php if($success): ?>
    <div class="success-box">
      <div class="success-icon">✅</div>
      <h3>Payment Successful!</h3>
      <p><?= $success ?></p>
      <a href="pass.php" class="g-btn g-btn-primary">View Boarding Pass →</a>
    </div>
    <?php else: ?>

    <div class="amount-box">
      <div class="amt-label">Total Amount to Pay</div>
      <div class="amt-value">₹<?= number_format($price,0) ?></div>
      <?php if($passname): ?>
        <div style="font-size:12px;opacity:.7;margin-top:4px;">Passenger: <?= $passname ?></div>
      <?php endif; ?>
    </div>

    <?php if($error): ?>
      <div class="g-error">⚠️ <?= $error ?></div>
    <?php endif; ?>

    <div class="card-icons">
      <span class="card-icon">VISA</span>
      <span class="card-icon">MASTER</span>
      <span class="card-icon">RUPAY</span>
      <span class="card-icon">UPI</span>
    </div>

    <form method="POST">
      <input type="hidden" name="price"  value="<?= htmlspecialchars($price) ?>">
      <input type="hidden" name="pname"  value="<?= htmlspecialchars($passname) ?>">
      <input type="hidden" name="pphone" value="<?= htmlspecialchars($passnum) ?>">

      <div class="g-field">
        <label>Card Number</label>
        <input type="text" name="card_number" placeholder="16-digit card number" maxlength="16" minlength="16" pattern="[0-9]{16}" oninput="this.value=this.value.replace(/[^0-9]/g,'')" title="Enter exactly 16 digit card number" required>
      </div>
      <div class="g-grid2">
        <div class="g-field">
          <label>Expiry Date (MM/YY)</label>
          <input type="text" name="expiry_date" placeholder="MM/YY" maxlength="5" required>
        </div>
        <div class="g-field">
          <label>CVV</label>
          <input type="password" name="cvv" placeholder="•••" maxlength="3" required>
        </div>
      </div>

      <div class="g-divider"></div>
      <button type="submit" class="g-btn g-btn-primary g-btn-full g-btn-lg">
        🔒 Pay ₹<?= number_format($price,0) ?> Now
      </button>
      <div style="text-align:center;margin-top:12px;font-size:12px;color:var(--subtle);">
        🔒 Your payment is secured & encrypted
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>

<?php include 'footer.php'; ?>
</body>
</html>

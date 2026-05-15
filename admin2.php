<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) { header("Location: admin.php"); exit(); }

$conn = mysqli_connect('localhost','root','','airline_reservation');
if (!$conn) die("Connection failed");

$success = ''; $error = '';
$tab = $_GET['tab'] ?? 'dashboard';

// ── CANCEL TICKET ──
if (isset($_GET['cancel_booking'])) {
    $cbid = (int)$_GET['cancel_booking'];
    $ra = mysqli_query($conn,"SELECT payment_amount FROM booking WHERE id=$cbid");
    if ($ra && $rr = mysqli_fetch_assoc($ra)) {
        $ref = $rr['payment_amount'] * 0.3;
        mysqli_query($conn,"UPDATE booking SET status='canceled', refund_amount=$ref WHERE id=$cbid");
        $success = "Ticket #$cbid cancelled. Refund ₹".number_format($ref,0)." processed.";
    }
}

// ── UPDATE TICKET ──
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_ticket'])) {
    $ubid = (int)$_POST['booking_id'];
    $seat = mysqli_real_escape_string($conn,$_POST['seat']);
    $cls  = mysqli_real_escape_string($conn,$_POST['preferred_seating']);
    $dd   = mysqli_real_escape_string($conn,$_POST['departure_date']);
    $dt   = mysqli_real_escape_string($conn,$_POST['departure_time']);
    $fn   = mysqli_real_escape_string($conn,$_POST['full_name']);
    $ph   = mysqli_real_escape_string($conn,$_POST['phone_number']);
    $em   = mysqli_real_escape_string($conn,$_POST['email']);
    mysqli_query($conn,"UPDATE booking SET seat='$seat',preferred_seating='$cls',departure_date='$dd',departure_time='$dt' WHERE id=$ubid");
    mysqli_query($conn,"UPDATE passenger SET full_name='$fn',phone_number='$ph',email='$em' WHERE booking_id=$ubid");
    $success = "Ticket #$ubid updated!";
}

// ── ADD / UPDATE FLIGHT ──
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_flight'])) {
    $fn  = mysqli_real_escape_string($conn,$_POST['flight_number']);
    $al  = mysqli_real_escape_string($conn,$_POST['flight']);
    $src = mysqli_real_escape_string($conn,$_POST['source']);
    $dst = mysqli_real_escape_string($conn,$_POST['destination']);
    $dt  = mysqli_real_escape_string($conn,str_replace('T',' ',$_POST['departure_time']));
    $at  = mysqli_real_escape_string($conn,str_replace('T',' ',$_POST['arrival_time']));
    $st  = (int)$_POST['seats_available'];
    $pr  = (int)$_POST['price'];
    if (isset($_POST['edit_id']) && $_POST['edit_id']!=='') {
        $eid = (int)$_POST['edit_id'];
        mysqli_query($conn,"UPDATE flight SET flight_number='$fn',flight='$al',source='$src',destination='$dst',departure_time='$dt',arrival_time='$at',seats_available=$st,price=$pr WHERE id=$eid");
        $success = "Flight updated!";
    } else {
        mysqli_query($conn,"INSERT INTO flight (flight_number,flight,source,destination,departure_time,arrival_time,seats_available,price) VALUES ('$fn','$al','$src','$dst','$dt','$at',$st,$pr)");
        $success = "Flight added!";
    }
}

// ── DELETE FLIGHT ──
if (isset($_GET['delete'])) {
    mysqli_query($conn,"DELETE FROM flight WHERE id=".(int)$_GET['delete']);
    $success = "Flight deleted.";
}

// ── EDIT FLIGHT ──
$editFlight = null;
if (isset($_GET['edit'])) {
    $er = mysqli_query($conn,"SELECT * FROM flight WHERE id=".(int)$_GET['edit']);
    if ($er && mysqli_num_rows($er)>0) $editFlight = mysqli_fetch_assoc($er);
}

// ── STATS ──
$totalFlights  = mysqli_fetch_row(mysqli_query($conn,"SELECT COUNT(*) FROM flight"))[0];
$totalBookings = mysqli_fetch_row(mysqli_query($conn,"SELECT COUNT(*) FROM booking WHERE status IS NULL OR status!='canceled'"))[0];
$totalRevenue  = mysqli_fetch_row(mysqli_query($conn,"SELECT COALESCE(SUM(payment_amount),0) FROM booking WHERE status IS NULL OR status!='canceled'"))[0];
$cancelledCnt  = mysqli_fetch_row(mysqli_query($conn,"SELECT COUNT(*) FROM booking WHERE status='canceled'"))[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin — Udaan Air</title>
<link rel="stylesheet" href="global.css">
<link rel="stylesheet" href="plane-cursor.css">
<style>
.admin-wrap{display:flex;min-height:100vh;}
.sidebar{width:230px;flex-shrink:0;background:linear-gradient(180deg,#0f172a 0%,#1e3a8a 100%);display:flex;flex-direction:column;position:sticky;top:0;height:100vh;overflow-y:auto;}
.sb-logo{padding:22px 18px 16px;color:#fff;font-size:16px;font-weight:700;border-bottom:1px solid rgba(255,255,255,.1);}
.sb-sec{padding:12px 16px 4px;font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:rgba(255,255,255,.35);}
.sb-a{display:flex;align-items:center;gap:9px;padding:9px 14px;margin:2px 8px;border-radius:8px;color:rgba(255,255,255,.7);font-size:13px;font-weight:500;text-decoration:none;transition:all .2s;}
.sb-a:hover{background:rgba(255,255,255,.1);color:#fff;}
.sb-a.on{background:rgba(255,255,255,.15);color:#fff;font-weight:700;}
.sb-out{margin:auto 12px 16px;padding:9px 14px;background:rgba(220,38,38,.2);border:1px solid rgba(220,38,38,.3);border-radius:8px;color:#fca5a5;font-size:13px;font-weight:600;text-decoration:none;display:flex;align-items:center;gap:8px;}
.sb-out:hover{background:rgba(220,38,38,.4);color:#fff;}
.main{flex:1;background:var(--bg);}
.topbar{background:#fff;border-bottom:1px solid var(--border);padding:0 26px;height:56px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50;}
.topbar h1{font-size:17px;font-weight:700;}
.apill{background:var(--blue-lt);color:var(--blue);border:1px solid #bfdbfe;border-radius:20px;padding:4px 13px;font-size:12px;font-weight:700;}
.pad{padding:24px;}
.sgrid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px;}
.sc{background:#fff;border:1px solid var(--border);border-radius:13px;padding:18px;display:flex;align-items:center;gap:12px;box-shadow:0 1px 4px rgba(0,0,0,.05);}
.si{width:44px;height:44px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
.si.b{background:#eff6ff;}.si.g{background:#f0fdf4;}.si.y{background:#fffbeb;}.si.r{background:#fef2f2;}
.sl{font-size:11px;color:var(--muted);margin-bottom:3px;}
.sv{font-size:24px;font-weight:700;line-height:1;}
.fcard{background:#fff;border:1px solid var(--border);border-radius:14px;padding:22px;margin-bottom:20px;box-shadow:0 1px 5px rgba(0,0,0,.04);}
.fcard h3{font-size:14px;font-weight:700;margin-bottom:16px;}
.fi{margin-bottom:12px;}
.fi label{display:block;font-size:10px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:var(--muted);margin-bottom:4px;}
.fi input,.fi select{width:100%;background:var(--bg);border:1.5px solid var(--border);border-radius:8px;padding:9px 12px;font-size:13px;font-family:'Poppins';color:var(--ink);}
.fi input:focus,.fi select:focus{outline:none;border-color:var(--blue);background:var(--blue-lt);}
.g2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.g3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;}
.g4{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:12px;}
.tw{background:#fff;border:1px solid var(--border);border-radius:13px;overflow:hidden;box-shadow:0 1px 5px rgba(0,0,0,.04);margin-bottom:20px;}
.tw table{width:100%;border-collapse:collapse;}
.tw th{background:#f8faff;color:var(--muted);font-size:10px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;padding:11px 14px;text-align:left;border-bottom:1px solid var(--border);}
.tw td{padding:11px 14px;font-size:12.5px;border-bottom:1px solid var(--border);vertical-align:middle;}
.tw tr:last-child td{border-bottom:none;}
.tw tr:hover td{background:#f9fbff;}
.ae{background:var(--blue-lt);color:var(--blue);border:none;padding:4px 11px;border-radius:5px;font-size:11px;font-weight:700;text-decoration:none;margin-right:3px;}
.ae:hover{background:var(--blue);color:#fff;}
.ad{background:#fef2f2;color:var(--red);border:none;padding:4px 11px;border-radius:5px;font-size:11px;font-weight:700;text-decoration:none;}
.ad:hover{background:var(--red);color:#fff;}
.sh{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;}
.sh h2{font-size:16px;font-weight:700;}
.bcard{background:#fff;border:1px solid var(--border);border-radius:13px;padding:16px 18px;margin-bottom:10px;box-shadow:0 1px 4px rgba(0,0,0,.04);}
.bhead{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:8px;}
.bfn{font-weight:700;font-size:15px;}.ban{font-size:12px;color:var(--muted);}
.bst{display:flex;gap:18px;}
.bsv{font-size:19px;font-weight:700;color:var(--blue);text-align:center;}
.bsl{font-size:10px;color:var(--subtle);text-transform:uppercase;letter-spacing:.4px;text-align:center;}
.srow{display:flex;flex-wrap:wrap;gap:4px;margin-top:8px;}
.stag{background:var(--blue-lt);color:var(--blue);border:1px solid #bfdbfe;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:700;}
.bar{height:6px;background:var(--border);border-radius:3px;overflow:hidden;margin-top:8px;}
.barf{height:100%;border-radius:3px;}
</style>
</head>
<body>
<div class="admin-wrap">

<!-- SIDEBAR -->
<div class="sidebar">
  <div class="sb-logo">🛡️ Udaan Air Admin</div>
  <div class="sb-sec">Navigation</div>
  <a href="?tab=dashboard" class="sb-a <?= $tab==='dashboard'?'on':'' ?>">📊 Dashboard</a>
  <a href="?tab=flights"   class="sb-a <?= $tab==='flights'  ?'on':'' ?>">✈️ Manage Flights</a>
  <a href="?tab=bookings"  class="sb-a <?= $tab==='bookings' ?'on':'' ?>">🎫 Bookings & Seats</a>
  <a href="?tab=revenue"   class="sb-a <?= $tab==='revenue'  ?'on':'' ?>">💰 Revenue Report</a>
  <a href="?tab=cancel"    class="sb-a <?= $tab==='cancel'   ?'on':'' ?>">🚫 Ticket Cancellation</a>
  <div class="sb-sec">Other</div>
  <a href="home.php" class="sb-a">🌐 View Website</a>
  <a href="logout.php" class="sb-out">🚪 Logout</a>
</div>

<!-- MAIN -->
<div class="main">
  <div class="topbar">
    <?php
      $titles = ['dashboard'=>'Dashboard','flights'=>'Manage Flights','bookings'=>'Bookings & Seats','revenue'=>'Revenue Report','cancel'=>'Ticket Cancellation'];
      echo '<h1>'.(isset($titles[$tab])?$titles[$tab]:'Dashboard').'</h1>';
    ?>
    <div class="apill">👤 <?= htmlspecialchars($_SESSION['Username']) ?></div>
  </div>

  <div class="pad">
    <?php if ($success): ?><div class="g-success" style="margin-bottom:16px;">✅ <?= $success ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="g-error"   style="margin-bottom:16px;">⚠️ <?= $error   ?></div><?php endif; ?>

    <?php if ($tab === 'dashboard'): ?>
    <!-- ===== DASHBOARD ===== -->
    <div class="sgrid">
      <div class="sc"><div class="si b">✈️</div><div><div class="sl">Total Flights</div><div class="sv"><?= $totalFlights ?></div></div></div>
      <div class="sc"><div class="si g">🎫</div><div><div class="sl">Bookings</div><div class="sv"><?= $totalBookings ?></div></div></div>
      <div class="sc"><div class="si y">💰</div><div><div class="sl">Revenue</div><div class="sv" style="font-size:18px;">₹<?= number_format($totalRevenue,0) ?></div></div></div>
      <div class="sc"><div class="si r">❌</div><div><div class="sl">Cancelled</div><div class="sv"><?= $cancelledCnt ?></div></div></div>
    </div>
    <div class="sh"><h2>✈ All Flights</h2><a href="?tab=flights" class="g-btn g-btn-primary" style="font-size:12px;padding:7px 14px;">+ Add Flight</a></div>
    <div class="tw"><table>
      <tr><th>Flight #</th><th>Airline</th><th>Route</th><th>Departure</th><th>Arrival</th><th>Seats</th><th>Price</th><th>Actions</th></tr>
      <?php $q=mysqli_query($conn,"SELECT * FROM flight ORDER BY flight_number"); while($r=mysqli_fetch_assoc($q)): ?>
      <tr>
        <td><strong><?= htmlspecialchars($r['flight_number']) ?></strong></td>
        <td><?= htmlspecialchars($r['flight']) ?></td>
        <td><?= htmlspecialchars($r['source']) ?> → <?= htmlspecialchars($r['destination']) ?></td>
        <td><?= htmlspecialchars($r['departure_time']) ?></td>
        <td><?= htmlspecialchars($r['arrival_time']) ?></td>
        <td><?= $r['seats_available'] ?></td>
        <td>₹<?= number_format($r['price'],0) ?></td>
        <td><a href="?tab=flights&edit=<?= $r['id'] ?>" class="ae">✏️ Edit</a><a href="?tab=flights&delete=<?= $r['id'] ?>" class="ad" onclick="return confirm('Delete?')">🗑</a></td>
      </tr>
      <?php endwhile; ?>
    </table></div>

    <?php elseif ($tab === 'flights'): ?>
    <!-- ===== FLIGHTS ===== -->
    <div class="fcard">
      <h3><?= $editFlight ? '✏️ Edit Flight' : '➕ Add New Flight' ?></h3>
      <form method="POST">
        <input type="hidden" name="save_flight" value="1">
        <?php if ($editFlight): ?><input type="hidden" name="edit_id" value="<?= $editFlight['id'] ?>"><?php endif; ?>
        <div class="g2">
          <div class="fi"><label>Flight Number</label><input type="text" name="flight_number" value="<?= htmlspecialchars($editFlight['flight_number']??'') ?>" required></div>
          <div class="fi"><label>Airline Name</label><input type="text" name="flight" value="<?= htmlspecialchars($editFlight['flight']??'') ?>" required></div>
        </div>
        <div class="g2">
          <div class="fi"><label>Departure City</label><input type="text" name="source" value="<?= htmlspecialchars($editFlight['source']??'') ?>" required></div>
          <div class="fi"><label>Destination City</label><input type="text" name="destination" value="<?= htmlspecialchars($editFlight['destination']??'') ?>" required></div>
        </div>
        <div class="g2">
          <div class="fi"><label>Departure Time</label><input type="datetime-local" name="departure_time" value="<?= htmlspecialchars(str_replace(' ','T',$editFlight['departure_time']??'')) ?>" required></div>
          <div class="fi"><label>Arrival Time</label><input type="datetime-local" name="arrival_time" value="<?= htmlspecialchars(str_replace(' ','T',$editFlight['arrival_time']??'')) ?>" required></div>
        </div>
        <div class="g2">
          <div class="fi"><label>Available Seats</label><input type="number" name="seats_available" min="1" value="<?= htmlspecialchars($editFlight['seats_available']??'') ?>" required></div>
          <div class="fi"><label>Base Price (₹)</label><input type="number" name="price" min="1" value="<?= htmlspecialchars($editFlight['price']??'') ?>" required></div>
        </div>
        <div style="display:flex;gap:10px;margin-top:4px;">
          <button type="submit" class="g-btn g-btn-primary"><?= $editFlight ? '💾 Update' : '➕ Add Flight' ?></button>
          <?php if ($editFlight): ?><a href="?tab=flights" class="g-btn g-btn-outline">✕ Cancel</a><?php endif; ?>
        </div>
      </form>
    </div>
    <div class="sh"><h2>All Flights</h2></div>
    <div class="tw"><table>
      <tr><th>Flight #</th><th>Airline</th><th>Route</th><th>Departure</th><th>Arrival</th><th>Seats</th><th>Price</th><th>Actions</th></tr>
      <?php $q2=mysqli_query($conn,"SELECT * FROM flight ORDER BY flight_number"); while($r=mysqli_fetch_assoc($q2)): ?>
      <tr>
        <td><strong><?= htmlspecialchars($r['flight_number']) ?></strong></td>
        <td><?= htmlspecialchars($r['flight']) ?></td>
        <td><?= htmlspecialchars($r['source']) ?> → <?= htmlspecialchars($r['destination']) ?></td>
        <td><?= htmlspecialchars($r['departure_time']) ?></td>
        <td><?= htmlspecialchars($r['arrival_time']) ?></td>
        <td><?= $r['seats_available'] ?></td>
        <td>₹<?= number_format($r['price'],0) ?></td>
        <td><a href="?tab=flights&edit=<?= $r['id'] ?>" class="ae">✏️ Edit</a><a href="?tab=flights&delete=<?= $r['id'] ?>" class="ad" onclick="return confirm('Delete?')">🗑</a></td>
      </tr>
      <?php endwhile; ?>
    </table></div>

    <?php elseif ($tab === 'bookings'): ?>
    <!-- ===== BOOKINGS ===== -->
    <?php
      $selFlight = $_GET['fn'] ?? '';
      $flList = mysqli_query($conn,"SELECT flight_number,flight,source,destination FROM flight ORDER BY flight_number");
      $flArr = [];
      while ($fl=mysqli_fetch_assoc($flList)) $flArr[] = $fl;
      if (!$selFlight && count($flArr)>0) $selFlight = $flArr[0]['flight_number'];
    ?>
    <div class="sh"><h2>🎫 Bookings per Flight</h2></div>
    <div class="fcard" style="margin-bottom:18px;padding:16px 18px;">
      <form method="GET" style="display:flex;align-items:center;gap:12px;">
        <input type="hidden" name="tab" value="bookings">
        <span style="font-size:13px;font-weight:700;color:var(--muted);white-space:nowrap;">✈ Select Flight:</span>
        <select name="fn" onchange="this.form.submit()" style="flex:1;background:var(--bg);border:1.5px solid var(--border);border-radius:9px;padding:9px 12px;font-size:13px;font-family:'Poppins';color:var(--ink);">
          <?php foreach ($flArr as $fl): ?>
            <option value="<?= htmlspecialchars($fl['flight_number']) ?>" <?= $selFlight===$fl['flight_number']?'selected':'' ?>>
              <?= htmlspecialchars($fl['flight_number']) ?> — <?= htmlspecialchars($fl['flight']??'') ?> (<?= htmlspecialchars($fl['source']??'') ?> → <?= htmlspecialchars($fl['destination']??'') ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
    <?php
      if ($selFlight) {
        $sfn = mysqli_real_escape_string($conn,$selFlight);
        $bks = mysqli_query($conn,"SELECT b.flight_number,f.flight,f.source,f.destination,f.seats_available,COUNT(b.id) AS cnt,SUM(b.payment_amount) AS rev,GROUP_CONCAT(b.seat ORDER BY b.seat SEPARATOR ', ') AS seats FROM booking b LEFT JOIN flight f ON b.flight_number=f.flight_number WHERE (b.status IS NULL OR b.status!='canceled') AND b.flight_number='$sfn' GROUP BY b.flight_number");
        $bk = mysqli_fetch_assoc($bks);
        if ($bk) {
          $tot = intval($bk['seats_available']??0);
          $cnt = intval($bk['cnt']);
          $pct = $tot>0 ? min(100,round($cnt/$tot*100)) : 0;
          $col = $pct>70?'#dc2626':($pct>40?'#f59e0b':'#16a34a');
    ?>
    <div class="bcard">
      <div class="bhead">
        <div>
          <div class="bfn">✈ <?= htmlspecialchars($bk['flight_number']) ?></div>
          <div class="ban"><?= htmlspecialchars($bk['flight']??'') ?></div>
          <div style="font-size:12px;color:var(--muted);margin-top:2px;"><?= htmlspecialchars($bk['source']??'') ?> → <?= htmlspecialchars($bk['destination']??'') ?></div>
        </div>
        <div class="bst">
          <div><div class="bsv"><?= $cnt ?></div><div class="bsl">Booked</div></div>
          <div><div class="bsv" style="color:var(--green);"><?= max(0,$tot-$cnt) ?></div><div class="bsl">Available</div></div>
          <div><div class="bsv" style="color:#f59e0b;"><?= $pct ?>%</div><div class="bsl">Occupied</div></div>
          <div><div class="bsv" style="color:var(--blue);">₹<?= number_format($bk['rev'],0) ?></div><div class="bsl">Revenue</div></div>
        </div>
      </div>
      <div class="bar"><div class="barf" style="width:<?= $pct ?>%;background:<?= $col ?>;"></div></div>
      <?php if ($bk['seats']): ?>
      <div style="margin-top:10px;">
        <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--subtle);margin-bottom:6px;">Booked Seats</div>
        <div class="srow">
          <?php foreach (explode(', ',$bk['seats']) as $s): if (trim($s)): ?>
            <span class="stag"><?= htmlspecialchars(trim($s)) ?></span>
          <?php endif; endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
      <!-- Passenger list -->
      <?php
        $plist = mysqli_query($conn,"SELECT p.full_name,p.phone_number,b.seat,b.preferred_seating,b.payment_amount FROM booking b LEFT JOIN passenger p ON b.id=p.booking_id WHERE (b.status IS NULL OR b.status!='canceled') AND b.flight_number='$sfn' ORDER BY b.id");
      ?>
      <div style="margin-top:14px;border-top:1px solid var(--border);padding-top:12px;">
        <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--subtle);margin-bottom:8px;">Passengers</div>
        <div class="tw" style="margin:0;"><table>
          <tr><th>Name</th><th>Phone</th><th>Seat</th><th>Class</th><th>Paid</th></tr>
          <?php while ($p=mysqli_fetch_assoc($plist)): ?>
          <tr>
            <td><?= htmlspecialchars($p['full_name']??'—') ?></td>
            <td style="color:var(--muted);"><?= htmlspecialchars($p['phone_number']??'—') ?></td>
            <td><span class="stag"><?= htmlspecialchars($p['seat']??'—') ?></span></td>
            <td><?= htmlspecialchars($p['preferred_seating']??'—') ?></td>
            <td><strong style="color:var(--green);">₹<?= number_format($p['payment_amount']??0,0) ?></strong></td>
          </tr>
          <?php endwhile; ?>
        </table></div>
      </div>
    </div>
    <?php
        } else {
          echo '<div style="background:#fff;border:1px solid var(--border);border-radius:13px;padding:36px;text-align:center;color:var(--muted);">No confirmed bookings for this flight.</div>';
        }
      }
    ?>

    <?php elseif ($tab === 'revenue'): ?>
    <!-- ===== REVENUE ===== -->
    <?php $refunds = mysqli_fetch_row(mysqli_query($conn,"SELECT COALESCE(SUM(refund_amount),0) FROM booking WHERE status='canceled'"))[0]; ?>
    <div class="sgrid" style="grid-template-columns:repeat(3,1fr);">
      <div class="sc"><div class="si g">💰</div><div><div class="sl">Total Revenue</div><div class="sv" style="font-size:18px;">₹<?= number_format($totalRevenue,0) ?></div></div></div>
      <div class="sc"><div class="si b">📊</div><div><div class="sl">Avg per Booking</div><div class="sv" style="font-size:18px;">₹<?= $totalBookings>0?number_format($totalRevenue/$totalBookings,0):0 ?></div></div></div>
      <div class="sc"><div class="si r">🔄</div><div><div class="sl">Refunds Issued</div><div class="sv" style="font-size:18px;">₹<?= number_format($refunds,0) ?></div></div></div>
    </div>
    <div class="sh"><h2>💰 Revenue — Flight Wise</h2></div>
    <div class="tw"><table>
      <tr><th>Flight #</th><th>Airline</th><th>Route</th><th>Bookings</th><th>Revenue</th><th>Avg</th></tr>
      <?php $rq=mysqli_query($conn,"SELECT b.flight_number,f.flight,f.source,f.destination,COUNT(b.id) AS cnt,SUM(b.payment_amount) AS rev FROM booking b LEFT JOIN flight f ON b.flight_number=f.flight_number WHERE b.status IS NULL OR b.status!='canceled' GROUP BY b.flight_number ORDER BY rev DESC"); while($r=mysqli_fetch_assoc($rq)): ?>
      <tr>
        <td><strong><?= htmlspecialchars($r['flight_number']) ?></strong></td>
        <td><?= htmlspecialchars($r['flight']??'—') ?></td>
        <td><?= htmlspecialchars($r['source']??'') ?> → <?= htmlspecialchars($r['destination']??'') ?></td>
        <td><span class="g-badge g-badge-blue"><?= $r['cnt'] ?> bookings</span></td>
        <td><strong style="color:var(--green);">₹<?= number_format($r['rev'],0) ?></strong></td>
        <td>₹<?= $r['cnt']>0?number_format($r['rev']/$r['cnt'],0):0 ?></td>
      </tr>
      <?php endwhile; ?>
    </table></div>
    <div class="sh"><h2>📋 All Booking Records</h2></div>
    <div class="tw"><table>
      <tr><th>ID</th><th>Flight</th><th>Route</th><th>Passenger</th><th>Seat</th><th>Amount</th><th>Status</th></tr>
      <?php $aq=mysqli_query($conn,"SELECT b.id,b.flight_number,b.from_location,b.to_location,b.seat,b.payment_amount,b.status,p.full_name,p.phone_number FROM booking b LEFT JOIN passenger p ON b.id=p.booking_id ORDER BY b.id DESC LIMIT 50"); while($r=mysqli_fetch_assoc($aq)): ?>
      <tr>
        <td><strong>#<?= $r['id'] ?></strong></td>
        <td><?= htmlspecialchars($r['flight_number']) ?></td>
        <td><?= htmlspecialchars($r['from_location']) ?> → <?= htmlspecialchars($r['to_location']) ?></td>
        <td><?= htmlspecialchars($r['full_name']??'—') ?><br><span style="font-size:11px;color:var(--muted);"><?= htmlspecialchars($r['phone_number']??'') ?></span></td>
        <td><?= htmlspecialchars($r['seat']??'—') ?></td>
        <td><strong>₹<?= number_format($r['payment_amount'],0) ?></strong></td>
        <td><?= ($r['status']??'')==='canceled'?'<span class="g-badge g-badge-red">Cancelled</span>':'<span class="g-badge g-badge-green">Confirmed</span>' ?></td>
      </tr>
      <?php endwhile; ?>
    </table></div>

    <?php elseif ($tab === 'cancel'): ?>
    <!-- ===== TICKET CANCELLATION ===== -->
    <?php
      $searchPhone = $_GET['search_phone'] ?? '';
      $searchId    = $_GET['search_id']    ?? '';
      $editBid     = isset($_GET['edit_bid']) ? (int)$_GET['edit_bid'] : 0;
      $bookings    = [];
      if ($searchPhone || $searchId) {
        $where = "WHERE (b.status IS NULL OR b.status!='canceled')";
        if ($searchPhone) $where .= " AND p.phone_number='".mysqli_real_escape_string($conn,$searchPhone)."'";
        if ($searchId)    $where .= " AND b.id=".(int)$searchId;
        $bq = mysqli_query($conn,"SELECT b.*,p.full_name,p.phone_number,p.email FROM booking b LEFT JOIN passenger p ON b.id=p.booking_id $where ORDER BY b.id DESC");
        while ($br=mysqli_fetch_assoc($bq)) $bookings[] = $br;
      }
      $editData = null;
      if ($editBid) {
        $eq = mysqli_query($conn,"SELECT b.*,p.full_name,p.phone_number,p.email FROM booking b LEFT JOIN passenger p ON b.id=p.booking_id WHERE b.id=$editBid");
        if ($eq) $editData = mysqli_fetch_assoc($eq);
      }
    ?>
    <!-- Search -->
    <div class="fcard" style="margin-bottom:18px;">
      <h3>🔍 Search Booking</h3>
      <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
        <input type="hidden" name="tab" value="cancel">
        <div style="flex:1;min-width:160px;">
          <div style="font-size:10px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:var(--muted);margin-bottom:4px;">Booking ID</div>
          <input type="number" name="search_id" placeholder="e.g. 12" value="<?= htmlspecialchars($searchId) ?>" style="width:100%;background:var(--bg);border:1.5px solid var(--border);border-radius:8px;padding:9px 12px;font-size:13px;font-family:'Poppins';">
        </div>
        <div style="flex:1;min-width:160px;">
          <div style="font-size:10px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:var(--muted);margin-bottom:4px;">Passenger Phone</div>
          <input type="text" name="search_phone" placeholder="e.g. 9876543210" value="<?= htmlspecialchars($searchPhone) ?>" style="width:100%;background:var(--bg);border:1.5px solid var(--border);border-radius:8px;padding:9px 12px;font-size:13px;font-family:'Poppins';">
        </div>
        <button type="submit" class="g-btn g-btn-primary" style="height:40px;">🔍 Search</button>
        <a href="?tab=cancel" class="g-btn g-btn-outline" style="height:40px;line-height:18px;">✕ Clear</a>
      </form>
    </div>
    <!-- Edit form -->
    <?php if ($editData): ?>
    <div class="fcard" style="border-left:4px solid var(--blue);margin-bottom:18px;">
      <h3>✏️ Edit Booking #<?= $editData['id'] ?></h3>
      <form method="POST">
        <input type="hidden" name="update_ticket" value="1">
        <input type="hidden" name="booking_id" value="<?= $editData['id'] ?>">
        <div class="g3">
          <div class="fi"><label>Passenger Name</label><input type="text" name="full_name" value="<?= htmlspecialchars($editData['full_name']??'') ?>"></div>
          <div class="fi"><label>Phone</label><input type="text" name="phone_number" value="<?= htmlspecialchars($editData['phone_number']??'') ?>"></div>
          <div class="fi"><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($editData['email']??'') ?>"></div>
        </div>
        <div class="g4">
          <div class="fi"><label>Seat</label><input type="text" name="seat" value="<?= htmlspecialchars($editData['seat']??'') ?>"></div>
          <div class="fi"><label>Class</label>
            <select name="preferred_seating">
              <option <?= ($editData['preferred_seating']??'')==='Economy Class'?'selected':'' ?>>Economy Class</option>
              <option <?= ($editData['preferred_seating']??'')==='Business Class'?'selected':'' ?>>Business Class</option>
              <option <?= ($editData['preferred_seating']??'')==='First Class'?'selected':'' ?>>First Class</option>
            </select>
          </div>
          <div class="fi"><label>Departure Date</label><input type="date" name="departure_date" value="<?= htmlspecialchars($editData['departure_date']??'') ?>"></div>
          <div class="fi"><label>Departure Time</label><input type="time" name="departure_time" value="<?= htmlspecialchars($editData['departure_time']??'') ?>"></div>
        </div>
        <div style="display:flex;gap:10px;margin-top:4px;">
          <button type="submit" class="g-btn g-btn-primary">💾 Save Changes</button>
          <a href="?tab=cancel<?= $searchPhone?'&search_phone='.urlencode($searchPhone):'' ?><?= $searchId?'&search_id='.urlencode($searchId):'' ?>" class="g-btn g-btn-outline">✕ Cancel</a>
        </div>
      </form>
    </div>
    <?php endif; ?>
    <!-- Results -->
    <?php if (!empty($bookings)): ?>
    <div class="tw"><table>
      <tr><th>ID</th><th>Flight</th><th>Passenger</th><th>Route</th><th>Seat/Class</th><th>Date</th><th>Amount</th><th>Actions</th></tr>
      <?php foreach ($bookings as $bk): ?>
      <tr>
        <td><strong>#<?= $bk['id'] ?></strong></td>
        <td><?= htmlspecialchars($bk['flight_number']) ?></td>
        <td><?= htmlspecialchars($bk['full_name']??'—') ?><br><span style="font-size:11px;color:var(--muted);"><?= htmlspecialchars($bk['phone_number']??'') ?></span></td>
        <td><?= htmlspecialchars($bk['from_location']) ?> → <?= htmlspecialchars($bk['to_location']) ?></td>
        <td><span class="stag"><?= htmlspecialchars($bk['seat']??'—') ?></span><br><span style="font-size:11px;color:var(--muted);"><?= htmlspecialchars($bk['preferred_seating']??'') ?></span></td>
        <td style="font-size:12px;"><?= htmlspecialchars($bk['departure_date']??'') ?></td>
        <td><strong style="color:var(--green);">₹<?= number_format($bk['payment_amount']??0,0) ?></strong><br><span style="font-size:11px;color:var(--muted);">Refund: ₹<?= number_format(($bk['payment_amount']??0)*0.3,0) ?></span></td>
        <td style="white-space:nowrap;">
          <a href="?tab=cancel&edit_bid=<?= $bk['id'] ?><?= $searchPhone?'&search_phone='.urlencode($searchPhone):'' ?><?= $searchId?'&search_id='.urlencode($searchId):'' ?>" class="ae">✏️ Edit</a>
          <a href="?tab=cancel&cancel_booking=<?= $bk['id'] ?><?= $searchPhone?'&search_phone='.urlencode($searchPhone):'' ?>" class="ad" onclick="return confirm('Cancel ticket #<?= $bk['id'] ?>?')">🚫 Cancel</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php elseif ($searchPhone || $searchId): ?>
      <div style="background:#fff;border:1px solid var(--border);border-radius:13px;padding:36px;text-align:center;color:var(--muted);">No active bookings found.</div>
    <?php else: ?>
    <div class="sh"><h2>📋 All Active Bookings</h2></div>
    <div class="tw"><table>
      <tr><th>ID</th><th>Flight</th><th>Passenger</th><th>Route</th><th>Seat</th><th>Amount</th><th>Actions</th></tr>
      <?php $aq2=mysqli_query($conn,"SELECT b.*,p.full_name,p.phone_number FROM booking b LEFT JOIN passenger p ON b.id=p.booking_id WHERE b.status IS NULL OR b.status!='canceled' ORDER BY b.id DESC LIMIT 30"); while($ab=mysqli_fetch_assoc($aq2)): ?>
      <tr>
        <td><strong>#<?= $ab['id'] ?></strong></td>
        <td><?= htmlspecialchars($ab['flight_number']) ?></td>
        <td><?= htmlspecialchars($ab['full_name']??'—') ?><br><span style="font-size:11px;color:var(--muted);"><?= htmlspecialchars($ab['phone_number']??'') ?></span></td>
        <td><?= htmlspecialchars($ab['from_location']) ?> → <?= htmlspecialchars($ab['to_location']) ?></td>
        <td><span class="stag"><?= htmlspecialchars($ab['seat']??'—') ?></span></td>
        <td><strong style="color:var(--green);">₹<?= number_format($ab['payment_amount']??0,0) ?></strong></td>
        <td style="white-space:nowrap;">
          <a href="?tab=cancel&edit_bid=<?= $ab['id'] ?>" class="ae">✏️ Edit</a>
          <a href="?tab=cancel&cancel_booking=<?= $ab['id'] ?>" class="ad" onclick="return confirm('Cancel ticket #<?= $ab['id'] ?>?')">🚫 Cancel</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </table></div>
    <?php endif; ?>

    <?php endif; ?>

  </div>
</div>
</div>
</body>
</html>

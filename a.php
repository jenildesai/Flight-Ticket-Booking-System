<?php
session_start();
$conn = mysqli_connect("localhost","root","","airline_reservation");
if (!$conn) die("Connection failed: ".mysqli_connect_error());

$error = '';

// Flight info from URL
$flight_number  = htmlspecialchars($_GET['flight_number']  ?? '');
$source         = htmlspecialchars($_GET['source']         ?? '');
$destination    = htmlspecialchars($_GET['destination']    ?? '');
$flight         = htmlspecialchars($_GET['flight']         ?? '');
$departure_time = htmlspecialchars($_GET['departure_time'] ?? '');
$arrival_time   = htmlspecialchars($_GET['arrival_time']   ?? '');
$base_price     = floatval($_GET['price'] ?? 0);

// Fetch already booked seats for this flight
$booked_seats_arr = [];
if (!empty($flight_number)) {
    $fn_clean = mysqli_real_escape_string($conn, $flight_number);
    $bs_result = mysqli_query($conn, "SELECT seat FROM booking WHERE flight_number='$fn_clean' AND (status IS NULL OR status != 'canceled') AND seat IS NOT NULL AND seat != ''");
    while ($bs_row = mysqli_fetch_assoc($bs_result)) {
        foreach (explode(',', $bs_row['seat']) as $s) {
            $s = trim($s);
            if ($s) $booked_seats_arr[] = $s;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f_number = $_POST['flight_number'];
    $from     = $_POST['from'];
    $to       = $_POST['to'];
    $ddate    = $_POST['date'];
    $dtime    = $_POST['time'];
    $pairline = $_POST['airline'];
    $pseat    = mysqli_real_escape_string($conn, $_POST['preseat'] ?? '');
    $seats    = mysqli_real_escape_string($conn, $_POST['seats']   ?? '');
    $adult    = intval($_POST['adult']);
    $chil     = intval($_POST['chil']);
    $infant   = intval($_POST['infant']);
    $fare     = $_POST['fare_type'];
    $rdate    = $_POST['rdate']  ?? '';
    $rtime    = $_POST['rtime']  ?? '';
    $antmes   = $_POST['anymes'] ?? '';
    $total    = floatval($_POST['total_price']);

    $sql = "INSERT INTO booking (flight_number,from_location,to_location,departure_date,departure_time,
            preferred_airline,preferred_seating,seat,adult,children,infant,fare_type,
            return_date,return_time,any_message,payment_amount)
            VALUES ('$f_number','$from','$to','$ddate','$dtime','$pairline',
            '$pseat','$seats',$adult,$chil,$infant,'$fare','$rdate','$rtime','$antmes',$total)";

    if (mysqli_query($conn, $sql)) {
        $booking_id  = mysqli_insert_id($conn);
        $full_names  = $_POST['full_name'];
        $phones      = $_POST['phone_number'];
        $emails      = $_POST['email'];
        $all_ok      = true;

        foreach ($full_names as $i => $fn) {
            $fn = mysqli_real_escape_string($conn, $fn);
            $pn = mysqli_real_escape_string($conn, $phones[$i]);
            $em = mysqli_real_escape_string($conn, $emails[$i]);
            if (!mysqli_query($conn,"INSERT INTO passenger (booking_id,full_name,phone_number,email) VALUES ('$booking_id','$fn','$pn','$em')")) {
                $all_ok = false; break;
            }
        }
        if ($all_ok) {
            header("Location: payment.php?price=".urlencode($total)
                  ."&full_name=".urlencode($full_names[0])
                  ."&phone_number=".urlencode($phones[0]));
            exit();
        }
    } else {
        $error = "Booking error: ".mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Book Flight — <?= $flight_number ?></title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
<link rel="stylesheet" href="plane-cursor.css">
<link rel="stylesheet" href="a.css">
</head>
<body>

<!-- NAV -->
<nav>
  <div class="nav-logo">✈ Udaan Air</div>
  <a href="search.php" class="nav-back">← Back to Search</a>
</nav>

<div class="wrap">

  <?php if ($error): ?>
    <div class="error-box">⚠️ <?= $error ?></div>
  <?php endif; ?>

  <!-- FLIGHT BANNER -->
  <div class="flight-banner">
    <div>
      <div class="fb-airline"><?= $flight ?></div>
      <div class="fb-num"><?= $flight_number ?></div>
    </div>
    <div class="fb-route">
      <div class="fb-city">
        <div class="fb-city-name"><?= $source ?></div>
        <div class="fb-city-time"><?= $departure_time ?></div>
      </div>
      <div class="fb-mid">
        <div class="fb-line"></div>
        <div class="fb-lbl">Direct</div>
      </div>
      <div class="fb-city">
        <div class="fb-city-name"><?= $destination ?></div>
        <div class="fb-city-time"><?= $arrival_time ?></div>
      </div>
    </div>
    <div class="fb-price">
      ₹<?= number_format($base_price,0) ?>
      <small>base / seat</small>
    </div>
  </div>

  <form method="POST" id="bookForm">
    <!-- Hidden flight fields -->
    <input type="hidden" name="flight_number" value="<?= $flight_number ?>">
    <input type="hidden" name="from"           value="<?= $source ?>">
    <input type="hidden" name="to"             value="<?= $destination ?>">
    <input type="hidden" name="date"           value="<?= date('Y-m-d',strtotime($departure_time)) ?>">
    <input type="hidden" name="time"           value="<?= date('H:i',strtotime($departure_time)) ?>">
    <input type="hidden" name="airline"        value="<?= $flight ?>">
    <input type="hidden" name="seats"          id="seats_hidden">
    <input type="hidden" name="total_price"    id="total_hidden">

    <!-- ══ STEP 1 — PASSENGER DETAILS ══ -->
    <div class="card">
      <div class="card-title"><span>👤</span> Passenger Details</div>

      <div id="paxFields">
        <div class="pax-card">
          <h4>Passenger 1</h4>
          <div class="field">
            <label>Full Name *</label>
            <input type="text" name="full_name[]" placeholder="Enter full name" required>
          </div>
          <div class="grid2">
            <div class="field">
              <label>Phone *</label>
              <input type="tel" name="phone_number[]" placeholder="10-digit" pattern="[0-9]{10}" maxlength="10" minlength="10" oninput="this.value=this.value.replace(/[^0-9]/g,'')" title="Enter exactly 10 digit phone number" required>
            </div>
            <div class="field">
              <label>Email *</label>
              <input type="email" name="email[]" placeholder="you@email.com" required>
            </div>
          </div>
        </div>
      </div>
      <button type="button" class="add-pax-btn" onclick="addPax()">+ Add Passenger</button>
    </div>

    <!-- ══ STEP 2 — TRIP INFO ══ -->
    <div class="card">
      <div class="card-title"><span>🧳</span> Trip Information</div>

      <div class="grid3">
        <div class="field">
          <label>Adults</label>
          <input type="number" name="adult" id="adultIn" min="1" value="1" required onchange="updateCount()">
        </div>
        <div class="field">
          <label>Children (2-11)</label>
          <input type="number" name="chil" id="chilIn" min="0" value="0">
        </div>
        <div class="field">
          <label>Infant (&lt;2 yrs)</label>
          <input type="number" name="infant" min="0" value="0">
        </div>
      </div>

      <div class="field">
        <label>Fare Type</label>
        <div class="fare-row">
          <label class="fare-opt">
            <input type="radio" name="fare_type" value="one_way" checked onchange="toggleReturn(false)"> One Way
          </label>
          <label class="fare-opt">
            <input type="radio" name="fare_type" value="round_trip" onchange="toggleReturn(true)"> Round Trip
          </label>
        </div>
      </div>

      <div id="returnFields" style="display:none;">
        <div class="grid2">
          <div class="field">
            <label>Return Date</label>
            <input type="date" name="rdate" min="<?= date('Y-m-d') ?>">
          </div>
          <div class="field">
            <label>Return Time</label>
            <input type="time" name="rtime">
          </div>
        </div>
      </div>

      <div class="field">
        <label>Any Special Request</label>
        <input type="text" name="anymes" placeholder="Wheelchair, dietary needs, etc.">
      </div>
    </div>

    <!-- ══ STEP 3 — CLASS & SEATS ══ -->
    <div class="card">
      <div class="card-title"><span>💺</span> Choose Class & Seats</div>

      <div class="grid2">
        <div class="field">
          <label>Travel Class</label>
          <select name="preseat" id="classSelect" onchange="updatePrice()" required>
            <option value="">-- Select Class --</option>
            <option value="Economy Class">Economy Class  (₹<?= number_format($base_price,0) ?>/seat)</option>
            <option value="Business Class">Business Class (₹<?= number_format($base_price*2,0) ?>/seat)</option>
            <option value="First Class">First Class    (₹<?= number_format($base_price*3,0) ?>/seat)</option>
          </select>
        </div>
        <div class="field">
          <label>Number of Seats</label>
          <input type="number" id="seatCount" min="1" max="9" value="1" placeholder="How many seats?" onchange="updatePrice()">
        </div>
      </div>

      <!-- Price Box -->
      <div class="price-box" id="priceBox">
        <div class="pb-row">
          <div>
            <div class="pb-label" id="pbLabel">Economy Class × 1 seat</div>
            <div class="pb-break" id="pbBreak"></div>
          </div>
          <div class="pb-total" id="pbTotal">₹0</div>
        </div>
      </div>

      <!-- Seat Selection -->
      <div class="seat-area" id="seatArea">
        <label>Selected Seats</label>
        <div class="selected-seats-row" id="seatsRow">
          <span style="font-size:13px;color:var(--subtle);">No seats selected yet</span>
        </div>
        <button type="button" class="open-map-btn" onclick="openMap()">
          🛩 Select Seats on Plane Map
        </button>
      </div>
    </div>

    <!-- BUTTONS -->
    <div class="btn-row">
      <a href="search.php" class="btn-back">← Back</a>
      <button type="reset" class="btn-reset">↺ Reset</button>
      <button type="submit" class="btn-submit" onclick="return validate()">✅ Confirm & Proceed to Payment →</button>
    </div>
  </form>
</div>

<!-- ══ SEAT MAP POPUP ══ -->
<div id="overlay">
  <div id="popup">
    <div class="pop-head">
      <h3 id="popTitle">Select Seats</h3>
      <button class="pop-close" onclick="closeMap()">✕</button>
    </div>

    <div class="legend">
      <div class="leg-item"><span class="leg-dot" id="legAvail"></span> Available</div>
      <div class="leg-item"><span class="leg-dot" style="background:#16a34a;"></span> Selected</div>
      <div class="leg-item"><span class="leg-dot" style="background:#d1d5db;"></span> Already Booked</div>
    </div>

    <div class="count-info" id="countInfo"></div>

    <div class="plane-body">
      <div class="plane-nose"><div class="plane-nose-shape">✈ FRONT</div></div>
      <div class="seat-grid" id="seatGrid"></div>
      <div class="plane-tail"><div class="plane-tail-shape">REAR</div></div>
    </div>

    <div class="sel-info" id="selInfo">No seats selected</div>
    <button class="confirm-seat-btn" onclick="confirmSeats()">✅ Confirm Selected Seats</button>
  </div>
</div>

<script>
var BASE  = <?= $base_price ?>;
var BOOKED_SEATS = <?= json_encode(array_values(array_unique($booked_seats_arr))) ?>;
var MULT  = {'Economy Class':1,'Business Class':2,'First Class':3};
var COLOR = {'Economy Class':'#3b82f6','Business Class':'#f59e0b','First Class':'#8b5cf6'};
var selectedSeats = [];
var maxSeats = 1;

/* ── Passenger add ── */
var paxCount = 1;
function addPax(){
  paxCount++;
  var c = document.getElementById('paxFields');
  var d = document.createElement('div');
  d.className = 'pax-card';

  var h = document.createElement('h4');
  h.innerText = 'Passenger ' + paxCount;

  var nf = document.createElement('div'); nf.className = 'field';
  nf.innerHTML = '<label>Full Name *</label><input type="text" name="full_name[]" placeholder="Enter full name" required>';

  var pi = document.createElement('input');
  pi.type='tel'; pi.name='phone_number[]'; pi.placeholder='10-digit';
  pi.maxLength=10; pi.minLength=10; pi.pattern='[0-9]{10}'; pi.required=true;
  pi.addEventListener('input',function(){ this.value=this.value.replace(/[^0-9]/g,''); });
  var pf = document.createElement('div'); pf.className='field';
  pf.innerHTML='<label>Phone *</label>'; pf.appendChild(pi);

  var ei = document.createElement('input');
  ei.type='email'; ei.name='email[]'; ei.placeholder='you@email.com'; ei.required=true;
  var ef = document.createElement('div'); ef.className='field';
  ef.innerHTML='<label>Email *</label>'; ef.appendChild(ei);

  var g = document.createElement('div'); g.className='grid2';
  g.appendChild(pf); g.appendChild(ef);

  d.appendChild(h); d.appendChild(nf); d.appendChild(g);
  c.appendChild(d);
}

/* ── Fare toggle ── */
function toggleReturn(show){
  document.getElementById('returnFields').style.display = show ? 'block' : 'none';
}

/* ── Sync seat count with adult count ── */
function updateCount(){
  var a = parseInt(document.getElementById('adultIn').value)||1;
  document.getElementById('seatCount').value = a;
  updatePrice();
}

/* ── Price calculation ── */
function updatePrice(){
  var cls   = document.getElementById('classSelect').value;
  var cnt   = parseInt(document.getElementById('seatCount').value)||1;

  if(!cls){ document.getElementById('priceBox').style.display='none'; return; }

  document.getElementById('seatArea').style.display = 'block';

  var mult  = MULT[cls]||1;
  var price = BASE * mult;
  var total = price * cnt;

  document.getElementById('priceBox').style.display  = 'block';
  document.getElementById('seatArea').style.display  = 'block';
  document.getElementById('pbLabel').innerText = cls + ' × ' + cnt + (cnt>1?' seats':' seat');
  document.getElementById('pbBreak').innerText = '₹'+price.toLocaleString('en-IN')+' per seat';
  document.getElementById('pbTotal').innerText = '₹'+total.toLocaleString('en-IN');
  document.getElementById('total_hidden').value = total;

  // legend color
  document.getElementById('legAvail').style.background = COLOR[cls]||'#3b82f6';
  document.getElementById('popTitle').innerText = cls+' — Pick '+cnt+' seat'+(cnt>1?'s':'');
  document.getElementById('countInfo').innerText = 'Please select exactly '+cnt+' seat'+(cnt>1?'s':'')+' for '+cls;
}

function updateSeatsRow(){
  var row = document.getElementById('seatsRow');
  if(selectedSeats.length===0){
    row.innerHTML = '<span style="font-size:13px;color:var(--subtle);">No seats selected yet</span>';
  } else {
    row.innerHTML = selectedSeats.map(function(s){ return '<span class="seat-tag">'+s+'</span>'; }).join('');
  }
}

/* ── Open / close popup ── */
function openMap(){
  var cls = document.getElementById('classSelect').value;
  if(!cls){
    // auto-select economy if none chosen
    document.getElementById('classSelect').value = 'Economy Class';
    updatePrice();
    cls = 'Economy Class';
  }
  maxSeats = parseInt(document.getElementById('seatCount').value)||1;
  buildGrid(cls);
  document.getElementById('overlay').classList.add('open');
}
function closeMap(){ document.getElementById('overlay').classList.remove('open'); }
document.getElementById('overlay').addEventListener('click', function(e){ if(e.target===this) closeMap(); });

/* ── Build plane grid ── */
function buildGrid(cls){
  var grid = document.getElementById('seatGrid');
  grid.innerHTML = '';
  var cfg = {
    'First Class':   {rows:4,  cols:['A','B','C','D']},
    'Business Class':{rows:8,  cols:['A','B','C','D','E','F']},
    'Economy Class': {rows:20, cols:['A','B','C','D','E','F']}
  };
  var c    = cfg[cls];
  var col  = COLOR[cls]||'#3b82f6';
  var half = Math.floor(c.cols.length/2);

  // ── Header row (all via createElement to avoid innerHTML bug) ──
  var hrow = document.createElement('div');
  hrow.className = 'seat-row-wrap';
  var emptyNum = document.createElement('div');
  emptyNum.className = 'row-num';
  hrow.appendChild(emptyNum);
  c.cols.forEach(function(l,i){
    if(i===half){
      var ag = document.createElement('div');
      ag.className = 'aisle-gap';
      hrow.appendChild(ag);
    }
    var lbl = document.createElement('div');
    lbl.style.cssText = 'width:30px;text-align:center;font-size:10px;font-weight:700;color:var(--subtle);';
    lbl.textContent = l;
    hrow.appendChild(lbl);
  });
  grid.appendChild(hrow);

  for(var row=1;row<=c.rows;row++){
    if(cls==='Economy Class' && row===11){
      var wl = document.createElement('div');
      wl.className = 'wing-marker';
      wl.textContent = '— ✈ WING —';
      grid.appendChild(wl);
    }
    var rw = document.createElement('div');
    rw.className = 'seat-row-wrap';

    // Row number label
    var rn = document.createElement('div');
    rn.className = 'row-num';
    rn.textContent = row;
    rw.appendChild(rn);

    // ── FIX 1: use createElement for EVERY element (no innerHTML mix) ──
    c.cols.forEach(function(l,i){
      if(i===half){
        var ag2 = document.createElement('div');
        ag2.className = 'aisle-gap';
        rw.appendChild(ag2);
      }
      var sid    = row + l;
      var isSel  = selectedSeats.indexOf(sid) !== -1;
      // ── FIX 2: check already booked seats from server ──
      var isBooked = BOOKED_SEATS.indexOf(sid) !== -1;

      var btn = document.createElement('button');
      btn.type = 'button';
      btn.dataset.seat = sid;

      if(isBooked){
        btn.className = 'seat-btn booked';
        btn.style.background = '#d1d5db';  /* grey = unavailable */
        btn.title = 'Seat ' + sid + ' is already booked';
        btn.disabled = true;
      } else if(isSel){
        btn.className = 'seat-btn sel';
        btn.style.background = '#16a34a';
        btn.onclick = function(){ toggleSeat(this, col); };
      } else {
        btn.className = 'seat-btn';
        btn.style.background = col;
        btn.onclick = function(){ toggleSeat(this, col); };
      }
      rw.appendChild(btn);
    });
    grid.appendChild(rw);
  }
  refreshSelInfo();
}

function toggleSeat(btn, col){
  var sid = btn.dataset.seat;
  var idx = selectedSeats.indexOf(sid);
  if(idx!==-1){
    selectedSeats.splice(idx,1);
    btn.style.background=col;
    btn.classList.remove('sel');
  } else {
    if(selectedSeats.length>=maxSeats){ alert('You can only pick '+maxSeats+' seat'+(maxSeats>1?'s':'')+'. Deselect one first.'); return; }
    selectedSeats.push(sid);
    btn.style.background='#16a34a';
    btn.classList.add('sel');
  }
  refreshSelInfo();
}

function refreshSelInfo(){
  var info = document.getElementById('selInfo');
  info.innerText = selectedSeats.length===0
    ? 'No seats selected'
    : 'Selected ('+selectedSeats.length+'/'+maxSeats+'): '+selectedSeats.join(', ');
}

function confirmSeats(){
  if(selectedSeats.length!==maxSeats){
    alert('Please select exactly '+maxSeats+' seat'+(maxSeats>1?'s':'')+'. You have '+selectedSeats.length+' selected.');
    return;
  }
  document.getElementById('seats_hidden').value = selectedSeats.join(',');
  updateSeatsRow();
  closeMap();
}

/* ── Final validation ── */
function validate(){
  if(!document.getElementById('classSelect').value){ alert('Please select a travel class!'); return false; }
  if(!document.getElementById('seats_hidden').value){
    // auto-fill with seat count numbers if user skipped map
    var cls = document.getElementById('classSelect').value;
    var cnt = parseInt(document.getElementById('seatCount').value)||1;
    openMap();
    alert('Please select your seats from the plane map and click Confirm!');
    return false;
  }
  return true;
}
// Auto-show price and seat area on page load
window.addEventListener('DOMContentLoaded', function(){
  updatePrice();
});
</script>

<?php include 'footer.php'; ?>
</body>
</html>

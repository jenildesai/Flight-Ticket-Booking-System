<?php
session_start();

$conn = mysqli_connect("localhost", "root", "", "airline_reservation");

$success = ''; // To store specific success messages
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $from = $_POST['from'];
    $to = $_POST['to'];
    $ddate = $_POST['date'];
    $dtime = $_POST['time'];
    $pairline = $_POST['airline'];
    $pseat = $_POST['preseat'];
    $seat = $_POST['seat'];
    $adult = $_POST['adult'];
    $chil = $_POST['chil'];
    $infant = $_POST['infant'];
    $fare = $_POST['fare_type'];
    $rdate = $_POST['rdate'];
    $rtime = $_POST['rtime'];
    $antmes = $_POST['anymes'];
    $fname = $_POST['fname'];
    $pnumber = $_POST['pnumber'];
    $email = $_POST['email'];

    $sql = "
        INSERT INTO booking (
            from_location, to_location, departure_date, departure_time, preferred_airline, 
            preferred_seating, seat, adult, children, infant, 
            fare_type, return_date, return_time, any_message, 
            full_name, phone_number, email
        ) VALUES (
            '$from', '$to', '$ddate', '$dtime', '$pairline', 
            '$pseat', '$seat', '$adult', '$chil', '$infant', 
            '$fare', '$rdate', '$rtime', '$antmes', 
            '$fname', '$pnumber', '$email'
        )
    ";

    if (mysqli_query($conn, $sql)) {
        header("Location: payment.php");
        exit();
    } else {
        $error = "Error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Airline Booking Form</title>
    <link rel="stylesheet" href="a.css">
    <style>
        /* General Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background-color: #f4f4f9;
            color: #333;
            line-height: 1.6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px; /* Add padding to ensure content doesn't stick to edges */
        }

        .container {
            width: 100%;
            max-width: 800px; /* Adjust max-width for larger screens */
            margin: auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        h1 {
            text-align: center;
            margin-bottom: 20px;
            color: #2c3e50;
        }

        .form-section {
            margin-bottom: 20px;
        }

        h3 {
            margin-bottom: 10px;
            color: #34495e;
        }

        .input-group {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 15px;
        }

        .input-group input,
        .input-group select {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .input-group input:focus,
        .input-group select:focus {
            border-color: #2980b9;
            outline: none;
        }

        .input-group span {
            font-weight: bold;
            color: #2980b9;
        }

        .button-group {
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }

        .button-group button,
        .button-group a {
            flex: 1;
            padding: 10px;
            text-align: center;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s ease;
        }

        .button-group button[type="submit"] {
            background: #2980b9;
            color: #fff;
        }

        .button-group button[type="reset"] {
            background: #e74c3c;
            color: #fff;
        }

        .button-group a {
            background: #3498db;
            color: #fff;
            text-decoration: none;
            display: block;
            padding: 10px;
            border-radius: 4px;
        }

        .button-group button:hover,
        .button-group a:hover {
            opacity: 0.9;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .button-group {
                flex-direction: column;
            }

            .button-group button,
            .button-group a {
                flex: unset;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <form class="form-group" method="POST">
            <h1 class="text-center">Airline Booking Form</h1>

            <div class="form-section">
                <h3>Booking Details</h3>

                <div class="input-group">
                    <input type="text" name="from" value="<?php echo htmlspecialchars($_GET['source'] ?? ''); ?>" readonly>
                    <input type="text" name="to" value="<?php echo htmlspecialchars($_GET['destination'] ?? ''); ?>" readonly>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($_GET['date'] ?? ''); ?>" readonly>
                    <input type="time" name="time" value="<?php echo htmlspecialchars($_GET['departure_time'] ?? ''); ?>" readonly>
                    <input type="text" name="airline" value="<?php echo htmlspecialchars($_GET['flight'] ?? ''); ?>" readonly>
                </div>

                <div class="input-group">
                    <select name="preseat">
                        <option value="">Preferred Seating</option>
                        <option value="Economy Class">Economy Class</option>
                        <option value="Business Class">Business Class</option>
                        <option value="First Class">First Class</option>
                    </select>

                    <select name="seat">
                        <option value="">Seat</option>
                        <option value="Window Seat">Window Seat</option>
                        <option value="Middle Seat">Middle Seat</option>
                        <option value="Aisle Seat">Aisle Seat</option>
                    </select>
                </div>

                <div class="input-group">
                    <input type="number" name="adult" placeholder="Adult">
                    <input type="number" name="chil" placeholder="Children (2-11 years)">
                    <input type="number" name="infant" placeholder="Infant (under 2 years)">
                </div>

                <div class="input-group">
                    <span>Select Your Fare</span>
                    <input type="radio" name="fare_type" value="one_way" id="one-way">
                    <label for="one-way">One Way</label>
                    <input type="radio" name="fare_type" value="round_trip" id="round-trip">
                    <label for="round-trip">Round Trip</label>
                </div>

                <div class="input-group">
                    <input type="text" name="rdate" placeholder="Return Date">
                    <input type="text" name="rtime" placeholder="Return Time">
                    <input type="text" name="anymes" placeholder="Any Message">
                </div>
            </div>

            <div class="form-section">
                <h3>Personal Details</h3>

                <div class="input-group">
                    <input type="text" name="fname" placeholder="Full Name*">
                    <input type="number" name="pnumber" placeholder="Phone Number*">
                    <input type="email" name="email" placeholder="Email*">
                </div>
            </div>

            <div class="button-group">
                <button type="submit">Book</button>
                <button type="reset">Clear Form</button>
                <a href="search.php">Back</a>
            </div>
        </form>
    </div>
</body>
</html>
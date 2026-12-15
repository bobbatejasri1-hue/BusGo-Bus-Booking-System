<?php
session_start();
header("Cache-Control: no-store, private");
require_once "config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function stopBooking($message) {
    echo "<h2>" . e($message) . "</h2>";
    echo '<a href="index.php">Return to Home</a>';
    exit();
}

// Display successful booking
if (isset($_GET['booking_id'])) {

    $booking_id = filter_input(
        INPUT_GET, 'booking_id', FILTER_VALIDATE_INT
    );

    $user_id = (int)$_SESSION['user_id'];

    $stmt = $conn->prepare(
        "SELECT * FROM bookings
         WHERE booking_id = ? AND user_id = ?"
    );

    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();

    $booking = $stmt->get_result()->fetch_assoc();

    if (!$booking) {
        stopBooking("Booking not found.");
    }
}

else {

    $token = $_POST['csrf_token'] ?? '';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
        !is_string($token) ||
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        stopBooking("Invalid booking request.");
    }

    $schedule_id = filter_input(
        INPUT_POST, 'schedule_id', FILTER_VALIDATE_INT
    );

    $raw = $_POST['selected_seats'] ?? '';

    $seats = is_string($raw)
        ? json_decode($raw, true) : null;

    if (!$schedule_id || $schedule_id < 1 ||
        !is_array($seats) || !array_is_list($seats) ||
        count($seats) < 1 || count($seats) > 32) {

        stopBooking("Invalid seat selection.");
    }

    foreach ($seats as $seat) {
        if (!is_string($seat) ||
            !preg_match('/^S[0-9]{2}$/', $seat)) {

            stopBooking("Invalid seat number.");
        }
    }

    if (count(array_unique($seats)) !== count($seats)) {
        stopBooking("Duplicate seats selected.");
    }

    $confirm = isset($_POST['confirm_booking']);

    if ($confirm) {
        $conn->begin_transaction();
    }

    try {

        $sql = "SELECT s.*, b.bus_name
                FROM schedules s
                JOIN buses b ON s.bus_id = b.bus_id
                WHERE s.schedule_id = ?
                AND s.departure_time > NOW()";

        if ($confirm) {
            $sql .= " FOR UPDATE";
        }

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $schedule_id);
        $stmt->execute();

        $bus = $stmt->get_result()->fetch_assoc();

        if (!$bus) {
            throw new RuntimeException(
                "Bus schedule not available."
            );
        }

        // Verify seat availability
        $stmt = $conn->prepare(
            "SELECT st.seat_number FROM seats st
             WHERE st.schedule_id = ?
             AND NOT EXISTS (
                 SELECT 1 FROM passengers p
                 WHERE p.schedule_id = st.schedule_id
                 AND p.seat_number = st.seat_number
             )"
        );

        $stmt->bind_param("i", $schedule_id);
        $stmt->execute();

        $available = array_column(
            $stmt->get_result()->fetch_all(MYSQLI_ASSOC),
            'seat_number'
        );

        foreach ($seats as $seat) {
            if (!in_array($seat, $available, true)) {
                throw new RuntimeException(
                    "A selected seat is unavailable.
                     Please select your seats again."
                );
            }
        }

        // Calculate fare using database price
        $total = round(count($seats) * (float)$bus['fare'], 2);

        if ($confirm) {

            $passengers = $_POST['passengers'] ?? [];

            if (!is_array($passengers) ||
                count($passengers) !== count($seats)) {

                throw new RuntimeException(
                    "Enter all passenger details."
                );
            }

            $validated = [];

            foreach ($seats as $i => $seat) {

                $p = $passengers[$i] ?? [];

                if (!is_array($p)) {
                    throw new RuntimeException(
                        "Invalid passenger details."
                    );
                }

                $name = is_string($p['name'] ?? null)
                    ? trim($p['name']) : '';

                $age = filter_var(
                    $p['age'] ?? null, FILTER_VALIDATE_INT
                );

                $gender = $p['gender'] ?? '';
                $phone = $p['phone'] ?? '';
                $email = $p['email'] ?? '';

                if ($name === '' || mb_strlen($name) > 100 ||
                    $age === false || $age < 1 || $age > 120 ||
                    !in_array($gender,
                        ['Male', 'Female', 'Other'], true) ||
                    !is_string($phone) ||
                    !preg_match('/^[0-9]{10}$/', $phone) ||
                    !is_string($email) ||
                    strlen($email) > 100 ||
                    !filter_var($email, FILTER_VALIDATE_EMAIL)) {

                    throw new RuntimeException(
                        "Please enter valid passenger details."
                    );
                }

                $validated[] = [
                    $name, $age, $gender,
                    $phone, $email, $seat
                ];
            }

            $user_id = (int)$_SESSION['user_id'];

            $pnr = "BG" . strtoupper(
                bin2hex(random_bytes(8))
            );

            // Insert booking
            $stmt = $conn->prepare(
                "INSERT INTO bookings
                (user_id, schedule_id, pnr_number, total_amount)
                VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "iisd",
                $user_id,
                $schedule_id,
                $pnr,
                $total
            );

            $stmt->execute();

            $booking_id = $conn->insert_id;

            // Insert passenger details
            $stmt = $conn->prepare(
                "INSERT INTO passengers
                (booking_id, schedule_id, passenger_name,
                 age, gender, phone, email, seat_number)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            foreach ($validated as $p) {

                [$name, $age, $gender,
                 $phone, $email, $seat] = $p;

                $stmt->bind_param(
                    "iisissss",
                    $booking_id,
                    $schedule_id,
                    $name,
                    $age,
                    $gender,
                    $phone,
                    $email,
                    $seat
                );

                $stmt->execute();
            }

            $conn->commit();

            header(
                "Location: passenger_details.php?booking_id="
                . $booking_id
            );

            exit();
        }

    } catch (mysqli_sql_exception $ex) {

        if ($confirm) {
            $conn->rollback();
        }

        if ($ex->getCode() === 1062) {
            stopBooking(
                "Booking conflict. Please select seats again."
            );
        }

        stopBooking("Booking could not be completed.");

    } catch (RuntimeException $ex) {

        if ($confirm) {
            $conn->rollback();
        }

        stopBooking($ex->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Passenger Details - BusGo</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f7fb;
    color: #10243e;
}

nav {
    background: #10243e;
    color: white;
    padding: 22px 7%;
    font-size: 26px;
    font-weight: bold;
}

nav a {
    float: right;
    color: white;
    font-size: 16px;
    text-decoration: none;
}

.container {
    max-width: 800px;
    margin: 30px auto;
    padding: 20px;
}

.card {
    background: white;
    border-radius: 14px;
    padding: 25px;
    margin-bottom: 20px;
    box-shadow: 0 4px 15px #00000008;
}

label {
    display: block;
    margin-top: 15px;
    font-weight: bold;
}

input, select {
    width: 100%;
    padding: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    margin-top: 8px;
    font-size: 15px;
}

button, .btn {
    display: block;
    width: 100%;
    padding: 15px;
    border: none;
    border-radius: 8px;
    background: #2563eb;
    color: white;
    font-size: 16px;
    text-align: center;
    text-decoration: none;
    font-weight: bold;
    cursor: pointer;
}

.price {
    color: #2563eb;
    font-size: 30px;
    font-weight: bold;
}

.success {
    color: #15803d;
    text-align: center;
}

.demo-notice {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 12px;
    padding: 18px 22px;
    margin-bottom: 20px;
    line-height: 1.6;
    color: #10243e;
}

.demo-notice strong {
    display: block;
    margin-bottom: 6px;
}

</style>

</head>
<body>

<nav>
    🚌 BusGo
    <a href="index.php">Home</a>
</nav>

<div class="container">

    <aside class="demo-notice" aria-label="Educational demonstration notice">
        <strong>Academic Project - Educational Demo Only</strong>
        BusGo is a student project, not a real bus booking service.
        All bookings, fares and tickets are simulated. No real payments
        or travel reservations are processed. Use fictional passenger
        details only. Do not enter real names, phone numbers or email addresses.
        Demo details are stored in the application's database.
    </aside>

<?php if (isset($booking)): ?>

    <div class="card">

        <h1 class="success">
            ✓ Booking Successful!
        </h1>

        <p>Your simulated bus booking has been completed. This ticket is not valid for travel.</p>

        <h3>
            Booking ID: <?= (int)$booking['booking_id'] ?>
        </h3>

        <h3>
            PNR: <?= e($booking['pnr_number']) ?>
        </h3>

        <p>Total Fare:</p>

        <p class="price">
            ₹<?= number_format($booking['total_amount'], 2) ?>
        </p>

        <p>Demo booking — no online payment collected.</p>

<a class="btn"
   href="generate_ticket.php?booking_id=<?= (int)$booking['booking_id'] ?>&amp;view=1"
   target="_blank"
   rel="noopener"
   style="background:#10243e; margin-bottom:12px;">

    View Ticket

</a>

<a class="btn"
   href="generate_ticket.php?booking_id=<?= (int)$booking['booking_id'] ?>"
   style="background:#15803d; margin-bottom:12px;">

    Download PDF Ticket

</a>


        <a class="btn" href="index.php">
            Back to Home
        </a>

    </div>

<?php else: ?>

    <div class="card">

        <h2><?= e($bus['bus_name']) ?></h2>

        <p>
            <?= e($bus['source']) ?> →
            <?= e($bus['destination']) ?>
        </p>

        <p>
            Selected Seats:
            <?= e(implode(', ', $seats)) ?>
        </p>

        <p class="price">
            ₹<?= number_format($total, 2) ?>
        </p>

    </div>

    <form method="POST">

        <input type="hidden" name="schedule_id"
               value="<?= (int)$schedule_id ?>">

        <input type="hidden" name="csrf_token"
               value="<?= e($_SESSION['csrf_token']) ?>">

        <input type="hidden" name="selected_seats"
               value="<?= e(json_encode($seats)) ?>">

        <?php foreach ($seats as $i => $seat): ?>

        <div class="card">

            <h2>
                Passenger <?= $i + 1 ?> -
                Seat <?= e($seat) ?>
            </h2>

            <label>Full Name (Demo)</label>
            <input type="text"
                   name="passengers[<?= $i ?>][name]"
                   placeholder="Example: Demo Passenger"
                   maxlength="100" required>

            <label>Age (Demo)</label>
            <input type="number"
                   name="passengers[<?= $i ?>][age]"
                   min="1" max="120" required>

            <label>Gender (Demo)</label>
            <select name="passengers[<?= $i ?>][gender]"
                    required>

                <option value="">Select Gender</option>
                <option>Male</option>
                <option>Female</option>
                <option>Other</option>

            </select>

            <label>Mobile Number (Demo)</label>
            <input type="tel"
                   name="passengers[<?= $i ?>][phone]"
                   placeholder="0000000000"
                   pattern="[0-9]{10}"
                   maxlength="10" required>

            <label>Email Address (Demo)</label>
            <input type="email"
                   name="passengers[<?= $i ?>][email]"
                   placeholder="passenger@example.com"
                   maxlength="100" required>

        </div>

        <?php endforeach; ?>

        <div class="card">

            <h2>Total Booking Amount</h2>

            <p class="price">
                ₹<?= number_format($total, 2) ?>
            </p>

            <button type="submit"
                    name="confirm_booking" value="1">

                Confirm Demo Booking

            </button>

        </div>

    </form>

<?php endif; ?>

</div>

</body>
</html>

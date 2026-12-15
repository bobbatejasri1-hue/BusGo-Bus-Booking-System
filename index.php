<?php
session_start();
require_once "config/db.php";

$cityResult = $conn->query(
    "SELECT source AS city FROM schedules
     UNION
     SELECT destination AS city FROM schedules
     ORDER BY city"
);

$cities = array_column(
    $cityResult->fetch_all(MYSQLI_ASSOC),
    'city'
);


date_default_timezone_set("Asia/Kolkata");

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$source = $_GET['source'] ?? '';
$destination = $_GET['destination'] ?? '';
$date = $_GET['date'] ?? date('Y-m-d', strtotime('+1 day'));

$buses = [];
$error = '';
$searched = isset($_GET['search']);

if ($searched) {
    if ($source === $destination || !$source || !$destination) {
        $error = "Please select different source and destination cities.";
    } elseif (!is_string($date) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ||
        $date < date('Y-m-d')) {
        $error = "Please select a valid travel date.";
    } else {
        $sql = "SELECT s.*, b.bus_name, b.bus_type,
                (SELECT COUNT(*) FROM seats st
                 WHERE st.schedule_id = s.schedule_id
                 AND NOT EXISTS (
                    SELECT 1 FROM passengers p
                    WHERE p.schedule_id = st.schedule_id
                    AND p.seat_number = st.seat_number
                 )) AS available_seats
                FROM schedules s
                JOIN buses b ON s.bus_id = b.bus_id
                WHERE s.source = ?
                AND s.destination = ?
                AND DATE(s.departure_time) = ?
                AND s.departure_time > NOW()
                ORDER BY s.departure_time";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $source, $destination, $date);
        $stmt->execute();

        $buses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>BusGo - Academic Bus Booking Demo</title>
<meta name="description" content="BusGo is an academic bus booking simulation. No real travel reservations or payments.">

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f7fb;
    color: #18243c;
}

nav {
    background: #10243e;
    color: white;
    padding: 22px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    font-size: 28px;
    font-weight: bold;
}

nav a {
    color: white;
    text-decoration: none;
    margin-left: 22px;
}

.hero {
    background: linear-gradient(135deg, #10243e, #2563eb);
    color: white;
    text-align: center;
    padding: 75px 20px 100px;
}

.hero h1 {
    font-size: clamp(32px, 5vw, 48px);
    margin-bottom: 18px;
}

.hero p {
    font-size: 18px;
    color: #dbeafe;
}

.demo-notice {
    max-width: 760px;
    margin: 22px auto 0;
    padding: 14px 18px;
    border: 1px solid #bfdbfe;
    border-radius: 10px;
    background: #eff6ff;
    color: #10243e;
    line-height: 1.6;
    font-size: 15px;
}

.demo-notice strong {
    display: block;
    margin-bottom: 4px;
}

.search-box {
    max-width: 1100px;
    margin: -45px auto 35px;
    background: white;
    padding: 28px;
    border-radius: 16px;
    box-shadow: 0 10px 30px #00000015;
    position: relative;
}

form {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    align-items: end;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 10px;
}

select, input, button {
    width: 100%;
    padding: 14px;
    border-radius: 8px;
    font-size: 15px;
}

select, input {
    border: 1px solid #cbd5e1;
    background: white;
}

button {
    background: #2563eb;
    color: white;
    border: none;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #1d4ed8;
}

.container {
    max-width: 1100px;
    margin: 35px auto;
    padding: 15px;
}

.container h2 {
    margin-bottom: 22px;
}

.bus-card {
    background: white;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 15px;
    display: grid;
    grid-template-columns: 1.5fr 1fr 1fr 1fr;
    gap: 20px;
    align-items: center;
    box-shadow: 0 3px 15px #00000008;
}

.bus-card p {
    margin-top: 8px;
    color: #64748b;
}

.price {
    font-size: 25px;
    font-weight: bold;
    color: #2563eb;
}

.available {
    color: #15803d;
    font-weight: bold;
}

.message {
    background: white;
    padding: 25px;
    border-radius: 10px;
}

.error {
    color: #b91c1c;
}

.features {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.feature {
    background: white;
    padding: 30px;
    border-radius: 12px;
    text-align: center;
    box-shadow: 0 3px 15px #00000008;
}

.feature span {
    font-size: 35px;
}

.feature h3 {
    margin: 15px 0;
}

.feature p {
    color: #64748b;
    line-height: 1.6;
}

footer {
    background: #10243e;
    color: white;
    text-align: center;
    padding: 25px;
    margin-top: 50px;
}

@media (max-width: 768px) {
    form, .features, .bus-card {
        grid-template-columns: 1fr;
    }

    .search-box {
        margin-left: 15px;
        margin-right: 15px;
    }
}
</style>
</head>

<body>


<nav>
    <div class="logo">🚌 BusGo</div>

    <div style="display:flex; align-items:center;
                flex-wrap:wrap; gap:15px;">

        <a href="index.php">Home</a>
        <a href="#search">Search Buses</a>
        <a href="#about">About</a>

        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="booking_history.php">My Bookings</a>

            <span style="color:#93c5fd; font-weight:bold;">
                Welcome, <?= e($_SESSION['user_name']) ?>
            </span>

            <form action="logout.php" method="POST"
                  style="display:inline; margin:0;">

                <input type="hidden" name="csrf_token"
                       value="<?= e($_SESSION['csrf_token']) ?>">

                <button type="submit"
                        style="background:#dc2626;
                               padding:10px 20px;">
                    Logout
                </button>

            </form>

        <?php else: ?>

            <a href="login.php">Login</a>

            <a href="register.php"
               style="background:#2563eb;
                      padding:10px 20px;
                      border-radius:8px;">
                Register
            </a>

        <?php endif; ?>

    </div>
</nav>


<section class="hero">
    <h1>Your Journey Starts Here</h1>
    <p>Explore bus routes, select seats and try a simulated booking.</p>
    <div class="demo-notice" role="note">
        <strong>Academic Project - Educational Demo Only</strong>
        BusGo is a student project, not a real bus booking service.
        All routes, fares and tickets are for demonstration only.
        No real payments or travel reservations are processed.
        Please use fictional passenger details and a unique demo password.
    </div>
</section>

<div class="search-box" id="search">

    <form method="GET" action="index.php">

        <div>
            <label>From</label>
            <select name="source" required>
                <option value="">Select Source</option>

                <?php foreach ($cities as $city): ?>
                    <option value="<?= e($city) ?>"
                        <?= $source === $city ? 'selected' : '' ?>>
                        <?= e($city) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div>
            <label>To</label>
            <select name="destination" required>
                <option value="">Select Destination</option>

                <?php foreach ($cities as $city): ?>
                    <option value="<?= e($city) ?>"
                        <?= $destination === $city ? 'selected' : '' ?>>
                        <?= e($city) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div>
            <label>Journey Date</label>
            <input type="date" name="date"
                   min="<?= date('Y-m-d') ?>"
                   value="<?= e($date) ?>" required>
        </div>

        <button type="submit" name="search" value="1">
            Search Buses
        </button>

    </form>
</div>

<?php if ($searched): ?>

<section class="container">

    <h2>Available Buses</h2>

    <?php if ($error): ?>

        <div class="message error">
            <?= e($error) ?>
        </div>

    <?php elseif (empty($buses)): ?>

        <div class="message">
            No buses found for this route and date.
        </div>

    <?php else: ?>

        <?php foreach ($buses as $bus): ?>

        <div class="bus-card">

            <div>
                <h3><?= e($bus['bus_name']) ?></h3>
                <p><?= e($bus['bus_type']) ?></p>
            </div>

            <div>
                <strong><?= e($bus['source']) ?></strong>
                <p><?= date('d M Y, h:i A', strtotime($bus['departure_time'])) ?></p>
            </div>

            <div>
                <strong><?= e($bus['destination']) ?></strong>
                <p><?= date('d M Y, h:i A', strtotime($bus['arrival_time'])) ?></p>
            </div>

            <div>
                <div class="price">
                    ₹<?= number_format($bus['fare'], 2) ?>
                </div>

                
                
<p class="available">
    <?= (int)$bus['available_seats'] ?> seats available
</p>

<?php if ((int)$bus['available_seats'] > 0): ?>

    <a href="select_seats.php?schedule_id=<?= (int)$bus['schedule_id'] ?>"
       style="display:inline-block;
              background:#2563eb;
              color:white;
              padding:12px 20px;
              margin-top:15px;
              border-radius:8px;
              text-decoration:none;
              font-weight:bold;">

        Select Seats

    </a>

<?php else: ?>

    <p style="color:red;">Sold Out</p>

<?php endif; ?>

            </div>

        </div>

        <?php endforeach; ?>

    <?php endif; ?>

</section>

<?php endif; ?>

<section class="container" id="about">

    <h2 style="text-align:center;">Why Choose BusGo?</h2>
    <p style="text-align:center; margin:0 auto 22px; max-width:760px; line-height:1.6; color:#475569;">
        BusGo demonstrates a full-stack bus reservation workflow using PHP and MySQL,
        including sample schedules, seat availability and downloadable demo tickets.
        It is not affiliated with any real transport operator.
    </p>

    <div class="features">

        <div class="feature">
            <span>🔍</span>
            <h3>Easy Bus Search</h3>
            <p>Find available buses for your preferred route and date.</p>
        </div>

        <div class="feature">
            <span>💺</span>
            <h3>Seat Availability</h3>
            <p>Check available seats directly from our database.</p>
        </div>

        <div class="feature">
            <span>💰</span>
            <h3>Transparent Pricing</h3>
            <p>Compare ticket prices and choose your preferred bus.</p>
        </div>

    </div>

</section>

<footer>
    <p>&copy; <?= date('Y') ?> BusGo | Online Bus Booking System</p>
    <p style="margin-top:10px;">Academic Full Stack Project | Educational Demo Only</p>
    <p style="margin-top:8px;">No real payments or valid travel tickets.</p>
</footer>

</body>
</html>


<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

date_default_timezone_set("Asia/Kolkata");

function e($value) {
    return htmlspecialchars(
        (string)$value, ENT_QUOTES, 'UTF-8'
    );
}

$user_id = (int)$_SESSION['user_id'];

// Retrieve bookings belonging to the logged-in user
$stmt = $conn->prepare(
    "SELECT bk.*, s.source, s.destination,
            s.departure_time, s.arrival_time,
            b.bus_name, b.bus_type,

            (SELECT GROUP_CONCAT(
                p.seat_number
                ORDER BY p.seat_number
                SEPARATOR ', '
            )
            FROM passengers p
            WHERE p.booking_id = bk.booking_id
            ) AS booked_seats,

            CASE
                WHEN s.departure_time > NOW()
                    THEN 'Upcoming'
                WHEN s.arrival_time > NOW()
                    THEN 'In Progress'
                ELSE 'Past Journey'
            END AS journey_status

     FROM bookings bk
     JOIN schedules s
        ON bk.schedule_id = s.schedule_id
     JOIN buses b
        ON s.bus_id = b.bus_id

     WHERE bk.user_id = ?

     ORDER BY bk.booking_date DESC,
              bk.booking_id DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$bookings = $stmt->get_result()
                 ->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>My Bookings - BusGo</title>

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
    margin-left: 20px;
}

.container {
    max-width: 1000px;
    margin: 40px auto;
    padding: 20px;
}

.heading {
    margin-bottom: 30px;
}

.heading p {
    color: #64748b;
}

.booking-card {
    background: white;
    border-radius: 15px;
    padding: 28px;
    margin-bottom: 25px;
    box-shadow: 0 5px 20px #00000008;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 15px;
}

.status {
    background: #dcfce7;
    color: #166534;
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 14px;
    font-weight: bold;
}

.route {
    background: #f4f7fb;
    padding: 20px;
    border-radius: 10px;
    margin: 20px 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.route h3 {
    margin: 0 0 8px;
}

.route p {
    margin: 0;
    color: #64748b;
}

.details {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
    margin: 20px 0;
}

.details p {
    margin: 5px 0;
}

.price {
    font-size: 25px;
    font-weight: bold;
    color: #2563eb;
}

.buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 20px;
}

.btn {
    display: inline-block;
    padding: 12px 22px;
    background: #2563eb;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
    text-align: center;
}

.download {
    background: #15803d;
}

.view {
    background: #10243e;
}

.empty {
    background: white;
    text-align: center;
    border-radius: 15px;
    padding: 40px;
}

@media (max-width: 600px) {

    .details {
        grid-template-columns: 1fr;
    }

    .route {
        flex-direction: column;
        text-align: center;
    }

    .buttons .btn {
        width: 100%;
    }
}

</style>
</head>

<body>

<nav>

    <div class="logo">🚌 BusGo</div>

    <div>
        <a href="index.php">Home</a>
        <a href="booking_history.php">My Bookings</a>
    </div>

</nav>

<div class="container">

    <div class="heading">

        <h1>My Bookings</h1>

        <p>
            Welcome, <?= e($_SESSION['user_name']) ?>!
            View your bus booking history.
        </p>

        <strong>
            Total Bookings: <?= count($bookings) ?>
        </strong>

    </div>

    <?php if (empty($bookings)): ?>

        <div class="empty">

            <h2>No Bookings Found</h2>

            <p>You have not booked any buses yet.</p>

            <a href="index.php" class="btn">
                Search Buses
            </a>

        </div>

    <?php else: ?>

        <?php foreach ($bookings as $booking): ?>

        <div class="booking-card">

            <div class="card-header">

                <div>
                    <h2><?= e($booking['bus_name']) ?></h2>
                    <p><?= e($booking['bus_type']) ?></p>
                </div>

                <span class="status">
                    <?= e($booking['journey_status']) ?>
                </span>

            </div>

            <div class="route">

                <div>

                    <h3><?= e($booking['source']) ?></h3>

                    <p>
                        <?= date('h:i A',
                            strtotime($booking['departure_time'])) ?>
                    </p>

                </div>

                <div style="font-size:28px;">🚌 →</div>

                <div>

                    <h3><?= e($booking['destination']) ?></h3>

                    <p>
                        <?= date('h:i A',
                            strtotime($booking['arrival_time'])) ?>
                    </p>

                </div>

            </div>

            <div class="details">

                <div>
                    <strong>Booking ID</strong>
                    <p><?= (int)$booking['booking_id'] ?></p>
                </div>

                <div>
                    <strong>PNR Number</strong>
                    <p><?= e($booking['pnr_number']) ?></p>
                </div>

                <div>
                    <strong>Journey Date</strong>
                    <p>
                        <?= date('d-m-Y',
                            strtotime($booking['departure_time'])) ?>
                    </p>
                </div>

                <div>
                    <strong>Booked Seats</strong>
                    <p><?= e($booking['booked_seats']) ?></p>
                </div>

                <div>
                    <strong>Booking Date</strong>
                    <p>
                        <?= date('d-m-Y h:i A',
                            strtotime($booking['booking_date'])) ?>
                    </p>
                </div>

                <div>
                    <strong>Total Fare</strong>
                    <p class="price">
                        ₹<?= number_format(
                            $booking['total_amount'], 2
                        ) ?>
                    </p>
                </div>

            </div>

            <div class="buttons">

                <a class="btn view"
                   href="generate_ticket.php?booking_id=<?= (int)$booking['booking_id'] ?>&amp;view=1"
                   target="_blank"
                   rel="noopener">

                    View Ticket

                </a>

                <a class="btn download"
                   href="generate_ticket.php?booking_id=<?= (int)$booking['booking_id'] ?>">

                    Download PDF

                </a>

            </div>

        </div>

        <?php endforeach; ?>

    <?php endif; ?>

    <p>Academic demo bookings — no online payment collected.</p>

    <a href="index.php" class="btn">
        Back to Home
    </a>

</div>

</body>
</html>

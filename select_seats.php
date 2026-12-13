
<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$schedule_id = filter_input(
    INPUT_GET, 'schedule_id', FILTER_VALIDATE_INT
);

if (!$schedule_id || $schedule_id < 1) {
    exit("Invalid bus selection.");
}

$stmt = $conn->prepare(
    "SELECT s.*, b.bus_name, b.bus_type
     FROM schedules s
     JOIN buses b ON s.bus_id = b.bus_id
     WHERE s.schedule_id = ?
     AND s.departure_time > NOW()"
);

$stmt->bind_param("i", $schedule_id);
$stmt->execute();

$bus = $stmt->get_result()->fetch_assoc();

if (!$bus) {
    exit("Bus schedule not available.");
}

$stmt = $conn->prepare(
    "SELECT st.seat_number,
     CASE WHEN p.passenger_id IS NULL
     THEN 0 ELSE 1 END AS booked
     FROM seats st
     LEFT JOIN passengers p
     ON st.schedule_id = p.schedule_id
     AND st.seat_number = p.seat_number
     WHERE st.schedule_id = ?
     ORDER BY st.seat_number"
);

$stmt->bind_param("i", $schedule_id);
$stmt->execute();

$seats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Select Seats - BusGo</title>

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
    max-width: 950px;
    margin: 30px auto;
    padding: 20px;
}

.bus-info {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
}

.layout {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 30px;
}

.bus {
    background: white;
    padding: 25px;
    border: 2px solid #cbd5e1;
    border-radius: 30px;
}

.driver {
    text-align: right;
    padding-bottom: 20px;
    font-weight: bold;
}

.seats {
    display: grid;
    grid-template-columns: repeat(2, 55px)
                           25px repeat(2, 55px);
    gap: 12px;
}

.seat {
    width: 55px;
    height: 50px;
    border: 1px solid #16a34a;
    background: #dcfce7;
    border-radius: 8px;
    color: #166534;
    font-weight: bold;
    cursor: pointer;
}

.seat.selected {
    background: #2563eb;
    border-color: #2563eb;
    color: white;
}

.seat.booked {
    background: #fecaca;
    border-color: #dc2626;
    color: #991b1b;
    cursor: not-allowed;
}

.summary {
    background: white;
    padding: 25px;
    border-radius: 12px;
    width: 300px;
    max-width: 100%;
}

.legend {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.dot {
    display: inline-block;
    width: 15px;
    height: 15px;
    border-radius: 3px;
}

.price {
    color: #2563eb;
    font-size: 28px;
    font-weight: bold;
}

.clear {
    background: #10243e;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 12px;
    width: 100%;
    cursor: pointer;
}

@media (max-width: 400px) {
    .bus {
        padding: 15px;
    }

    .seats {
        grid-template-columns: repeat(2, 45px)
                               15px repeat(2, 45px);
        gap: 8px;
    }

    .seat {
        width: 45px;
    }
}
</style>
</head>

<body>

<nav>
    🚌 BusGo
    <a href="index.php">Home</a>
</nav>

<div class="container">

    <div class="bus-info">
        <h2><?= e($bus['bus_name']) ?></h2>

        <p><?= e($bus['bus_type']) ?></p>

        <p>
            <?= e($bus['source']) ?> →
            <?= e($bus['destination']) ?>
        </p>

        <p>
            Journey:
            <?= date('d-m-Y h:i A',
                strtotime($bus['departure_time'])) ?>
        </p>

        <strong>
            Fare per seat:
            ₹<?= number_format($bus['fare'], 2) ?>
        </strong>
    </div>

    <h2>Select Your Seats</h2>

    <div class="legend">
        <span>
            <i class="dot" style="background:#dcfce7"></i>
            Available
        </span>

        <span>
            <i class="dot" style="background:#2563eb"></i>
            Selected
        </span>

        <span>
            <i class="dot" style="background:#fecaca"></i>
            Booked
        </span>
    </div>

    <div class="layout">

        <div class="bus">

            <div class="driver">Driver ◉</div>

            <div class="seats">

                <?php foreach ($seats as $i => $seat): ?>

                    <?php if ($i % 4 === 2): ?>
                        <div></div>
                    <?php endif; ?>

                    <button type="button"
                        class="seat <?= $seat['booked']
                            ? 'booked' : '' ?>"

                        data-seat="<?= e($seat['seat_number']) ?>"

                        <?= $seat['booked'] ? 'disabled' : '' ?>>

                        <?= e($seat['seat_number']) ?>

                    </button>

                <?php endforeach; ?>

            </div>
        </div>

        <div class="summary">

            <h2>Booking Summary</h2>

            <hr>

            <p>Selected Seats:</p>

            <strong id="selectedSeats">None</strong>

            <p>
                Number of Seats:
                <strong id="seatCount">0</strong>
            </p>

            <hr>

            <p>Total Fare:</p>

            <p class="price" id="totalFare">₹0.00</p>

            <button type="button" class="clear"
                    onclick="clearSelection()">
                Clear Selection
            </button>

<form action="passenger_details.php" method="POST"
      onsubmit="return continueBooking()">

    <input type="hidden" name="schedule_id"
           value="<?= (int)$schedule_id ?>">

    <input type="hidden" name="csrf_token"
           value="<?= e($_SESSION['csrf_token']) ?>">

    <input type="hidden" name="selected_seats"
           id="selectedSeatsInput">

    <button type="submit"
        style="width:100%;
               padding:14px;
               background:#2563eb;
               color:white;
               border:none;
               border-radius:8px;
               margin-top:12px;
               font-weight:bold;
               cursor:pointer;">

        Continue Booking

    </button>

</form>


        </div>
    </div>
</div>

<script>

const fare = <?= json_encode((float)$bus['fare']) ?>;

let selected = [];

document.querySelectorAll('.seat:not(.booked)')
.forEach(button => {

    button.addEventListener('click', function() {

        const seat = this.dataset.seat;

        if (selected.includes(seat)) {

            selected = selected.filter(s => s !== seat);

            this.classList.remove('selected');

        } else {

            selected.push(seat);

            this.classList.add('selected');
        }

        updateSummary();
    });
});

function updateSummary() {

    document.getElementById('selectedSeats').textContent =
        selected.length ? selected.join(', ') : 'None';

    document.getElementById('seatCount').textContent =
        selected.length;

    document.getElementById('totalFare').textContent =
        '₹' + (selected.length * fare).toFixed(2);
}

function clearSelection() {

    selected = [];

    document.querySelectorAll('.seat.selected')
    .forEach(button => {

        button.classList.remove('selected');
    });

    updateSummary();
}

function continueBooking() {

    if (selected.length === 0) {

        alert("Please select at least one seat.");

        return false;
    }

    document.getElementById('selectedSeatsInput').value =
        JSON.stringify(selected);

    return true;
}


</script>

</body>
</html>

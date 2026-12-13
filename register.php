
<?php
session_start();
require_once "config/db.php";

$message = "";
$success = false;

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function field($key) {
    return is_string($_POST[$key] ?? null)
        ? $_POST[$key] : "";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim(field("name"));
    $email = trim(field("email"));
    $phone = trim(field("phone"));
    $password = field("password");
    $confirm = field("confirm_password");

    if (!hash_equals($_SESSION['csrf_token'], field("csrf_token"))) {

        $message = "Invalid request. Please refresh the page.";

    } elseif ($name === "" || mb_strlen($name) > 100) {

        $message = "Please enter a valid name.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)
              || strlen($email) > 100) {

        $message = "Please enter a valid email address.";

    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {

        $message = "Enter a valid 10-digit mobile number.";

    } elseif (strlen($password) < 8 ||
              strlen($password) > 72 ||
              str_contains($password, "\0")) {

        $message = "Password must be 8 to 72 bytes long.";

    } elseif ($password !== $confirm) {

        $message = "Passwords do not match.";

    } else {

        $hashed_password = password_hash(
            $password, PASSWORD_DEFAULT
        );

        try {
            $stmt = $conn->prepare(
                "INSERT INTO users
                (name, email, password, phone)
                VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $name,
                $email,
                $hashed_password,
                $phone
            );

            $stmt->execute();

            $success = true;
            $message = "Registration successful!";

        } catch (mysqli_sql_exception $e) {

            if ($e->getCode() === 1062) {
                $message = "Email already registered.";
            } else {
                $message = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Register - BusGo</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #10243e, #2563eb);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.register-box {
    background: white;
    padding: 35px;
    border-radius: 16px;
    width: 100%;
    max-width: 450px;
    box-shadow: 0 10px 40px #00000030;
}

.logo {
    text-align: center;
    color: #2563eb;
    font-size: 30px;
    font-weight: bold;
}

h2 {
    text-align: center;
    color: #10243e;
    margin-bottom: 25px;
}

label {
    font-weight: bold;
    color: #334155;
}

input {
    width: 100%;
    padding: 12px;
    margin: 8px 0 16px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 15px;
}

button {
    width: 100%;
    background: #2563eb;
    color: white;
    padding: 14px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #1d4ed8;
}

.message {
    padding: 12px;
    margin-bottom: 15px;
    border-radius: 8px;
    text-align: center;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

.home-link {
    text-align: center;
    margin-top: 20px;
}

a {
    color: #2563eb;
    text-decoration: none;
}

</style>
</head>

<body>

<div class="register-box">

    <div class="logo">🚌 BusGo</div>

    <h2>Create Your Account</h2>

    <?php if ($message !== ""): ?>

        <div class="message <?= $success ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
        </div>

    <?php endif; ?>

    <?php if (!$success): ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <label>Full Name</label>
        <input type="text" name="name"
               placeholder="Enter your name"
               maxlength="100" required>

        <label>Email Address</label>
        <input type="email" name="email"
               placeholder="Enter your email"
               maxlength="100" required>

        <label>Mobile Number</label>
        <input type="tel" name="phone"
               placeholder="Enter mobile number"
               pattern="[0-9]{10}" maxlength="10" required>

        <label>Password</label>
        <input type="password" name="password"
               placeholder="Minimum 8 characters"
               minlength="8" autocomplete="new-password" required>

        <label>Confirm Password</label>
        <input type="password" name="confirm_password"
               placeholder="Confirm your password"
               autocomplete="new-password" required>

        <button type="submit">Register</button>

    </form>

    <?php endif; ?>

    <div class="home-link">
        <a href="index.php">← Back to Home</a>
    </div>

</div>

</body>
</html>

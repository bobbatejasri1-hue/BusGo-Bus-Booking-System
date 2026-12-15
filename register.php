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
        $message = "Enter a fictional 10-digit mobile number.";
    } elseif (strlen($password) < 8 ||
              strlen($password) > 72 ||
              str_contains($password, "\0")) {
        $message = "Password must be 8 to 72 bytes long.";
    } elseif ($password !== $confirm) {
        $message = "Passwords do not match.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $conn->prepare(
                "INSERT INTO users (name, email, password, phone)
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->bind_param("ssss", $name, $email, $hashed_password, $phone);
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
<title>Register - BusGo Academic Demo</title>
<style>
* { box-sizing: border-box; }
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
.logo { text-align: center; color: #2563eb; font-size: 30px; font-weight: bold; }
h2 { text-align: center; color: #10243e; margin-bottom: 25px; }
.demo-notice {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    padding: 14px;
    margin-bottom: 20px;
    color: #10243e;
    font-size: 13px;
    line-height: 1.6;
}
.demo-notice strong { display: block; margin-bottom: 5px; text-align: center; }
.demo-notice p { margin: 0; }
label { font-weight: bold; color: #334155; }
input {
    width: 100%; padding: 12px; margin: 8px 0 16px;
    border: 1px solid #cbd5e1; border-radius: 8px; font-size: 15px;
}
button {
    width: 100%; background: #2563eb; color: white;
    padding: 14px; border: none; border-radius: 8px;
    font-size: 16px; font-weight: bold; cursor: pointer;
}
button:hover { background: #1d4ed8; }
.message { padding: 12px; margin-bottom: 15px; border-radius: 8px; text-align: center; }
.success { background: #dcfce7; color: #166534; }
.error { background: #fee2e2; color: #991b1b; }
.home-link { text-align: center; margin-top: 20px; }
a { color: #2563eb; text-decoration: none; }
</style>
</head>
<body>
<div class="register-box">
    <div class="logo">🚌 BusGo</div>
    <h2>Create Your Account</h2>
    <div class="demo-notice">
        <strong>Academic Project - Educational Demo Only</strong>
        <p>BusGo is a student project, not a real bus booking service. No real payments or travel reservations are processed. Use a fictional name, email (for example, demo@example.com), a fictional phone number (for example, 0000000000), and a unique demo password. Do not enter real personal information or reuse an existing password.</p>
    </div>
    <?php if ($message !== ""): ?>
        <div class="message <?= $success ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>
    <?php if (!$success): ?>
    <form method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <label for="name">Full Name (Demo)</label>
        <input id="name" type="text" name="name"
               placeholder="Enter a fictional name" maxlength="100" required>
        <label for="email">Email Address (Demo)</label>
        <input id="email" type="email" name="email"
               placeholder="demo@example.com" maxlength="100" required>
        <label for="phone">Mobile Number (Demo)</label>
        <input id="phone" type="tel" name="phone"
               placeholder="0000000000" pattern="[0-9]{10}" maxlength="10" required>
        <label for="password">Password</label>
        <input id="password" type="password" name="password"
               placeholder="Create a unique demo password"
               minlength="8" autocomplete="new-password" required>
        <label for="confirm_password">Confirm Password</label>
        <input id="confirm_password" type="password" name="confirm_password"
               placeholder="Confirm your demo password"
               autocomplete="new-password" required>
        <button type="submit">Register</button>
    </form>
    <?php endif; ?>
    <div class="home-link">
        <?php if ($success): ?>
            <p><a href="login.php">Continue to Login</a></p>
        <?php endif; ?>
        <a href="index.php">← Back to Home</a>
    </div>
</div>
</body>
</html>

<?php
session_start();
require_once "config/db.php";

$message = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $token = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $message = "Invalid request. Please try again.";
    } else {
        $stmt = $conn->prepare(
            "SELECT user_id, name, password
             FROM users WHERE email = ?"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header("Location: index.php");
            exit();
        } else {
            $message = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - BusGo Academic Demo</title>
<style>
* { box-sizing: border-box; }
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #10243e, #2563eb);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}
.login-box {
    background: white;
    padding: 35px;
    width: 100%;
    max-width: 420px;
    border-radius: 16px;
    box-shadow: 0 10px 40px #00000030;
}
.logo { text-align: center; font-size: 32px; font-weight: bold; color: #2563eb; }
h2 { text-align: center; color: #10243e; }
label { font-weight: bold; color: #334155; }
input {
    width: 100%;
    padding: 13px;
    margin: 10px 0 20px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 15px;
}
button {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 8px;
    background: #2563eb;
    color: white;
    font-weight: bold;
    font-size: 16px;
    cursor: pointer;
}
button:hover { background: #1d4ed8; }
.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
    text-align: center;
}
.links { text-align: center; margin-top: 20px; }
a { color: #2563eb; text-decoration: none; }
.demo-notice {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 20px;
    color: #10243e;
    font-size: 13px;
    line-height: 1.5;
    text-align: center;
}
.demo-notice strong { display: block; margin-bottom: 5px; }
</style>
</head>
<body>
<div class="login-box">
    <div class="logo">🚌 BusGo</div>
    <h2>Welcome Back!</h2>
    <div class="demo-notice">
        <strong>Academic Project - Educational Demo Only</strong>
        BusGo is a student project, not a real bus booking service.
        No real payments or travel reservations are processed.
        Use a fictional email address and a unique demo password, never your real email account password.
    </div>
    <?php if ($message !== ""): ?>
        <div class="error">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    <form method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        <label for="email">Email Address</label>
        <input id="email" type="email" name="email"
               placeholder="Enter your demo email"
               autocomplete="email" required>
        <label for="password">Password</label>
        <input id="password" type="password" name="password"
               placeholder="Enter your demo password"
               autocomplete="current-password" required>
        <button type="submit">Login</button>
    </form>
    <div class="links">
        <p>Don't have an account?
            <a href="register.php">Register</a>
        </p>
        <a href="index.php">← Back to Home</a>
    </div>
</div>
</body>
</html>

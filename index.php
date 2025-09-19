<?php
// index.php
session_start();
require 'db.php';

define('MAX_ATTEMPTS', 3);
define('LOCKOUT_MINUTES', 15);

$message = '';
$mode = $_POST['mode'] ?? 'login'; // which form is active: login or register

if (isset($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}

// Handle Register
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mode === 'register') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $message = "Please enter both username and password.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
        $stmt->bind_param('ss', $username, $hash);
        if ($stmt->execute()) {
            $message = "✅ Registered successfully. You can login now!";
            $mode = 'login'; // switch to login form after register
        } else {
            $message = "⚠️ Username already taken.";
        }
    }
}

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mode === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $message = "Please enter both username and password.";
    } else {
        $stmt = $mysqli->prepare("SELECT id, password, failed_attempts, lockout_time FROM users WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 0) {
            $message = "Invalid username or password.";
        } else {
            $user = $res->fetch_assoc();

            // Check lockout
            if (!empty($user['lockout_time'])) {
                $lockout_time = new DateTime($user['lockout_time']);
                $now = new DateTime();
                $elapsed = $now->getTimestamp() - $lockout_time->getTimestamp();

                if ($elapsed < LOCKOUT_MINUTES * 60) {
                    $remaining = LOCKOUT_MINUTES * 60 - $elapsed;
                    $mins = floor($remaining / 60);
                    $secs = $remaining % 60;
                    $message = "⛔ Account locked. Try again in {$mins}m {$secs}s.";
                } else {
                    $reset = $mysqli->prepare("UPDATE users SET failed_attempts=0, lockout_time=NULL WHERE id=?");
                    $reset->bind_param('i', $user['id']);
                    $reset->execute();
                    $user['failed_attempts'] = 0;
                }
            }

            if ($message === '') {
                if (password_verify($password, $user['password'])) {
                    $upd = $mysqli->prepare("UPDATE users SET failed_attempts=0, lockout_time=NULL WHERE id=?");
                    $upd->bind_param('i', $user['id']);
                    $upd->execute();

                    $_SESSION['user'] = $username;
                    header("Location: dashboard.php");
                    exit;
                } else {
                    $new_attempts = $user['failed_attempts'] + 1;
                    if ($new_attempts >= MAX_ATTEMPTS) {
                        $lockStmt = $mysqli->prepare("UPDATE users SET failed_attempts=?, lockout_time=NOW() WHERE id=?");
                        $lockStmt->bind_param('ii', $new_attempts, $user['id']);
                        $lockStmt->execute();
                        $message = "⛔ Wrong credentials. Account locked for " . LOCKOUT_MINUTES . " minutes.";
                    } else {
                        $up = $mysqli->prepare("UPDATE users SET failed_attempts=? WHERE id=?");
                        $up->bind_param('ii', $new_attempts, $user['id']);
                        $up->execute();
                        $left = MAX_ATTEMPTS - $new_attempts;
                        $message = "⚠️ Wrong password. {$left} attempt(s) left.";
                    }
                }
            }
        }
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>TAE-1: Account Lockout</title>
<style>
  html, body { height:100%; margin:0; font-family:Arial, sans-serif; background:#96f2d5; }
  .container { display:flex; flex-direction:column; align-items:center; justify-content:center; height:100%; }
  .title { font-size:30px; font-weight:bold; margin-bottom:50px; color:#082423ff; }
  .box {
    width:340px; padding:28px; border-radius:12px;
    background: linear-gradient(180deg, #3fd5f7ff, #174d76ff);
    box-shadow:0 10px 25px rgba(7, 53, 82, 0.92);
    color:#fff; text-align:center;
  }
  .box h2 { margin:0 0 12px; }
  .box input {
    width:100%; padding:10px; margin:8px 0;
    border-radius:6px; border:none; outline:none;
  }
  .box button {
    width:100%; padding:10px; margin-top:10px;
    border-radius:6px; border:none; font-weight:bold;
    cursor:pointer; background:#083f97; color:#fff;
  }
  .switch { margin-top:12px; font-size:0.9rem; }
  .switch a { color:#f0f3f8; cursor:pointer; text-decoration:underline; }
  .msg { margin-top:12px; font-size:0.95rem; }
</style>
<script>
function switchForm(mode) {
  document.getElementById('mode').value = mode;
  document.getElementById('mainForm').submit();
}
</script>
</head>
<body>
  <div class="container">
    <div class="title">TAE-1: ACCOUNT LOCKOUT AFTER MULTIPLE LOGIN ATTEMPTS</div>
    <div class="box">
      <h2><?= ucfirst($mode) ?></h2>
      <form method="post" id="mainForm">
        <input type="hidden" name="mode" id="mode" value="<?= $mode ?>">
        <input name="username" placeholder="Username" autocomplete="off">
        <input name="password" type="password" placeholder="Password">
        <button type="submit"><?= ucfirst($mode) ?></button>
      </form>

      <?php if ($message): ?>
        <div class="msg"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>

      <div class="switch">
        <?php if ($mode === 'login'): ?>
          New user? <a onclick="switchForm('register')">Register here</a>
        <?php else: ?>
          Already registered? <a onclick="switchForm('login')">Login here</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>

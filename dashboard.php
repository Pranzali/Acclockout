<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Dashboard</title>
<style>
  body { font-family:Arial, sans-serif; background:#f0f3f8; text-align:center; padding:50px; }
  h2 { color:#083f97; }
  a { color:#1a6edb; text-decoration:none; font-weight:bold; }
</style>
</head>
<body> 
  <h2>Welcome, <?= htmlspecialchars($_SESSION['user']) ?> Hope your experience was good! 🎉</h2>
  <h3>This is a protected dashboard page, visit again! </h3>
  <button>
  <p><a href="logout.php">Logout</a></p> </button>
</body>
</html>

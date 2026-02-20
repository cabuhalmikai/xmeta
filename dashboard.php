<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: frontpage.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>X-Meta</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Raleway:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
  <link rel="stylesheet" href="dashboard.css" />
</head>
<body>
  
<header class="top-row">
  <div class="top-header">
    <img src="xmeta-.png" alt="Logo">
    <img src="logo.png" class="logo">
  </div>
  <div class="header-buttons">
    <button id="logoutBtn">Logout</button>
  </div>
</header>

  <main class="main-content">
    <h1>Welcome to X-Meta</h1>
  </main>

<script>
document.getElementById("logoutBtn").addEventListener("click", () => {
  window.location.href = "logout.php";
});
</script>
</body>
</html>
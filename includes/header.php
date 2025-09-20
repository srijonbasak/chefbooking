<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shef's Connect</title>
    <link rel="stylesheet" href="/project/assets/css/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="logo">
                <a href="/project/index.php">Shef's Connect</a>
            </div>
            <div class="nav-links">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role'] === 'chef'): ?>
                        <a href="/project/chef/dashboard.php">Dashboard</a>
                        <a href="/project/chef/notifications.php">Notifications</a>
                    <?php else: ?>
                        <a href="/project/user/dashboard.php">Dashboard</a>
                    <?php endif; ?>
                    <a href="/project/logout.php">Logout</a>
                <?php else: ?>
                    <a href="/project/user/login.php">Login</a>
                    <a href="/project/user/register.php">Register as Customer</a>
                    <a href="/project/chef/register.php">Register as Chef</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>
    <main> 
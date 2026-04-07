<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Management System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo">🗳️ Election System</a>
            <ul class="nav-links">
                <li><a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">Dashboard</a></li>
                <li><a href="voters.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'voters.php' ? 'active' : ''; ?>">Voters</a></li>
                <li><a href="candidates.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'candidates.php' ? 'active' : ''; ?>">Candidates</a></li>
                <li><a href="elections.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'elections.php' ? 'active' : ''; ?>">Elections</a></li>
                <li><a href="ballots.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'ballots.php' ? 'active' : ''; ?>">Ballots</a></li>
            </ul>
        </div>
    </nav>
    <div class="container">
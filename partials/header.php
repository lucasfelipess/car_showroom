<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($pageTitle)) {
    $pageTitle = 'Car Showroom';
}

$currentPage = basename($_SERVER['PHP_SELF']);
$isAdmin = !empty($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<div class="page-shell">
<header>
    <div class="header-inner">
        <div class="header-left">
            <h1>Car Showroom</h1>
            <nav>
                <a href="index.php" class="<?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">Home</a>
                <a href="inventory.php" class="<?php echo $currentPage === 'inventory.php' ? 'active' : ''; ?>">Inventory</a>
                <a href="enquiry.php" class="<?php echo $currentPage === 'enquiry.php' ? 'active' : ''; ?>">Enquiry</a>
                <a href="finance.php" class="<?php echo $currentPage === 'finance.php' ? 'active' : ''; ?>">Finance</a>
                <a href="about.php" class="<?php echo $currentPage === 'about.php' ? 'active' : ''; ?>">About</a>
                <a href="contact.php" class="<?php echo $currentPage === 'contact.php' ? 'active' : ''; ?>">Contact</a>
                <?php if ($isAdmin): ?>
                    <a href="admin_cars.php" class="<?php echo $currentPage === 'admin_cars.php' ? 'active' : ''; ?>">Admin</a>
                <?php endif; ?>
            </nav>
        </div>
        <div class="header-right">
            <a href="inventory.php" class="header-pill">Discover more</a>

            <?php if (!empty($_SESSION['user_id'])): ?>
                <span class="header-user">
                    Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                </span>
                <a href="logout.php" class="header-auth-btn">Logout</a>
            <?php else: ?>
                <a href="login.php?redirect=<?php echo urlencode($currentPage); ?>" class="header-auth-btn">
                    Sign in with Google
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="page-main">

<?php
include 'db.php';

$featuredCar = null;
$featuredResult = mysqli_query($conn, "SELECT * FROM cars ORDER BY created_at DESC LIMIT 1");
if ($featuredResult && mysqli_num_rows($featuredResult) > 0) {
    $featuredCar = mysqli_fetch_assoc($featuredResult);
}

$featuredList = mysqli_query($conn, "SELECT * FROM cars ORDER BY created_at DESC LIMIT 3");

$pageTitle = 'Home - Car Showroom';
include 'partials/header.php';
?>
<div class="hero">
    <div class="hero-inner">
        <div class="hero-left">
            <div class="hero-badge">
                Performance showroom
                <span class="hero-badge-pill"></span>
            </div>

            <h2 class="hero-title">
                Discover <span>elegant performance</span> cars ready to drive today.
            </h2>

            <p class="hero-subtitle">
                Browse a curated selection of sports and premium vehicles, request a test drive,
                and explore flexible finance options in one place.
            </p>

            <div class="hero-actions">
                <a href="inventory.php" class="btn-primary">View inventory</a>
                <a href="finance.php" class="btn-secondary">Estimate finance</a>
            </div>

            <div class="hero-stats">
                <div class="stat-card">
                    <span class="stat-value">
                        <?php
                        if ($featuredCar) {
                            echo '€' . number_format($featuredCar['price'], 0);
                        } else {
                            echo '€00,000';
                        }
                        ?>
                    </span>
                    <span class="stat-label">
                        Example ticket price
                    </span>
                </div>
                <div class="stat-card">
                    <span class="stat-value">
                        <?php
                        if ($featuredCar && $featuredCar['mileage'] !== null) {
                            echo number_format($featuredCar['mileage']) . ' km';
                        } else {
                            echo 'Low mileage';
                        }
                        ?>
                    </span>
                    <span class="stat-label">
                        Typical mileage range
                    </span>
                </div>
                <div class="stat-card">
                    <span class="stat-value">
                        <?php echo date('Y'); ?>
                    </span>
                    <span class="stat-label">
                        Current showroom year
                    </span>
                </div>
            </div>
        </div>

        <div class="hero-right">
            <div class="hero-main-card">
                <?php
                $heroImage = 'images/car1.jpg';
                if ($featuredCar && !empty($featuredCar['image_url'])) {
                    $heroImage = $featuredCar['image_url'];
                }
                ?>
                <img src="<?php echo htmlspecialchars($heroImage); ?>" alt="Featured car">

                <div class="hero-main-card-info">
                    <h3 class="hero-main-card-title">
                        <?php
                        if ($featuredCar) {
                            echo htmlspecialchars($featuredCar['make'] . ' ' . $featuredCar['model']);
                        } else {
                            echo 'Featured performance model';
                        }
                        ?>
                    </h3>
                    <div class="hero-main-card-meta">
                        <span>
                            <?php
                            if ($featuredCar) {
                                echo (int)$featuredCar['year'] . ' • ' . htmlspecialchars($featuredCar['fuel_type']);
                            } else {
                                echo 'Year • Fuel';
                            }
                            ?>
                        </span>
                        <span>
                            <?php
                            if ($featuredCar) {
                                echo '€' . number_format($featuredCar['price'], 0);
                            } else {
                                echo 'Price on request';
                            }
                            ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <h3>Featured cars</h3>
    <div class="card-grid">
        <?php
        if ($featuredList && mysqli_num_rows($featuredList) > 0):
            while ($car = mysqli_fetch_assoc($featuredList)):
        ?>
            <div class="card">
                <?php if (!empty($car['image_url'])): ?>
                    <img src="<?php echo htmlspecialchars($car['image_url']); ?>" alt="Car image">
                <?php endif; ?>
                <h4><?php echo htmlspecialchars($car['make'] . ' ' . $car['model']); ?></h4>
                <p>
                    <?php echo (int)$car['year']; ?> •
                    <?php echo (int)$car['mileage']; ?> km •
                    <?php echo htmlspecialchars($car['fuel_type']); ?>
                </p>
                <p><strong>€<?php echo number_format($car['price'], 2); ?></strong></p>
                <p><?php echo nl2br(htmlspecialchars(substr($car['description'], 0, 100))); ?>...</p>
            </div>
        <?php
            endwhile;
        else:
            echo "<p>No cars found yet. Please add some to the database.</p>";
        endif;
        ?>
    </div>
</div>
<?php include 'partials/footer.php'; ?>

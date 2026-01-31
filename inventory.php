<?php
include 'db.php';
$pageTitle = 'Inventory - Car Showroom';
include 'partials/header.php';
?>
<div class="inventory-banner">
    <h2>Available Cars</h2>
    <p>Every car is carefully selected and prepared for your test drive.</p>
</div>

<div class="container">
    <div class="card-grid">
        <?php
        $sql = "SELECT * FROM cars ORDER BY created_at DESC";
        $result = mysqli_query($conn, $sql);

        if ($result && mysqli_num_rows($result) > 0):
            while ($car = mysqli_fetch_assoc($result)):
        ?>
            <div class="card">
                <?php if (!empty($car['image_url'])): ?>
                    <img src="<?php echo htmlspecialchars($car['image_url']); ?>" alt="Car image">
                <?php endif; ?>
                <h3><?php echo htmlspecialchars($car['make'] . ' ' . $car['model']); ?></h3>
                <p>Year: <?php echo (int)$car['year']; ?></p>
                <p>Mileage: <?php echo (int)$car['mileage']; ?> km</p>
                <p>Fuel: <?php echo htmlspecialchars($car['fuel_type']); ?></p>
                <p>Transmission: <?php echo htmlspecialchars($car['transmission']); ?></p>
                <p><strong>Price: €<?php echo number_format($car['price'], 2); ?></strong></p>
                <p><?php echo nl2br(htmlspecialchars($car['description'])); ?></p>
            </div>
        <?php
            endwhile;
        else:
            echo "<p>No cars in the inventory yet.</p>";
        endif;
        ?>
    </div>
</div>
<?php include 'partials/footer.php'; ?>

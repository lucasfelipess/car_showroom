<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isAdmin = !empty($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;

if (!$isAdmin) {
    http_response_code(403);
    echo 'Access denied.';
    exit;
}

include 'db.php';

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $make         = trim($_POST['make'] ?? '');
    $model        = trim($_POST['model'] ?? '');
    $yearInput    = trim($_POST['year'] ?? '');
    $priceInput   = trim($_POST['price'] ?? '');
    $mileageInput = trim($_POST['mileage'] ?? '');
    $fuel_type    = trim($_POST['fuel_type'] ?? '');
    $transmission = trim($_POST['transmission'] ?? '');
    $description  = trim($_POST['description'] ?? '');

    if ($make === '' || $model === '' || $yearInput === '' || $priceInput === '') {
        $error = 'Make, model, year and price are required.';
    }

    if (!$error && (!ctype_digit($yearInput) || (int)$yearInput < 1980 || (int)$yearInput > 2099)) {
        $error = 'Year must be a valid number between 1980 and 2099.';
    }

    if (!$error && !is_numeric($priceInput)) {
        $error = 'Price must be a valid number.';
    }

    $year    = (int)$yearInput;
    $price   = (float)$priceInput;
    $mileage = null;

    if ($mileageInput !== '') {
        if (!ctype_digit($mileageInput)) {
            $error = 'Mileage must be a whole number.';
        } else {
            $mileage = (int)$mileageInput;
        }
    }

    if (!$error && $price <= 0) {
        $error = 'Price must be greater than zero.';
    }

    $imagePath = '';

    if (!$error) {
        if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
            $error = 'An image file is required.';
        } elseif ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Error while uploading the image.';
        } else {
            $fileTmpPath = $_FILES['image']['tmp_name'];
            $fileSize    = (int)$_FILES['image']['size'];
            $fileName    = $_FILES['image']['name'];

            if ($fileSize <= 0 || $fileSize > 3 * 1024 * 1024) {
                $error = 'Image file is too large. Maximum allowed size is 3MB.';
            } else {
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                if (!in_array($fileExt, $allowedExtensions, true)) {
                    $error = 'Only JPG, PNG and WEBP images are allowed.';
                } else {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mimeType = $finfo ? finfo_file($finfo, $fileTmpPath) : '';
                    if ($finfo) {
                        finfo_close($finfo);
                    }

                    $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
                    if (!in_array($mimeType, $allowedMime, true)) {
                        $error = 'Invalid image type.';
                    } else {
                        $uploadDir = __DIR__ . '/images/';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }

                        $newFileName = 'car_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $fileExt;
                        $destPathAbsolute = $uploadDir . $newFileName;
                        $destPathRelative = 'images/' . $newFileName;

                        if (!move_uploaded_file($fileTmpPath, $destPathAbsolute)) {
                            $error = 'Could not save the uploaded image.';
                        } else {
                            $imagePath = $destPathRelative;
                        }
                    }
                }
            }
        }
    }

    if (!$error && $imagePath !== '') {
        $makeEsc         = mysqli_real_escape_string($conn, $make);
        $modelEsc        = mysqli_real_escape_string($conn, $model);
        $fuelEsc         = mysqli_real_escape_string($conn, $fuel_type);
        $transmissionEsc = mysqli_real_escape_string($conn, $transmission);
        $descEsc         = mysqli_real_escape_string($conn, $description);
        $imageEsc        = mysqli_real_escape_string($conn, $imagePath);

        $mileageValue = is_null($mileage) ? 'NULL' : (string)$mileage;

        $sql = "
            INSERT INTO cars (make, model, year, price, mileage, fuel_type, transmission, image_url, description)
            VALUES (
                '$makeEsc',
                '$modelEsc',
                $year,
                $price,
                $mileageValue,
                '$fuelEsc',
                '$transmissionEsc',
                '$imageEsc',
                '$descEsc'
            )
        ";

        if (mysqli_query($conn, $sql)) {
            $success = 'Vehicle has been added to the inventory.';

            $_POST = [];
        } else {
            $error = 'Could not save the vehicle. Please try again.';
        }
    }
}

$cars = mysqli_query($conn, "SELECT id, make, model, year, price FROM cars ORDER BY id DESC LIMIT 10");

$pageTitle = 'Admin - Manage cars';
include 'partials/header.php';
?>
<div class="container">
    <div class="page-card">
        <h2>Admin – Add vehicle</h2>
        <p style="margin-bottom: 14px; color: #6b7280; font-size: 13px;">
            Only the admin (Google account <strong>lucasfss.contato@gmail.com</strong>) can access this page.
        </p>

        <?php if ($success): ?>
            <p style="color: green; margin-top: 6px;"><?php echo htmlspecialchars($success); ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p style="color: red; margin-top: 6px;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <form method="post" action="admin_cars.php" enctype="multipart/form-data">
            <label for="make">Make *</label>
            <input type="text" name="make" id="make" required
                   value="<?php echo htmlspecialchars($_POST['make'] ?? ''); ?>">

            <label for="model">Model *</label>
            <input type="text" name="model" id="model" required
                   value="<?php echo htmlspecialchars($_POST['model'] ?? ''); ?>">

            <label for="year">Year *</label>
            <input type="number" name="year" id="year" min="1980" max="2099" required
                   value="<?php echo htmlspecialchars($_POST['year'] ?? ''); ?>">

            <label for="price">Price (€) *</label>
            <input type="number" step="0.01" name="price" id="price" required
                   value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>">

            <label for="mileage">Mileage (km)</label>
            <input type="number" name="mileage" id="mileage"
                   value="<?php echo htmlspecialchars($_POST['mileage'] ?? ''); ?>">

            <label for="fuel_type">Fuel type</label>
            <input type="text" name="fuel_type" id="fuel_type" placeholder="Petrol, Diesel, Hybrid, Electric"
                   value="<?php echo htmlspecialchars($_POST['fuel_type'] ?? ''); ?>">

            <label for="transmission">Transmission</label>
            <input type="text" name="transmission" id="transmission" placeholder="Manual, Automatic, etc."
                   value="<?php echo htmlspecialchars($_POST['transmission'] ?? ''); ?>">

            <label for="image">Image *</label>
            <input type="file" name="image" id="image" accept=".jpg,.jpeg,.png,.webp" required>

            <label for="description">Description</label>
            <textarea name="description" id="description" rows="3"><?php
                echo htmlspecialchars($_POST['description'] ?? '');
            ?></textarea>

            <button type="submit">Add vehicle</button>
        </form>
    </div>

    <div class="page-card" style="margin-top: 20px;">
        <h3>Latest vehicles in inventory</h3>
        <?php if ($cars && mysqli_num_rows($cars) > 0): ?>
            <ul style="list-style: none; padding-left: 0; margin-top: 10px; font-size: 14px;">
                <?php while ($car = mysqli_fetch_assoc($cars)): ?>
                    <li style="margin-bottom: 4px;">
                        #<?php echo (int)$car['id']; ?> –
                        <?php echo htmlspecialchars($car['make'] . ' ' . $car['model']); ?>
                        (<?php echo (int)$car['year']; ?>),
                        €<?php echo number_format($car['price'], 0); ?>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <p style="font-size: 13px; color: #6b7280;">No vehicles found yet.</p>
        <?php endif; ?>
    </div>
</div>
<?php include 'partials/footer.php'; ?>

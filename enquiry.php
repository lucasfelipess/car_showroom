<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db.php';
require 'email_helper.php';

$adminEmail = 'lucasfss.contato@gmail.com';

function isValidIrishPhone(string $phone): bool
{
    $digits = preg_replace('/\D+/', '', $phone);

    if ($digits === '') {
        return true;
    }

    if (preg_match('/^(\d)\1+$/', $digits)) {
        return false;
    }

    if (preg_match('/^(353)?0?(\d{8,9})$/', $digits) !== 1) {
        return false;
    }

    return true;
}

if (empty($_SESSION['user_id'])) {
    $loginUrl = 'login.php?redirect=' . urlencode('enquiry.php');
    header('Location: ' . $loginUrl);
    exit;
}

$loggedName  = $_SESSION['user_name'] ?? '';
$loggedEmail = $_SESSION['user_email'] ?? '';
$loggedPhone = '';

$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId > 0) {
    $res = mysqli_query($conn, "SELECT phone FROM users WHERE id = $userId LIMIT 1");
    if ($res && mysqli_num_rows($res) === 1) {
        $row = mysqli_fetch_assoc($res);
        $loggedPhone = $row['phone'] ?? '';
    }
}

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawName    = trim($_POST['name'] ?? '');
    $rawEmail   = trim($_POST['email'] ?? '');
    $rawPhone   = trim($_POST['phone'] ?? '');
    $rawMessage = trim($_POST['message'] ?? '');
    $rawCarId   = $_POST['car_id'] ?? '0';

    if ($rawName === '' || $rawEmail === '') {
        $error = 'Name and email are required.';
    }

    if (!$error && !filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    }

    if (!$error && mb_strlen($rawName) > 150) {
        $error = 'Name is too long.';
    }

    if (!$error && mb_strlen($rawMessage) > 2000) {
        $error = 'Message is too long.';
    }

    if (!$error && !isValidIrishPhone($rawPhone)) {
        $error = 'Please enter a valid Irish phone number (e.g. 087 123 4567 or 01 234 5678).';
    }

    $car_id = (int)$rawCarId;

    if (!$error) {
        $name    = mysqli_real_escape_string($conn, $rawName);
        $email   = mysqli_real_escape_string($conn, $rawEmail);
        $phone   = mysqli_real_escape_string($conn, $rawPhone);
        $message = mysqli_real_escape_string($conn, $rawMessage);

        $carIdValue = ($car_id > 0) ? (string)$car_id : 'NULL';

        $sql = "INSERT INTO enquiries (name, email, phone, car_id, message)
                VALUES ('$name', '$email', '$phone', $carIdValue, '$message')";

        if (mysqli_query($conn, $sql)) {
            if ($rawPhone !== '') {
                $phoneEsc = mysqli_real_escape_string($conn, $rawPhone);
                mysqli_query(
                    $conn,
                    "UPDATE users SET phone = '$phoneEsc' WHERE id = $userId"
                );
            }

            $carLabel = 'General enquiry';
            if ($car_id > 0) {
                $carRes = mysqli_query($conn, "SELECT make, model FROM cars WHERE id = $car_id LIMIT 1");
                if ($carRes && mysqli_num_rows($carRes) === 1) {
                    $carRow    = mysqli_fetch_assoc($carRes);
                    $makePart  = $carRow['make'] ?? '';
                    $modelPart = $carRow['model'] ?? '';
                    $carLabel  = trim($makePart . ' ' . $modelPart);
                    if ($carLabel === '') {
                        $carLabel = 'Selected vehicle';
                    }
                }
            }

            if (function_exists('sendEnquiryEmailsSMTP')) {
                sendEnquiryEmailsSMTP(
                    $adminEmail,
                    $rawEmail,
                    $rawName,
                    $rawPhone,
                    $carLabel,
                    $rawMessage
                );
            }

            $success = 'Thank you, your enquiry has been submitted.';

            $_POST = [];
        } else {
            $error = 'Your enquiry could not be saved at this time. Please try again later.';
        }
    }
}

$cars_result = mysqli_query($conn, "SELECT id, make, model FROM cars ORDER BY make, model");

$pageTitle = 'Enquiry - Car Showroom';
include 'partials/header.php';
?>
<div class="container">
    <div class="page-card page-card--narrow">
        <h2>Enquiry / Test Drive Request</h2>
        <p>
            You are signed in with Google as
            <strong><?php echo htmlspecialchars($loggedEmail); ?></strong>.
        </p>
        <p>
            Your details are pre-filled below. You can update them if needed before submitting
            your enquiry or test drive request.
        </p>

        <?php if ($success): ?>
            <p style="color: green; margin-top: 10px;">
                <?php echo htmlspecialchars($success); ?>
            </p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p style="color: red; margin-top: 10px;">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <form method="post" action="enquiry.php">
            <label for="name">Name *</label>
            <input type="text" name="name" id="name" required
                   value="<?php echo htmlspecialchars($_POST['name'] ?? $loggedName); ?>">

            <label for="email">Email *</label>
            <input type="email" name="email" id="email" required
                   value="<?php echo htmlspecialchars($_POST['email'] ?? $loggedEmail); ?>">

            <label for="phone">Phone</label>
            <input
                type="tel"
                name="phone"
                id="phone"
                pattern="^(\+353\s?|\(?0\)?)\s?\d{1,2}\s?\d{6,7}$"
                title="Use an Irish phone format such as 087 123 4567 or 01 234 5678"
                value="<?php echo htmlspecialchars($_POST['phone'] ?? $loggedPhone); ?>"
                placeholder="e.g. 087 123 4567"
            >

            <label for="car_id">Car of Interest</label>
            <select name="car_id" id="car_id">
                <option value="0">General enquiry</option>
                <?php if ($cars_result && mysqli_num_rows($cars_result) > 0): ?>
                    <?php
                    $selectedCar = (int)($_POST['car_id'] ?? 0);
                    while ($car = mysqli_fetch_assoc($cars_result)):
                    ?>
                        <option value="<?php echo (int)$car['id']; ?>"
                            <?php echo $selectedCar === (int)$car['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($car['make'] . ' ' . $car['model']); ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>

            <label for="message">Message</label>
            <textarea name="message" id="message" rows="4"><?php
                echo htmlspecialchars($_POST['message'] ?? '');
            ?></textarea>

            <button type="submit">Submit enquiry</button>
        </form>
    </div>
</div>
<?php include 'partials/footer.php'; ?>

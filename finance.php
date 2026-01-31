<?php
$monthly_payment = null;
$error = '';

$price_input      = $_POST['price'] ?? '';
$deposit_input    = $_POST['deposit'] ?? '';
$term_years_input = $_POST['term_years'] ?? '';

$maxTermYears = 7;

function getRateByTerm(int $term_years): float
{
    if ($term_years <= 0) {
        return 0.0;
    }

    if ($term_years <= 2) {
        return 3.90;
    }

    if ($term_years <= 4) {
        return 4.50;
    }

    if ($term_years <= 6) {
        return 5.20;
    }

    return 5.90;
}

$rate_for_display = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $priceStr   = trim($price_input);
    $depositStr = trim($deposit_input);
    $termStr    = trim($term_years_input);

    if ($priceStr === '' || $depositStr === '' || $termStr === '') {
        $error = 'Please fill in all fields.';
    }

    if (!$error && !is_numeric($priceStr)) {
        $error = 'Car price must be a valid number.';
    }

    if (!$error && !is_numeric($depositStr)) {
        $error = 'Deposit must be a valid number.';
    }

    if (!$error && (!ctype_digit($termStr) || (int)$termStr <= 0)) {
        $error = 'Term must be a whole number of years.';
    }

    if (!$error) {
        $price      = (float)$priceStr;
        $deposit    = (float)$depositStr;
        $term_years = (int)$termStr;

        if ($term_years > $maxTermYears) {
            $error = 'Please choose a term between 1 and ' . $maxTermYears . ' years.';
        } elseif ($price <= 0) {
            $error = 'Car price must be greater than zero.';
        } elseif ($deposit < 0) {
            $error = 'Deposit cannot be negative.';
        } elseif ($deposit >= $price) {
            $error = 'Deposit must be less than the car price.';
        } else {
            $rate = getRateByTerm($term_years);
            if ($rate > 0) {
                $rate_for_display = number_format($rate, 2);
            }

            $loan_amount = $price - $deposit;
            $months       = $term_years * 12;
            $monthly_rate = $rate / 100 / 12;

            if ($monthly_rate > 0) {
                $monthly_payment = ($loan_amount * $monthly_rate) / (1 - pow(1 + $monthly_rate, -$months));
            } else {
                $monthly_payment = $loan_amount / $months;
            }

            $price_input      = '';
            $deposit_input    = '';
            $term_years_input = '';
            $rate_for_display = '';
        }
    }
}

$pageTitle = 'Finance Calculator - Car Showroom';
include 'partials/header.php';
?>
<div class="container">
    <div class="page-card page-card--narrow">
        <h2>Finance Calculator</h2>
        <p>
            Use this calculator to estimate a monthly repayment for a vehicle.
            The annual interest rate is selected automatically based on the term (see table below).
        </p>

        <?php if ($error): ?>
            <p style="color: red; margin-top: 10px;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <form method="post" action="finance.php">
            <label for="price">Car price (€)</label>
            <input
                type="number"
                step="0.01"
                name="price"
                id="price"
                value="<?php echo htmlspecialchars($price_input); ?>"
                required
            >

            <label for="deposit">Deposit (€)</label>
            <input
                type="number"
                step="0.01"
                name="deposit"
                id="deposit"
                value="<?php echo htmlspecialchars($deposit_input); ?>"
                required
            >

            <label for="term_years">Term (years)</label>
            <input
                type="number"
                name="term_years"
                id="term_years"
                min="1"
                max="<?php echo $maxTermYears; ?>"
                value="<?php echo htmlspecialchars($term_years_input); ?>"
                required
            >

            <label for="rate">Annual interest rate (%)</label>
            <input
                type="text"
                name="rate"
                id="rate"
                value="<?php echo htmlspecialchars($rate_for_display); ?>"
                readonly
            >

            <button type="submit">Calculate</button>
        </form>

        <?php if ($monthly_payment !== null && !$error): ?>
            <div class="finance-result">
                <strong>Estimated monthly payment:</strong>
                <p style="margin: 6px 0 0;">
                    €<?php echo number_format($monthly_payment, 2); ?> per month
                </p>
            </div>
        <?php endif; ?>

        <h3 style="margin-top: 22px;">Interest rate bands</h3>
        <p style="margin-top: 4px; font-size: 13px; color: #6b7280;">
            These example rates are used by the calculator. Longer terms use a higher rate.
        </p>

        <table class="rate-table">
            <thead>
                <tr>
                    <th>Term (years)</th>
                    <th>Example annual rate (%)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1 – 2 years</td>
                    <td>3.90%</td>
                </tr>
                <tr>
                    <td>3 – 4 years</td>
                    <td>4.50%</td>
                </tr>
                <tr>
                    <td>5 – 6 years</td>
                    <td>5.20%</td>
                </tr>
                <tr>
                    <td>7 years</td>
                    <td>5.90%</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
function getRateByTerm(termYears) {
    if (!Number.isInteger(termYears) || termYears <= 0) {
        return 0;
    }
    if (termYears <= 2) {
        return 3.90;
    }
    if (termYears <= 4) {
        return 4.50;
    }
    if (termYears <= 6) {
        return 5.20;
    }
    return 5.90;
}

document.addEventListener('DOMContentLoaded', function () {
    var termInput = document.getElementById('term_years');
    var rateInput = document.getElementById('rate');
    var maxTerm   = <?php echo (int)$maxTermYears; ?>;

    if (!termInput || !rateInput) {
        return;
    }

    function updateRate() {
        var term = parseInt(termInput.value, 10);
        if (isNaN(term) || term <= 0) {
            rateInput.value = '';
            return;
        }
        if (term > maxTerm) {
            termInput.value = maxTerm;
            term = maxTerm;
        }
        var rate = getRateByTerm(term);
        rateInput.value = rate.toFixed(2);
    }

    termInput.addEventListener('input', updateRate);
    updateRate();
});
</script>
<?php include 'partials/footer.php'; ?>

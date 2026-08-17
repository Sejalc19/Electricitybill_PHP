<?php
// ------------------------------------------------------------
// Electricity Bill Calculator
// Slab-wise tariff logic
// ------------------------------------------------------------

$consumerName = "";
$units = "";
$result = null;
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $consumerName = trim($_POST["consumer_name"] ?? "");
    $units = trim($_POST["units"] ?? "");

    if ($consumerName === "") {
        $error = "Please enter the consumer name.";
    } elseif ($units === "" || !is_numeric($units) || $units < 0) {
        $error = "Please enter a valid number of units (0 or above).";
    } else {
        $units = (float) $units;
        $result = calculateBill($units);
    }
}

/**
 * Calculates electricity bill based on slab rates:
 * First 50 units      -> Rs. 3.50/unit
 * Next 100 units      -> Rs. 4.00/unit
 * Next 100 units      -> Rs. 5.20/unit
 * Above 250 units     -> Rs. 6.50/unit
 */
function calculateBill($units) {
    $slabs = [
        ["limit" => 50,  "rate" => 3.50],
        ["limit" => 100, "rate" => 4.00],
        ["limit" => 100, "rate" => 5.20],
        ["limit" => INF, "rate" => 6.50],
    ];

    $remaining = $units;
    $total = 0.0;
    $breakdown = [];

    foreach ($slabs as $slab) {
        if ($remaining <= 0) break;

        $unitsInSlab = min($remaining, $slab["limit"]);
        $slabCost = $unitsInSlab * $slab["rate"];
        $total += $slabCost;

        $breakdown[] = [
            "units" => $unitsInSlab,
            "rate"  => $slab["rate"],
            "cost"  => $slabCost,
        ];

        $remaining -= $unitsInSlab;
    }

    return [
        "total_units" => $units,
        "breakdown"   => $breakdown,
        "amount"      => $total,
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Electricity Bill Calculator</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<header class="site-header">
    <div class="container">
        <div class="logo">
            <span class="bolt">⚡</span>
            <span class="brand-text">PowerCalc</span>
        </div>
        <p class="tagline">Electricity Bill Calculator</p>
    </div>
</header>

<main class="container">
    <section class="card form-card">
        <h1>Calculate Your Electricity Bill</h1>
        <p class="subtitle">Enter your total units consumed this month to get an instant, slab-wise bill estimate.</p>

        <form method="POST" action="" class="bill-form" novalidate>
            <div class="field-group">
                <label for="consumer_name">Consumer Name</label>
                <input
                    type="text"
                    id="consumer_name"
                    name="consumer_name"
                    placeholder="e.g. Rohan Sharma"
                    value="<?php echo htmlspecialchars($consumerName); ?>"
                    required
                >
            </div>

            <div class="field-group">
                <label for="units">Units Consumed (kWh)</label>
                <div class="input-row">
                    <input
                        type="number"
                        id="units"
                        name="units"
                        step="0.01"
                        min="0"
                        placeholder="e.g. 275"
                        value="<?php echo htmlspecialchars($units); ?>"
                        required
                    >
                    <button type="submit">Calculate Bill</button>
                </div>
            </div>
            <?php if ($error): ?>
                <p class="error-msg"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>
        </form>
    </section>

    <?php if ($result): ?>
    <section class="card result-card">
        <div class="result-header">
            <h2>Bill Summary</h2>
            <span class="bill-date">Billing Date: <?php echo date("d M Y"); ?></span>
        </div>

        <div class="consumer-info">
            <span class="consumer-label">Consumer Name</span>
            <span class="consumer-value"><?php echo htmlspecialchars($consumerName); ?></span>
        </div>

        <div class="summary-top">
            <div class="summary-box">
                <span class="summary-label">Total Units</span>
                <span class="summary-value"><?php echo number_format($result["total_units"], 2); ?> kWh</span>
            </div>
            <div class="summary-box highlight">
                <span class="summary-label">Amount Payable</span>
                <span class="summary-value">₹ <?php echo number_format($result["amount"], 2); ?></span>
            </div>
        </div>

        <h3>Slab-wise Breakdown</h3>
        <div class="table-wrap">
            <table class="breakdown-table">
                <thead>
                    <tr>
                        <th>Slab</th>
                        <th>Units Charged</th>
                        <th>Rate (Rs./unit)</th>
                        <th>Amount (Rs.)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $slabNames = [
                        "First 50 units",
                        "Next 100 units",
                        "Next 100 units",
                        "Above 250 units"
                    ];
                    foreach ($result["breakdown"] as $i => $row):
                    ?>
                    <tr>
                        <td><?php echo $slabNames[$i] ?? "Slab"; ?></td>
                        <td><?php echo number_format($row["units"], 2); ?></td>
                        <td><?php echo number_format($row["rate"], 2); ?></td>
                        <td><?php echo number_format($row["cost"], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3">Total Amount</td>
                        <td>₹ <?php echo number_format($result["amount"], 2); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
    <?php endif; ?>

    <section class="card info-card">
        <h2>Tariff Slabs</h2>
        <div class="slab-grid">
            <div class="slab-item">
                <span class="slab-range">0 – 50 units</span>
                <span class="slab-rate">Rs. 3.50 / unit</span>
            </div>
            <div class="slab-item">
                <span class="slab-range">51 – 150 units</span>
                <span class="slab-rate">Rs. 4.00 / unit</span>
            </div>
            <div class="slab-item">
                <span class="slab-range">151 – 250 units</span>
                <span class="slab-rate">Rs. 5.20 / unit</span>
            </div>
            <div class="slab-item">
                <span class="slab-range">Above 250 units</span>
                <span class="slab-rate">Rs. 6.50 / unit</span>
            </div>
        </div>
    </section>
</main>

<footer class="site-footer">
    <div class="container">
        <p>&copy; <?php echo date("Y"); ?> PowerCalc &mdash; Electricity Bill Calculator</p>
    </div>
</footer>

</body>
</html>
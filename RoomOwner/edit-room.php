<?php
session_start();
require_once '../db/config.php';
require_once '../include/security.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Room Owner') {
    header("Location: ../auth/login.php");
    exit();
}

$room_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];
$message = '';

// Fetch room details
$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $room_id, $user_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();

if (!$room) {
    die("Room not found or access denied.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    requireCsrfPost();
    $title = trim($_POST['title']);
    $price = (float)trim($_POST['price']);
    $billing_cycle = $_POST['billing_cycle'] ?? 'monthly';
    if (!in_array($billing_cycle, ['monthly', 'daily', 'both'], true)) {
        $billing_cycle = 'monthly';
    }
    $price_monthly = isset($_POST['price_monthly']) && $_POST['price_monthly'] !== '' ? (float)$_POST['price_monthly'] : null;
    $price_daily = isset($_POST['price_daily']) && $_POST['price_daily'] !== '' ? (float)$_POST['price_daily'] : null;
    if ($billing_cycle === 'monthly') {
        $price_monthly = $price_monthly ?? $price;
        $price_daily = null;
    } elseif ($billing_cycle === 'daily') {
        $price_daily = $price_daily ?? $price;
        $price_monthly = null;
    } else {
        $price_monthly = $price_monthly ?? $price;
        $price_daily = $price_daily ?? $price;
    }
    $price = $billing_cycle === 'daily' ? (float)($price_daily ?? 0) : (float)($price_monthly ?? 0);
    $city = trim($_POST['city']);
    $area = trim($_POST['area']);
    $description = trim($_POST['description']);
    $status = $_POST['status'];

    $update_stmt = $conn->prepare("UPDATE rooms SET title=?, price=?, billing_cycle=?, price_monthly=?, price_daily=?, city=?, area=?, description=?, status=? WHERE id=? AND user_id=?");
    $update_stmt->bind_param("sdsddssssii", $title, $price, $billing_cycle, $price_monthly, $price_daily, $city, $area, $description, $status, $room_id, $user_id);
    
    if ($update_stmt->execute()) {
        $message = "Room updated successfully!";
        // Refresh data
        $room['title'] = $title;
        $room['price'] = $price;
        $room['billing_cycle'] = $billing_cycle;
        $room['price_monthly'] = $price_monthly;
        $room['price_daily'] = $price_daily;
        $room['city'] = $city;
        $room['area'] = $area;
        $room['description'] = $description;
        $room['status'] = $status;
    } else {
        $message = "Error updating room.";
    }
}

include_once("include/header.php");
?>

<header class="topbar">
    <h1>Edit Room</h1>
</header>

<?php if ($message): ?>
    <div class="alert" style="padding: 10px; background: #d1fae5; color: #065f46; margin-bottom: 20px; border-radius: 5px;"><?php echo $message; ?></div>
<?php endif; ?>

<form class="form-card" method="POST">
    <?php echo csrfField(); ?>
    <div class="grid">
        <div class="field">
            <label>Room Title</label>
            <input type="text" name="title" value="<?php echo htmlspecialchars($room['title']); ?>" required>
        </div>
        <div class="field">
            <label>Price (Rs)</label>
            <input type="number" name="price" value="<?php echo htmlspecialchars($room['price']); ?>" required>
        </div>
        <div class="field">
            <label>Billing Type</label>
            <select name="billing_cycle" id="billingCycle" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                <option value="monthly" <?php echo (($room['billing_cycle'] ?? 'monthly') === 'monthly') ? 'selected' : ''; ?>>Monthly Rental</option>
                <option value="daily" <?php echo (($room['billing_cycle'] ?? '') === 'daily') ? 'selected' : ''; ?>>Per Day (Hotel Style)</option>
                <option value="both" <?php echo (($room['billing_cycle'] ?? '') === 'both') ? 'selected' : ''; ?>>Both Monthly + Daily</option>
            </select>
        </div>
        <div class="field" id="monthlyPriceField">
            <label>Monthly Price (Rs)</label>
            <input type="number" name="price_monthly" value="<?php echo htmlspecialchars((string)($room['price_monthly'] ?? '')); ?>">
        </div>
        <div class="field" id="dailyPriceField">
            <label>Per Day Price (Rs)</label>
            <input type="number" name="price_daily" value="<?php echo htmlspecialchars((string)($room['price_daily'] ?? '')); ?>">
        </div>
        <div class="field">
            <label>City</label>
            <input type="text" name="city" value="<?php echo htmlspecialchars($room['city']); ?>" required>
        </div>
        <div class="field">
            <label>Area</label>
            <input type="text" name="area" value="<?php echo htmlspecialchars($room['area']); ?>" required>
        </div>
    </div>

    <div class="field">
        <label>Status</label>
        <select name="status" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
            <option value="Active" <?php if($room['status'] == 'Active') echo 'selected'; ?>>Active</option>
            <option value="Inactive" <?php if($room['status'] == 'Inactive') echo 'selected'; ?>>Inactive</option>
        </select>
    </div>

    <div class="field">
        <label>Description</label>
        <textarea name="description" rows="4"><?php echo htmlspecialchars($room['description']); ?></textarea>
    </div>

    <button class="submit-btn">Update Room</button>
</form>

<script>
(function () {
    const cycle = document.getElementById('billingCycle');
    const monthly = document.getElementById('monthlyPriceField');
    const daily = document.getElementById('dailyPriceField');
    const base = document.querySelector('input[name=\"price\"]');
    function syncView() {
        const v = cycle.value;
        monthly.style.display = (v === 'daily') ? 'none' : 'block';
        daily.style.display = (v === 'monthly') ? 'none' : 'block';
        base.placeholder = (v === 'daily') ? 'Per Day Base Price' : 'Monthly Base Price';
    }
    cycle.addEventListener('change', syncView);
    syncView();
})();
</script>
<?php
include_once("include/footer.php");
?>

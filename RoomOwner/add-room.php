<?php
session_start();
require_once '../db/config.php';
require_once '../include/security.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Room Owner') {
    header("Location: ../auth/login.php");
    exit();
}

$errors = [];
$success_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    requireCsrfPost();
    $title = trim($_POST['title']);
    $price = (float)$_POST['price'];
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
    $rent_type = $_POST['rent_type'];
    $user_id = $_SESSION['user_id'];

    // Image Upload Handling
    $image_paths = [];
    if (isset($_FILES['room_images'])) {
        $target_dir = "../assests/img/rooms_img/";
        $files = $_FILES['room_images'];
        for ($i = 0; $i < count($files['name']); $i++) {
            if ((int)$files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $single = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i],
            ];
            [$ok, $storedFile, $uploadErr] = secureImageUpload($single, $target_dir);
            if ($ok) {
                $image_paths[] = "assests/img/rooms_img/" . $storedFile;
            } else {
                $errors[] = $uploadErr;
            }
        }
    }
    
    $images_str = implode(',', $image_paths);

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO rooms (user_id, title, price, billing_cycle, price_monthly, price_daily, city, area, description, images, rent_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isdsddsssss", $user_id, $title, $price, $billing_cycle, $price_monthly, $price_daily, $city, $area, $description, $images_str, $rent_type);

        if ($stmt->execute()) {
            $success_message = "Room added successfully!";
        } else {
            $errors[] = "Error: " . $conn->error;
        }
        $stmt->close();
    }
}

include_once("include/header.php"); 
?>
    <header class="topbar">
      <h1>Add New Room</h1>
    </header>

    <?php if ($success_message): ?>
        <div class="alert alert-success" style="background: #d4edda; color: #155724; padding: 10px; margin-bottom: 20px; border-radius: 5px;">
            <?php echo $success_message; ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" style="background: #fee2e2; color: #991b1b; padding: 10px; margin-bottom: 20px; border-radius: 5px;">
            <?php foreach ($errors as $err): ?>
                <p><?php echo htmlspecialchars($err); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form class="form-card" method="POST" enctype="multipart/form-data">
      <?php echo csrfField(); ?>

      <div class="grid">
        <div class="field">
          <label>Room Title</label>
          <input type="text" name="title" placeholder="1 BHK Room" required>
        </div>

        <div class="field">
          <label>Price (Rs)</label>
          <input type="number" name="price" placeholder="8000" required>
        </div>

        <div class="field">
          <label>Billing Type</label>
          <select name="billing_cycle" id="billingCycle" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
              <option value="monthly">Monthly Rental</option>
              <option value="daily">Per Day (Hotel Style)</option>
              <option value="both">Both Monthly + Daily</option>
          </select>
        </div>

        <div class="field" id="monthlyPriceField">
          <label>Monthly Price (Rs)</label>
          <input type="number" name="price_monthly" placeholder="10000">
        </div>

        <div class="field" id="dailyPriceField" style="display:none;">
          <label>Per Day Price (Rs)</label>
          <input type="number" name="price_daily" placeholder="1200">
        </div>

        <div class="field">
          <label>Rent Type</label>
          <select name="rent_type" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
              <option value="Prepaid">Prepaid (Advance)</option>
              <option value="Postpaid">Postpaid (End of Month)</option>
          </select>
        </div>

        <div class="field">
          <label>City</label>
          <input type="text" name="city" placeholder="Delhi" required>
        </div>

        <div class="field">
          <label>Area</label>
          <input type="text" name="area" placeholder="Rohini" required>
        </div>
      </div>

      <div class="field">
        <label>Description</label>
        <textarea name="description" rows="4" placeholder="Room details, facilities, nearby places..."></textarea>
      </div>

      <div class="field">
        <label>Upload Photos</label>
        <div class="upload-box">
            <input type="file" name="room_images[]" multiple id="roomImages">
          <span>Click or drag images here</span>
        </div>
        <!-- Image Preview -->
     <div class="preview" id="imagePreview"></div>
      </div>

      <button class="submit-btn">Submit Room</button>

    </form>
  </main>

</div>
 <script src="../assests/js/add-room.js"></script>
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


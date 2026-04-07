<?php
session_start();
// Using the same DB config path as your RoomOwner/index.php
require_once '../db/config.php';
require_once '../include/security.php';

// Check if user is logged in and is a Room Owner
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Room Owner') {
    // Redirect to login page if not authenticated or not an owner
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success_message = '';

// --- Handle POST request (form submission) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    requireCsrfPost();
    // Sanitize and retrieve form data
    $phone_number = trim($_POST['phone_number']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state']);
    $pincode = trim($_POST['pincode']);
    $about_me = trim($_POST['about_me']);
    $current_image = $_POST['current_image'];
    $profile_image_path = $current_image; // Default to current image

    // --- Handle File Upload ---
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
        $target_dir = "../assests/img/profiles/";
        [$ok, $storedFile, $uploadErr] = secureImageUpload($_FILES['profile_image'], $target_dir);
        if ($ok) {
            $profile_image_path = "assests/img/profiles/" . $storedFile;
        } else {
            $errors[] = $uploadErr;
        }
    }

    // --- Update Database ---
    if (empty($errors)) {
        $stmt_check = $conn->prepare("SELECT id FROM profiles WHERE user_id = ?");
        $stmt_check->bind_param("i", $user_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE profiles SET phone_number = ?, address = ?, city = ?, state = ?, pincode = ?, about_me = ?, profile_image = ? WHERE user_id = ?");
            $stmt->bind_param("sssssssi", $phone_number, $address, $city, $state, $pincode, $about_me, $profile_image_path, $user_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO profiles (user_id, phone_number, address, city, state, pincode, about_me, profile_image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssssss", $user_id, $phone_number, $address, $city, $state, $pincode, $about_me, $profile_image_path);
        }

        if ($stmt->execute()) {
            $success_message = "Profile updated successfully!";
        } else {
            $errors[] = "Error updating profile: " . $stmt->error;
        }
        $stmt->close();
        $stmt_check->close();
    }
}

// --- Fetch current profile data to display in the form ---
$stmt_fetch = $conn->prepare(
    "SELECT u.name, u.email, p.phone_number, p.address, p.city, p.state, p.pincode, p.about_me, p.profile_image 
    FROM users u
    LEFT JOIN profiles p ON u.id = p.user_id
    WHERE u.id = ?"
);
$stmt_fetch->bind_param("i", $user_id);
$stmt_fetch->execute();
$profile = $stmt_fetch->get_result()->fetch_assoc();
$stmt_fetch->close();

include_once("include/header.php");
?>

<div class="page-header">
    <h1>Edit Your Profile</h1>
    <p>Keep your information up to date to build trust with buyers.</p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $error): echo "<p>$error</p>"; endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($success_message): ?>
    <div class="alert alert-success"><p><?php echo $success_message; ?></p></div>
<?php endif; ?>

<div class="form-container">
    <form method="POST" action="editprofile.php" enctype="multipart/form-data">
        <?php echo csrfField(); ?>
        <div class="form-grid">
            <div class="form-column">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" value="<?php echo htmlspecialchars($profile['name'] ?? ''); ?>" readonly>
                </div>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>" readonly>
                </div>
                <div class="form-group">
                    <label for="phone_number">Phone Number</label>
                    <input type="tel" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($profile['phone_number'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="address">Full Address</label>
                    <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($profile['address'] ?? ''); ?></textarea>
                </div>
            </div>
            <div class="form-column">
                <div class="form-group">
                    <label for="city">City</label>
                    <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($profile['city'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="state">State</label>
                    <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($profile['state'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="pincode">Pincode</label>
                    <input type="text" id="pincode" name="pincode" value="<?php echo htmlspecialchars($profile['pincode'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="profile_image">Profile Picture</label>
                    <?php $image_path = '../' . (!empty($profile['profile_image']) ? $profile['profile_image'] : 'assests/img/default-avatar.png'); ?>
                    <img src="<?php echo $image_path; ?>?v=<?php echo time(); ?>" alt="Profile Preview" class="profile-preview">
                    <input type="file" id="profile_image" name="profile_image">
                    <input type="hidden" name="current_image" value="<?php echo htmlspecialchars($profile['profile_image'] ?? ''); ?>">
                </div>
            </div>
        </div>
        <div class="form-group">
            <label for="about_me">About Me</label>
            <textarea id="about_me" name="about_me" rows="4"><?php echo htmlspecialchars($profile['about_me'] ?? ''); ?></textarea>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn-submit">Save Changes</button>
        </div>
    </form>
</div>

<?php
include_once("include/footer.php");
?>


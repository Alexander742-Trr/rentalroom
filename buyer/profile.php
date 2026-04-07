<?php
session_start();
require_once '../db/config.php';
require_once '../include/security.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Buyer') {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$message = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfPost();

    $phone = trim((string)($_POST['phone_number'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $current_image = trim((string)($_POST['current_image'] ?? ''));
    $profile_image_path = $current_image;

    if (isset($_FILES['profile_image']) && (int)$_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $target_dir = '../assests/img/profiles/';
        [$ok, $storedFile, $uploadErr] = secureImageUpload($_FILES['profile_image'], $target_dir, 5242880);
        if ($ok) {
            $profile_image_path = 'assests/img/profiles/' . $storedFile;
        } else {
            $errors[] = $uploadErr;
        }
    }

    if (empty($errors)) {
        $check_stmt = $conn->prepare('SELECT id FROM profiles WHERE user_id = ?');
        $check_stmt->bind_param('i', $user_id);
        $check_stmt->execute();
        $exists = $check_stmt->get_result()->num_rows > 0;
        $check_stmt->close();

        if ($exists) {
            $stmt = $conn->prepare('UPDATE profiles SET phone_number = ?, address = ?, profile_image = ? WHERE user_id = ?');
            $stmt->bind_param('sssi', $phone, $address, $profile_image_path, $user_id);
        } else {
            $stmt = $conn->prepare('INSERT INTO profiles (user_id, phone_number, address, profile_image) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('isss', $user_id, $phone, $address, $profile_image_path);
        }

        if ($stmt->execute()) {
            $message = 'Profile updated successfully!';
        } else {
            $errors[] = 'Failed to update profile.';
        }
        $stmt->close();
    }
}

$stmt_user = $conn->prepare('SELECT u.name, u.email, p.phone_number, p.address, p.profile_image FROM users u LEFT JOIN profiles p ON u.id = p.user_id WHERE u.id = ? LIMIT 1');
$stmt_user->bind_param('i', $user_id);
$stmt_user->execute();
$user = $stmt_user->get_result()->fetch_assoc();
$stmt_user->close();

$avatar = !empty($user['profile_image']) ? ('../' . $user['profile_image']) : '../assests/img/default-avatar.png';

include_once 'include/header.php';
?>

<div style="max-width: 680px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
    <h2 style="margin-bottom: 20px;">My Profile</h2>

    <?php if ($message): ?>
        <div style="background: #d1fae5; color: #065f46; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:5px;margin-bottom:20px;">
            <?php foreach ($errors as $e): ?>
                <div><?php echo htmlspecialchars($e); ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <?php echo csrfField(); ?>

        <div style="display:flex;align-items:center;gap:16px;margin-bottom:18px;">
            <img src="<?php echo htmlspecialchars($avatar); ?>" alt="Profile" style="width:72px;height:72px;border-radius:50%;object-fit:cover;border:1px solid #ddd;">
            <div style="flex:1;">
                <label style="display:block; margin-bottom:5px; font-weight:600;">Profile Photo</label>
                <input type="file" name="profile_image" accept=".jpg,.jpeg,.png,.webp" style="width:100%;">
                <input type="hidden" name="current_image" value="<?php echo htmlspecialchars((string)($user['profile_image'] ?? '')); ?>">
            </div>
        </div>

        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Full Name</label>
            <input type="text" value="<?php echo htmlspecialchars((string)$user['name']); ?>" readonly style="width: 100%; padding: 10px; background: #f3f4f6; border: 1px solid #ddd; border-radius: 5px;">
        </div>

        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Email</label>
            <input type="text" value="<?php echo htmlspecialchars((string)$user['email']); ?>" readonly style="width: 100%; padding: 10px; background: #f3f4f6; border: 1px solid #ddd; border-radius: 5px;">
        </div>

        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Phone Number</label>
            <input type="text" name="phone_number" value="<?php echo htmlspecialchars((string)($user['phone_number'] ?? '')); ?>" placeholder="Enter your phone number" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
        </div>

        <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Address</label>
            <textarea name="address" rows="3" placeholder="Enter your address" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;"><?php echo htmlspecialchars((string)($user['address'] ?? '')); ?></textarea>
        </div>

        <button type="submit" style="background: #2563eb; color: white; padding: 12px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px;">Update Profile</button>
    </form>
</div>

<?php include_once 'include/footer.php'; ?>

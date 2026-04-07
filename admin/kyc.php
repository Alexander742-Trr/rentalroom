<?php
session_start();
require_once '../db/config.php';
require_once '../include/security.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header('Location: ../auth/login.php');
    exit();
}
requirePermission('manage_users');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfPost();
    $id = (int)($_POST['id'] ?? 0);
    $status = (string)($_POST['status'] ?? 'Pending');
    $note = trim((string)($_POST['review_note'] ?? ''));

    if ($id > 0 && in_array($status, ['Approved', 'Rejected', 'Pending'], true)) {
        $adminId = (int)$_SESSION['user_id'];
        $stmt = $conn->prepare('UPDATE kyc_requests SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?');
        $stmt->bind_param('ssii', $status, $note, $adminId, $id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: kyc.php');
    exit();
}

$rows = $conn->query("SELECT k.*, u.name, u.email FROM kyc_requests k JOIN users u ON u.id = k.user_id ORDER BY k.created_at DESC");

include_once 'include/header.php';
?>

<div class="card mb-4">
  <div class="card-header"><h3 class="card-title">KYC Requests</h3></div>
  <div class="card-body p-0" style="overflow-x:auto;">
    <table class="table table-striped">
      <thead>
        <tr>
          <th>User</th>
          <th>Role</th>
          <th>KYC Level</th>
          <th>Doc Type</th>
          <th>Doc Number</th>
          <th>Status</th>
          <th>Submitted</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows && $rows->num_rows > 0): ?>
          <?php while ($r = $rows->fetch_assoc()): ?>
            <tr>
              <td><strong><?php echo htmlspecialchars($r['name']); ?></strong><br><small><?php echo htmlspecialchars($r['email']); ?></small></td>
              <td><?php echo htmlspecialchars($r['user_role']); ?></td>
              <td><?php echo htmlspecialchars($r['kyc_level']); ?></td>
              <td><?php echo htmlspecialchars($r['document_type']); ?></td>
              <td><?php echo htmlspecialchars($r['document_number']); ?></td>
              <td><?php echo htmlspecialchars($r['status']); ?></td>
              <td><?php echo htmlspecialchars($r['created_at']); ?></td>
              <td>
                <form method="POST" style="display:grid;gap:6px;min-width:180px;">
                  <?php echo csrfField(); ?>
                  <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                  <select name="status" class="form-select form-select-sm">
                    <option value="Pending" <?php echo $r['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="Approved" <?php echo $r['status'] === 'Approved' ? 'selected' : ''; ?>>Approve</option>
                    <option value="Rejected" <?php echo $r['status'] === 'Rejected' ? 'selected' : ''; ?>>Reject</option>
                  </select>
                  <input type="text" name="review_note" value="<?php echo htmlspecialchars((string)($r['review_note'] ?? '')); ?>" placeholder="Note" class="form-control form-control-sm">
                  <button class="btn btn-sm btn-primary" type="submit">Save</button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="8" class="text-center py-3">No KYC requests yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include_once 'include/footer.php'; ?>

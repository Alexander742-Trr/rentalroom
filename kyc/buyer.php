<?php
session_start();
require_once '../db/config.php';
require_once '../include/security.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'Buyer') {
    header('Location: ../auth/login.php');
    exit();
}

include_once '../buyer/include/header.php';
?>
<div style="max-width:900px;margin:20px auto;background:#fff;border-radius:10px;padding:20px;box-shadow:0 2px 10px rgba(0,0,0,.08);">
  <h2 style="margin-top:0;">Buyer KYC (Aadhaar)</h2>
  <p style="color:#555;margin-bottom:18px;">Aadhaar front/back + selfie upload karein. Verification ke baad booking flow fast ho jayega.</p>

  <div id="kycStatus" style="margin-bottom:16px;padding:12px;border-radius:8px;background:#f3f4f6;color:#111;">Loading KYC status...</div>

  <form id="buyerKycForm" enctype="multipart/form-data" style="display:grid;gap:12px;">
    <?php echo csrfField(); ?>
    <input type="hidden" name="document_type" value="Aadhaar Card">

    <label>Aadhaar Number
      <input type="text" name="document_number" maxlength="12" pattern="[0-9]{12}" required style="width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;">
    </label>

    <label>Aadhaar Front (jpg/png/webp/pdf)
      <input type="file" name="doc_front" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
    </label>

    <label>Aadhaar Back (optional)
      <input type="file" name="doc_back" accept=".jpg,.jpeg,.png,.webp,.pdf">
    </label>

    <label>Selfie (optional)
      <input type="file" name="selfie" accept=".jpg,.jpeg,.png,.webp">
    </label>

    <button type="submit" style="background:#111;color:#fff;border:none;padding:11px 16px;border-radius:8px;cursor:pointer;">Submit KYC</button>
  </form>
</div>

<script>
async function loadStatus() {
  const box = document.getElementById('kycStatus');
  try {
    const res = await fetch('../api/kyc/status.php', { cache: 'no-store' });
    const data = await res.json();
    if (!data.ok || !data.exists) {
      box.textContent = 'Status: Not submitted';
      return;
    }
    const d = data.data;
    box.innerHTML = 'Status: <strong>' + d.status + '</strong>' + (d.review_note ? (' | Note: ' + d.review_note) : '');
  } catch (e) {
    box.textContent = 'Status load failed';
  }
}

document.getElementById('buyerKycForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const btn = e.target.querySelector('button[type="submit"]');
  btn.disabled = true;
  btn.textContent = 'Submitting...';

  try {
    const res = await fetch('../api/kyc/submit.php', { method: 'POST', body: fd });
    const data = await res.json();
    alert(data.message || (data.ok ? 'KYC submitted' : 'Submission failed'));
    if (data.ok) {
      e.target.reset();
      loadStatus();
    }
  } catch (err) {
    alert('Submission failed. Please retry.');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Submit KYC';
  }
});

loadStatus();
</script>
<?php include_once '../buyer/include/footer.php'; ?>

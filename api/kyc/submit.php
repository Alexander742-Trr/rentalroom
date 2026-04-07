<?php
require_once __DIR__ . '/../bootstrap.php';

apiRequireMethod('POST');
apiRequireCsrf();
$userId = apiRequireLogin(['Buyer', 'Room Owner']);
$userRole = (string)($_SESSION['user_role'] ?? '');

$documentType = trim((string)($_POST['document_type'] ?? ''));
$documentNumber = strtoupper(trim((string)($_POST['document_number'] ?? '')));

if ($documentType === '' || $documentNumber === '') {
    apiRespond(['ok' => false, 'message' => 'Document type and number are required'], 422);
}

if ($userRole === 'Buyer') {
    if (!preg_match('/^[2-9][0-9]{11}$/', $documentNumber)) {
        apiRespond(['ok' => false, 'message' => 'Buyer Aadhaar must be 12 digits'], 422);
    }
}

$allowedImages = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'application/pdf' => 'pdf',
];

$targetDir = __DIR__ . '/../../storage/kyc';
$frontPath = null;
$backPath = null;
$selfiePath = null;
$businessPath = null;
$propertyPath = null;

if (empty($_FILES['doc_front'])) {
    apiRespond(['ok' => false, 'message' => 'Front document is required'], 422);
}
[$okFront, $frontFile, $frontErr] = secureDocumentUpload($_FILES['doc_front'], $targetDir, $allowedImages, 8388608);
if (!$okFront) {
    apiRespond(['ok' => false, 'message' => $frontErr], 422);
}
$frontPath = 'storage/kyc/' . $frontFile;

if (!empty($_FILES['doc_back']) && (int)$_FILES['doc_back']['error'] !== UPLOAD_ERR_NO_FILE) {
    [$okBack, $backFile, $backErr] = secureDocumentUpload($_FILES['doc_back'], $targetDir, $allowedImages, 8388608);
    if (!$okBack) {
        apiRespond(['ok' => false, 'message' => $backErr], 422);
    }
    $backPath = 'storage/kyc/' . $backFile;
}

if (!empty($_FILES['selfie']) && (int)$_FILES['selfie']['error'] !== UPLOAD_ERR_NO_FILE) {
    [$okSelfie, $selfieFile, $selfieErr] = secureDocumentUpload($_FILES['selfie'], $targetDir, [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ], 6291456);
    if (!$okSelfie) {
        apiRespond(['ok' => false, 'message' => $selfieErr], 422);
    }
    $selfiePath = 'storage/kyc/' . $selfieFile;
}

if ($userRole === 'Room Owner') {
    if (empty($_FILES['business_doc']) || (int)$_FILES['business_doc']['error'] === UPLOAD_ERR_NO_FILE) {
        apiRespond(['ok' => false, 'message' => 'Business proof is required for owner KYC'], 422);
    }
    [$okBiz, $bizFile, $bizErr] = secureDocumentUpload($_FILES['business_doc'], $targetDir, $allowedImages, 8388608);
    if (!$okBiz) {
        apiRespond(['ok' => false, 'message' => $bizErr], 422);
    }
    $businessPath = 'storage/kyc/' . $bizFile;

    if (!empty($_FILES['property_doc']) && (int)$_FILES['property_doc']['error'] !== UPLOAD_ERR_NO_FILE) {
        [$okProperty, $propertyFile, $propertyErr] = secureDocumentUpload($_FILES['property_doc'], $targetDir, $allowedImages, 8388608);
        if (!$okProperty) {
            apiRespond(['ok' => false, 'message' => $propertyErr], 422);
        }
        $propertyPath = 'storage/kyc/' . $propertyFile;
    }
}

$kycLevel = $userRole === 'Room Owner' ? 'Advanced' : 'Basic';

$stmt = $conn->prepare("INSERT INTO kyc_requests (user_id, user_role, kyc_level, document_type, document_number, front_document, back_document, selfie_document, business_document, property_document, status, review_note, reviewed_by, reviewed_at)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', NULL, NULL, NULL)
ON DUPLICATE KEY UPDATE
user_role = VALUES(user_role),
kyc_level = VALUES(kyc_level),
document_type = VALUES(document_type),
document_number = VALUES(document_number),
front_document = VALUES(front_document),
back_document = VALUES(back_document),
selfie_document = VALUES(selfie_document),
business_document = VALUES(business_document),
property_document = VALUES(property_document),
status = 'Pending',
review_note = NULL,
reviewed_by = NULL,
reviewed_at = NULL");
$stmt->bind_param(
    'isssssssss',
    $userId,
    $userRole,
    $kycLevel,
    $documentType,
    $documentNumber,
    $frontPath,
    $backPath,
    $selfiePath,
    $businessPath,
    $propertyPath
);
if (!$stmt->execute()) {
    $err = $stmt->error;
    $stmt->close();
    apiRespond(['ok' => false, 'message' => 'Failed to save KYC: ' . $err], 500);
}
$stmt->close();

apiRespond(['ok' => true, 'message' => 'KYC submitted successfully.']);
?>

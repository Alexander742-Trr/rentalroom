<?php
session_start();
require_once '../db/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$action = $_POST['action'] ?? '';
$table = $_POST['table'] ?? '';
$pk_col = $_POST['pk_col'] ?? '';
$pk_val = $_POST['pk_val'] ?? '';

// Helper to log query
function logQuery($sql, $status = 'Success') {
    if (!isset($_SESSION['query_history'])) $_SESSION['query_history'] = [];
    array_unshift($_SESSION['query_history'], ['sql' => $sql, 'time' => date('H:i:s'), 'status' => $status]);
    if (count($_SESSION['query_history']) > 10) array_pop($_SESSION['query_history']);
}

if ($action === 'update' || $action === 'delete') {
    if (!$table || !$pk_col || !$pk_val) {
        echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
        exit();
    }
}

if ($action === 'update') {
    $col = $_POST['col'];
    $val = $_POST['val'];
    
    $sql = "UPDATE `$table` SET `$col` = ? WHERE `$pk_col` = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $val, $pk_val);
    
    if ($stmt->execute()) {
        logQuery("UPDATE `$table` SET `$col` = '$val' WHERE `$pk_col` = '$pk_val'");
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error]);
    }
} elseif ($action === 'delete') {
    $sql = "DELETE FROM `$table` WHERE `$pk_col` = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $pk_val);
    $stmt->execute();
    logQuery("DELETE FROM `$table` WHERE `$pk_col` = '$pk_val'");
    echo json_encode(['status' => 'success']);
} elseif ($action === 'insert') {
    $data = $_POST['data'] ?? [];
    if (empty($data) || empty($table)) {
        echo json_encode(['status' => 'error', 'message' => 'No data provided']);
        exit();
    }

    $cols = [];
    $vals = [];
    $types = "";
    $params = [];

    foreach ($data as $col => $val) {
        // Skip empty values for auto_increment fields usually, but here we just take what's given
        // If user leaves it empty, we treat as NULL if possible or empty string
        if ($val === '' && $col === 'id') continue; // Simple heuristic for ID
        
        $cols[] = "`$col`";
        $vals[] = "?";
        $types .= "s";
        $params[] = $val;
    }

    $sql = "INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        logQuery("INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (...)");
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error]);
    }
} elseif ($action === 'create_table') {
    $sql = $_POST['sql'] ?? '';
    if (empty($sql)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid SQL']);
        exit();
    }
    if ($conn->query($sql)) {
        logQuery($sql);
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error]);
    }
} elseif ($action === 'truncate') {
    if (empty($table)) {
        echo json_encode(['status' => 'error', 'message' => 'Table name required']);
        exit();
    }
    if ($conn->query("TRUNCATE TABLE `$table`")) {
        logQuery("TRUNCATE TABLE `$table`");
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error]);
    }
} elseif ($action === 'optimize_db') {
    $tables = [];
    $res = $conn->query("SHOW TABLES");
    while ($row = $res->fetch_row()) {
        $tables[] = "`" . $row[0] . "`";
    }
    
    if (!empty($tables)) {
        $tables_str = implode(',', $tables);
        // OPTIMIZE TABLE supports multiple tables in one statement
        if ($conn->query("OPTIMIZE TABLE $tables_str")) {
            logQuery("OPTIMIZE TABLE $tables_str");
            echo json_encode(['status' => 'success', 'message' => 'Database optimized successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => $conn->error]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'No tables found.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
}
?>
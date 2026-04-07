<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    die("Access Denied");
}

$type = $_GET['type'] ?? 'earnings';
$month = $_GET['month'] ?? date('n');
$year = $_GET['year'] ?? date('Y');
$monthName = date('F', mktime(0, 0, 0, $month, 1));

// Fetch Data
if ($type == 'earnings') {
    $title = "Monthly Earnings Report";
    $sql = "SELECT b.id, r.title, u.name as payer, b.created_at, r.price 
            FROM bookings b 
            JOIN rooms r ON b.room_id = r.id 
            JOIN users u ON b.user_id = u.id 
            WHERE b.payment_status = 'Paid' 
            AND MONTH(b.created_at) = ? AND YEAR(b.created_at) = ?
            ORDER BY b.created_at DESC";
} else {
    $title = "Monthly Bookings Report";
    $sql = "SELECT b.id, r.title, u.name as tenant, b.created_at, b.status 
            FROM bookings b 
            JOIN rooms r ON b.room_id = r.id 
            JOIN users u ON b.user_id = u.id 
            WHERE MONTH(b.created_at) = ? AND YEAR(b.created_at) = ?
            ORDER BY b.created_at DESC";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $month, $year);
$stmt->execute();
$result = $stmt->get_result();

$total_amount = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $title; ?></title>
    <style>
        body { font-family: sans-serif; padding: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f4f4f4; }
        .header { text-align: center; margin-bottom: 30px; }
        .total { text-align: right; font-size: 18px; font-weight: bold; margin-top: 20px; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="header">
        <h2>Roomify - <?php echo $title; ?></h2>
        <p>Period: <?php echo "$monthName $year"; ?></p>
        <p>Generated on: <?php echo date('d M Y H:i'); ?></p>
    </div>

    <button onclick="window.print()" class="no-print" style="padding: 10px 20px; cursor: pointer; margin-bottom: 20px;">Download / Print PDF</button>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Room</th>
                <th><?php echo ($type == 'earnings') ? 'Payer' : 'Tenant'; ?></th>
                <th>Date</th>
                <?php if ($type == 'earnings'): ?>
                    <th>Amount (₹)</th>
                <?php else: ?>
                    <th>Status</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['title']); ?></td>
                        <td><?php echo htmlspecialchars($type == 'earnings' ? $row['payer'] : $row['tenant']); ?></td>
                        <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                        <?php if ($type == 'earnings'): 
                            $total_amount += $row['price']; ?>
                            <td>₹<?php echo number_format($row['price']); ?></td>
                        <?php else: ?>
                            <td><?php echo $row['status']; ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5" style="text-align:center;">No records found for this period.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($type == 'earnings'): ?>
        <div class="total">Total Earnings: ₹<?php echo number_format($total_amount); ?></div>
    <?php endif; ?>

    <script>
        // Auto print when opened
        window.onload = function() { window.print(); }
    </script>
</body>
</html>
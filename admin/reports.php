<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

// --- Chart Data Logic ---
$current_year = date('Y');
$months = [];
$revenue_data = [];
$booking_data = [];

for ($m = 1; $m <= 12; $m++) {
    $months[] = date('M', mktime(0, 0, 0, $m, 1));
    
    // Revenue
    $sql_rev = "SELECT SUM(r.price) as total FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE b.payment_status = 'Paid' AND MONTH(b.created_at) = $m AND YEAR(b.created_at) = $current_year";
    $revenue_data[] = $conn->query($sql_rev)->fetch_assoc()['total'] ?? 0;
    
    // Bookings
    $sql_book = "SELECT COUNT(*) as count FROM bookings WHERE MONTH(created_at) = $m AND YEAR(created_at) = $current_year";
    $booking_data[] = $conn->query($sql_book)->fetch_assoc()['count'];
}

// --- Export to CSV Logic ---
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="report_data_' . $current_year . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Month', 'Revenue', 'Bookings']);
    for ($i = 0; $i < 12; $i++) {
        fputcsv($output, [$months[$i], $revenue_data[$i], $booking_data[$i]]);
    }
    fclose($output);
    exit();
}

include_once("include/header.php");
?>

<div class="card card-primary card-outline mb-4">
    <div class="card-header">
        <h3 class="card-title">Generate Reports</h3>
        <div class="card-tools">
            <a href="?export=csv" class="btn btn-sm btn-success"><i class="bi bi-file-earmark-spreadsheet"></i> Export CSV</a>
        </div>
    </div>
    <div class="card-body">
        <p>Select a month and year to download the monthly report.</p>
        
        <form action="report-print.php" method="GET" target="_blank">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Report Type</label>
                    <select name="type" class="form-select">
                        <option value="earnings">Monthly Earnings</option>
                        <option value="bookings">Monthly Bookings</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Month</label>
                    <select name="month" class="form-select">
                        <?php for($m=1; $m<=12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php if($m == date('n')) echo 'selected'; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Year</label>
                    <select name="year" class="form-select">
                        <?php for($y=date('Y'); $y>=2023; $y--): ?>
                            <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-success"><i class="bi bi-file-earmark-pdf"></i> Generate & Print Report</button>
        </form>
    </div>
</div>

<!-- Charts Row -->
<div class="row">
    <div class="col-md-6">
        <div class="card card-success card-outline mb-4">
            <div class="card-header"><h3 class="card-title">Monthly Revenue (<?php echo $current_year; ?>)</h3></div>
            <div class="card-body"><div id="revenue-chart-report"></div></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-info card-outline mb-4">
            <div class="card-header"><h3 class="card-title">Monthly Bookings (<?php echo $current_year; ?>)</h3></div>
            <div class="card-body"><div id="bookings-chart-report"></div></div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const months = <?php echo json_encode($months); ?>;
        const revenueData = <?php echo json_encode($revenue_data); ?>;
        const bookingData = <?php echo json_encode($booking_data); ?>;

        const revOptions = { series: [{ name: 'Revenue', data: revenueData }], chart: { type: 'bar', height: 300 }, colors: ['#198754'], xaxis: { categories: months } };
        new ApexCharts(document.querySelector("#revenue-chart-report"), revOptions).render();

        const bookOptions = { series: [{ name: 'Bookings', data: bookingData }], chart: { type: 'line', height: 300 }, colors: ['#0dcaf0'], xaxis: { categories: months } };
        new ApexCharts(document.querySelector("#bookings-chart-report"), bookOptions).render();
    });
</script>

<?php include_once("include/footer.php"); ?>

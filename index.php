<?php
session_start();
require_once 'db/config.php';
require_once 'include/room_pricing.php';

// Define BASE_URL for correct asset paths
if (!defined('BASE_URL')) {
    $document_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
    $script_dir = str_replace('\\', '/', __DIR__);
    $base_url = str_replace($document_root, '', $script_dir);
    define('BASE_URL', $base_url);
}

include(__DIR__ . '/include/header.php');

$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM rooms WHERE status = 'Active'";
$params = [];
$types = '';

if (!empty($search)) {
    $sql .= ' AND (title LIKE ? OR city LIKE ? OR area LIKE ?)';
    $search_term = '%' . trim($search) . '%';
    $params = [$search_term, $search_term, $search_term];
    $types = 'sss';
}

$count_sql = "SELECT COUNT(*) AS c FROM rooms WHERE status = 'Active'";
if (!empty($search)) {
    $count_sql .= ' AND (title LIKE ? OR city LIKE ? OR area LIKE ?)';
}
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_active = (int)($count_stmt->get_result()->fetch_assoc()['c'] ?? 0);
$count_stmt->close();

$limit = 9;
$offset = 0;
if ($total_active > $limit) {
    $offset = random_int(0, $total_active - $limit);
}

$sql .= ' ORDER BY created_at DESC LIMIT ? OFFSET ?';
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>

<section class="hero">
    <h1>Find Your Perfect Room</h1>
    <p>Search rooms by location, price & comfort</p>

    <form class="search-box" method="GET" action="index.php">
        <input type="text" name="search" placeholder="Enter city, area, or title" value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit">Search</button>
    </form>
</section>

<section class="rooms">
    <h2><?php echo !empty($search) ? 'Search Results' : 'Available Rooms'; ?></h2>
    <div class="room-grid">

        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <?php
                $images = explode(',', $row['images']);
                $first_image = !empty($images[0]) ? $images[0] : 'assests/img/default-room.jpg';
                $pricing = roomPricingMeta($row);
                ?>
                <div class="room-card">
                    <img src="<?php echo BASE_URL . '/' . htmlspecialchars($first_image); ?>" alt="<?php echo htmlspecialchars($row['title']); ?>">
                    <div class="room-info">
                        <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                        <p><?php echo htmlspecialchars($row['city']); ?>, <?php echo htmlspecialchars($row['area']); ?></p>
                        <span class="price">Rs <?php echo number_format($pricing['primary_value']); ?> <?php echo $pricing['primary_suffix']; ?></span>
                        <a href="room-details.php?id=<?php echo $row['id']; ?>" class="view-btn" style="text-decoration: none; text-align: center; display: block;">View Details</a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="grid-column: 1 / -1; text-align: center; padding: 40px;">No rooms found matching your criteria.</p>
        <?php endif; ?>

    </div>
</section>
<?php
include(__DIR__ . '/include/footer.php');
?>

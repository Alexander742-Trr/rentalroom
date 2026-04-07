<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Buyer') {
    header("Location: ../auth/login.php");
    exit();
}

$limit = 12;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

$location = trim($_GET['location'] ?? '');
$lat = isset($_GET['lat']) && $_GET['lat'] !== '' ? (float)$_GET['lat'] : null;
$lng = isset($_GET['lng']) && $_GET['lng'] !== '' ? (float)$_GET['lng'] : null;
$min_price = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : null;
$max_price = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : null;

if ($location !== '') {
    $_SESSION['preferred_location'] = $location;
}

$where_clauses = ["status = 'Active'"];
$params = [];
$types = "";

if ($location !== '') {
    $where_clauses[] = "(city LIKE ? OR area LIKE ?)";
    $loc = "%" . $location . "%";
    $params[] = $loc;
    $params[] = $loc;
    $types .= "ss";
}

if ($min_price !== null) {
    $where_clauses[] = "price >= ?";
    $params[] = $min_price;
    $types .= "d";
}

if ($max_price !== null) {
    $where_clauses[] = "price <= ?";
    $params[] = $max_price;
    $types .= "d";
}

$count_sql = "SELECT COUNT(*) as total FROM rooms WHERE " . implode(" AND ", $where_clauses);
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_rows = (int)($count_stmt->get_result()->fetch_assoc()['total'] ?? 0);
$total_pages = max(1, (int)ceil($total_rows / $limit));

$has_filters = ($location !== '' || $min_price !== null || $max_price !== null);

if ($has_filters) {
    $offset = ($page - 1) * $limit;
} else {
    $max_offset = max(0, $total_rows - $limit);
    if (!isset($_SESSION['room_random_base']) || isset($_GET['refresh'])) {
        $_SESSION['room_random_base'] = $max_offset > 0 ? random_int(0, $max_offset) : 0;
    }
    $base = (int)$_SESSION['room_random_base'];
    $offset = min($max_offset, max(0, $base + (($page - 1) * $limit)));
}

$order_by = " ORDER BY created_at DESC ";
if ($lat !== null && $lng !== null) {
    $order_by = " ORDER BY (ABS(latitude - ?) + ABS(longitude - ?)) ASC, created_at DESC ";
}
$sql = "SELECT * FROM rooms WHERE " . implode(" AND ", $where_clauses) . $order_by . " LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$main_params = $params;
$main_types = $types;
if ($lat !== null && $lng !== null) {
    $main_params[] = $lat;
    $main_params[] = $lng;
    $main_types .= "dd";
}
$main_params[] = $limit;
$main_params[] = $offset;
$main_types .= "ii";
$stmt->bind_param($main_types, ...$main_params);
$stmt->execute();
$result = $stmt->get_result();

include_once("include/header.php");
?>

<div class="container" style="max-width: 1200px; margin: 40px auto; padding: 0 20px;">
    <h2 style="margin-bottom: 20px;">Search Rooms</h2>

    <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 30px;">
        <form method="GET" action="search.php" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
            <div style="flex: 2; min-width: 220px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Location</label>
                <input id="locationInput" type="text" name="location" value="<?php echo htmlspecialchars($location); ?>" placeholder="City or Area" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                <input id="latInput" type="hidden" name="lat" value="<?php echo htmlspecialchars($_GET['lat'] ?? ''); ?>">
                <input id="lngInput" type="hidden" name="lng" value="<?php echo htmlspecialchars($_GET['lng'] ?? ''); ?>">
            </div>
            <div style="flex: 1; min-width: 120px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Min Price</label>
                <input type="number" name="min_price" value="<?php echo htmlspecialchars($_GET['min_price'] ?? ''); ?>" placeholder="Min" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
            </div>
            <div style="flex: 1; min-width: 120px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Max Price</label>
                <input type="number" name="max_price" value="<?php echo htmlspecialchars($_GET['max_price'] ?? ''); ?>" placeholder="Max" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
            </div>
            <button type="submit" class="btn" style="padding: 10px 25px; height: 42px;">Search</button>
            <button type="button" id="detectLocationBtn" class="btn" style="padding: 10px 20px; height: 42px; background: #0ea5e9; border: 1px solid #0ea5e9; color:#fff; border-radius:6px; cursor:pointer;">Use My Location</button>
           
        </form>
        <p id="locationStatus" style="margin-top: 10px; font-size: 13px; color: #666;"></p>
    </div>

    <div style="margin-bottom: 12px; color: #374151; font-size: 14px;">
        Showing <?php echo $result->num_rows; ?> rooms out of <?php echo $total_rows; ?>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px;">
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <?php
                    $images = explode(',', $row['images']);
                    $first_image = !empty($images[0]) ? '../' . $images[0] : '../assests/img/default-room.jpg';
                ?>
                <div style="background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.08); transition: transform 0.2s;">
                    <img src="<?php echo $first_image; ?>" alt="Room" style="width: 100%; height: 200px; object-fit: cover;">
                    <div style="padding: 15px;">
                        <h3 style="margin: 0 0 5px; font-size: 18px;"><?php echo htmlspecialchars($row['title']); ?></h3>
                        <p style="color: #666; font-size: 14px; margin-bottom: 10px;">
                            <?php echo htmlspecialchars($row['city']) . ', ' . htmlspecialchars($row['area']); ?>
                        </p>
                        <div style="display: flex; justify-content: space-between; align-items: center; gap:8px;">
                            <span style="color: #2563eb; font-weight: bold; font-size: 16px;">Rs<?php echo number_format($row['price']); ?>/mo</span>
                            <a href="../room-details.php?id=<?php echo $row['id']; ?>" style="background: #111; color: white; padding: 8px 12px; text-decoration: none; border-radius: 5px; font-size: 13px;">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 40px; color: #666;">
                <h3>No rooms found matching your criteria.</h3>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($total_pages > 1): ?>
        <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top: 25px;">
            <?php
            $query = $_GET;
            for ($i = 1; $i <= $total_pages; $i++):
                $query['page'] = $i;
                $is_active = ($i === $page);
            ?>
                <a href="?<?php echo htmlspecialchars(http_build_query($query)); ?>" style="padding:8px 12px; border-radius:6px; text-decoration:none; border:1px solid #d1d5db; <?php echo $is_active ? 'background:#111827;color:#fff;border-color:#111827;' : 'color:#111827;'; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<script>
(function() {
    var btn = document.getElementById('detectLocationBtn');
    var input = document.getElementById('locationInput');
    var latInput = document.getElementById('latInput');
    var lngInput = document.getElementById('lngInput');
    var status = document.getElementById('locationStatus');
    if (!btn || !input || !status) return;

    btn.addEventListener('click', function() {
        if (!navigator.geolocation) {
            status.textContent = 'Geolocation is not supported in this browser.';
            return;
        }
        status.textContent = 'Detecting your location...';
        navigator.geolocation.getCurrentPosition(function(pos) {
            var lat = pos.coords.latitude;
            var lon = pos.coords.longitude;
            fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lon))
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    var addr = data.address || {};
                    var city = addr.city || addr.town || addr.village || addr.state_district || '';
                    if (city) {
                        input.value = city;
                        latInput.value = lat;
                        lngInput.value = lon;
                        status.textContent = 'Location detected: ' + city + '. Click Search to apply.';
                    } else {
                        status.textContent = 'Location detected but city not found. You can type manually.';
                    }
                })
                .catch(function() {
                    status.textContent = 'Unable to fetch city from coordinates.';
                });
        }, function() {
            status.textContent = 'Location permission denied or unavailable.';
        }, { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 });
    });
})();
</script>

<?php include_once("include/footer.php"); ?>


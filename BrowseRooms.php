<?php
session_start();
require_once __DIR__ . '/db/config.php';

// Define BASE_URL if not already defined, so header links work correctly.
if (!defined('BASE_URL')) {
    $document_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
    $script_dir = str_replace('\\', '/', __DIR__);
    $base_url = str_replace($document_root, '', $script_dir);
    define("BASE_URL", $base_url);
}

include(__DIR__ . "/include/header.php");

// --- Pagination & Sorting ---
$sort = $_GET['sort'] ?? 'latest';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 9; // Rooms per page
$offset = ($page - 1) * $limit;

// --- Search Logic ---
$where_clauses = ["status = 'Active'"];
$params = [];
$types = "";

// Filter by City
if (!empty($_GET['city'])) {
    $where_clauses[] = "city LIKE ?";
    $params[] = "%" . trim($_GET['city']) . "%";
    $types .= "s";
}

// Filter by Area
if (!empty($_GET['area'])) {
    $where_clauses[] = "area LIKE ?";
    $params[] = "%" . trim($_GET['area']) . "%";
    $types .= "s";
}

// Filter by Price (Money)
if (!empty($_GET['min_price'])) {
    $where_clauses[] = "price >= ?";
    $params[] = $_GET['min_price'];
    $types .= "d";
}
if (!empty($_GET['max_price'])) {
    $where_clauses[] = "price <= ?";
    $params[] = $_GET['max_price'];
    $types .= "d";
}

// --- Count total results for pagination ---
$count_sql = "SELECT COUNT(*) as total FROM rooms WHERE " . implode(" AND ", $where_clauses);
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_rows = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// --- Sorting Logic ---
$order_by = "ORDER BY ";
switch ($sort) {
    case 'price_asc':
        $order_by .= "price ASC";
        break;
    case 'price_desc':
        $order_by .= "price DESC";
        break;
    case 'views_desc':
        $order_by .= "views DESC";
        break;
    default: // 'latest'
        $order_by .= "created_at DESC";
        break;
}

// --- Execute Main Query with Pagination and Sorting ---
$sql = "SELECT * FROM rooms WHERE " . implode(" AND ", $where_clauses) . " $order_by LIMIT ? OFFSET ?";

// Add limit and offset to params
$params[] = $limit;
$types .= 'i';
$params[] = $offset;
$types .= 'i';

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?> 

<style>
    /* ===== BROWSE PAGE CSS ===== */
    .browse-container {
        padding: 40px 20px;
        max-width: 1200px;
        margin: 0 auto;
    }

    /* Filter Section */
    .filter-box {
        background: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        margin-bottom: 40px;
        animation: slideDown 0.5s ease-out;
    }

    .filter-form {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        align-items: flex-end;
    }

    .input-group {
        flex: 1;
        min-width: 150px;
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .input-group label {
        font-size: 13px;
        font-weight: 600;
        color: #555;
    }

    .input-group input, .input-group select {
        padding: 12px;
        border: 1px solid #eee;
        border-radius: 8px;
        font-size: 14px;
        background: #f9f9f9;
        transition: border 0.3s;
    }

    .input-group input:focus {
        border-color: #2563eb;
        outline: none;
    }

    .search-btn {
        padding: 12px 25px;
        background: #2563eb;
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        transition: background 0.3s;
        height: 45px;
    }

    .search-btn:hover {
        background: #1d4ed8;
    }

    /* Room Grid */
    .room-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 30px;
    }

    .room-card {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        transition: transform 0.3s, box-shadow 0.3s;
        animation: fadeIn 0.6s ease-in-out;
        display: flex;
        flex-direction: column;
    }

    .room-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.1);
    }

    /* Image Handling */
    .img-wrapper {
        width: 100%;
        height: 220px;
        background-color: #e0e0e0; /* Placeholder color while loading */
        position: relative;
        overflow: hidden;
    }

    .img-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s;
    }

    .room-card:hover .img-wrapper img {
        transform: scale(1.05);
    }

    .room-details {
        padding: 20px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }

    .room-title {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 8px;
        color: #333;
    }

    .room-location {
        font-size: 14px;
        color: #666;
        margin-bottom: 15px;
    }

    .room-footer {
        margin-top: auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-top: 1px solid #f0f0f0;
        padding-top: 15px;
    }

    .price-tag {
        color: #2563eb;
        font-weight: 700;
        font-size: 18px;
    }

    .view-btn {
        padding: 8px 16px;
        background: #111;
        color: white;
        text-decoration: none;
        border-radius: 6px;
        font-size: 13px;
        transition: background 0.3s;
    }

    .view-btn:hover {
        background: #333;
    }

    /* Animations */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @keyframes slideDown {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Pagination Styles */
    .pagination {
        margin-top: 40px;
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 10px;
        font-size: 16px;
    }
    .pagination a, .pagination span {
        padding: 8px 12px;
        text-decoration: none;
        border: 1px solid #ddd;
        border-radius: 5px;
        color: #2563eb;
        transition: background 0.2s;
    }
    .pagination a:hover {
        background: #f0f2f5;
    }
    .pagination .current-page {
        background: #2563eb;
        color: white;
        border-color: #2563eb;
        font-weight: bold;
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
        .filter-form {
            flex-direction: column;
            align-items: stretch;
        }
        .input-group {
            width: 100%;
        }
        .search-btn {
            width: 100%;
        }
    }
</style>

<!-- ================= HERO SECTION ================= -->
<section class="hero">
    <h1>Find Your Perfect Room</h1>
    <p>Search rooms by location, price & comfort</p>
</section>

<!-- ================= ROOM LIST ================= -->
<section class="browse-container">
    
    <!-- Filter Form -->
    <div class="filter-box">
        <form method="GET" action="BrowseRooms.php" class="filter-form">
            
            <div class="input-group">
                <label>City</label>
                <input type="text" name="city" placeholder="e.g. New Delhi" value="<?php echo htmlspecialchars($_GET['city'] ?? ''); ?>">
            </div>

            <div class="input-group">
                <label>Area</label>
                <input type="text" name="area" placeholder="e.g. Rohini" value="<?php echo htmlspecialchars($_GET['area'] ?? ''); ?>">
            </div>

            <div class="input-group">
                <label>Min Price (₹)</label>
                <input type="number" name="min_price" placeholder="Min" value="<?php echo htmlspecialchars($_GET['min_price'] ?? ''); ?>">
            </div>

            <div class="input-group">
                <label>Max Price (₹)</label>
                <input type="number" name="max_price" placeholder="Max" value="<?php echo htmlspecialchars($_GET['max_price'] ?? ''); ?>">
            </div>

            <div class="input-group">
                <label>Sort By</label>
                <select name="sort" onchange="this.form.submit()">
                    <option value="latest" <?php if ($sort == 'latest') echo 'selected'; ?>>Latest</option>
                    <option value="price_asc" <?php if ($sort == 'price_asc') echo 'selected'; ?>>Price: Low to High</option>
                    <option value="price_desc" <?php if ($sort == 'price_desc') echo 'selected'; ?>>Price: High to Low</option>
                    <option value="views_desc" <?php if ($sort == 'views_desc') echo 'selected'; ?>>Most Viewed</option>
                </select>
            </div>

            <button type="submit" class="search-btn">Search Rooms</button>
        </form>
    </div>

    <h2 style="margin-bottom: 20px;">Available Rooms</h2>
    
    <div class="room-grid">
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <?php 
                    $images = explode(',', $row['images']);
                    // Use first image or default
                    $first_image = !empty($images[0]) ? $images[0] : 'assests/img/default-room.jpg';
                ?>
                <div class="room-card">
                    <div class="img-wrapper">
                        <img src="<?php echo BASE_URL . '/' . $first_image; ?>" alt="Room Image" loading="lazy">
                    </div>
                    <div class="room-details">
                        <div class="room-title"><?php echo htmlspecialchars($row['title']); ?></div>
                        <div class="room-location">
                            📍 <?php echo htmlspecialchars($row['city']) . ', ' . htmlspecialchars($row['area']); ?>
                        </div>
                        <div class="room-footer">
                            <span class="price-tag">₹<?php echo number_format($row['price']); ?></span>
                            <a href="room-details.php?id=<?php echo $row['id']; ?>" class="view-btn">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 50px; color: #666;">
                <h3>No rooms found matching your criteria.</h3>
                <p>Try adjusting your filters to see more results.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Pagination Links -->
    <div class="pagination">
        <?php
        $query_params = $_GET;
        if ($total_pages > 1) {
            // Previous button
            if ($page > 1) {
                $query_params['page'] = $page - 1;
                echo '<a href="?' . http_build_query($query_params) . '">&laquo; Prev</a>';
            }

            // Page numbers
            for ($i = 1; $i <= $total_pages; $i++) {
                $query_params['page'] = $i;
                if ($i == $page) {
                    echo '<span class="current-page">' . $i . '</span>';
                } else {
                    echo '<a href="?' . http_build_query($query_params) . '">' . $i . '</a>';
                }
            }

            // Next button
            if ($page < $total_pages) {
                $query_params['page'] = $page + 1;
                echo '<a href="?' . http_build_query($query_params) . '">Next &raquo;</a>';
            }
        }
        ?>
    </div>
</section>

<?php
include(__DIR__ . "/include/footer.php");
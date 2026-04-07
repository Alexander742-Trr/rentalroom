<?php
session_start();
require_once 'db/config.php';
include_once 'include/header.php';

$posts = $conn->query("SELECT b.*, u.name as author_name FROM blog_posts b LEFT JOIN users u ON b.author_id = u.id WHERE b.status = 'Published' ORDER BY COALESCE(b.published_at, b.created_at) DESC LIMIT 30");
?>
<div style="max-width:1100px;margin:40px auto;padding:0 20px;">
    <h1 style="margin-bottom:20px;">Room Rental Blog</h1>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;">
        <?php if ($posts && $posts->num_rows > 0): ?>
            <?php while($row = $posts->fetch_assoc()): ?>
                <article style="background:#fff;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,.08);padding:18px;">
                    <h3 style="margin-top:0;"><?php echo htmlspecialchars($row['title']); ?></h3>
                    <p style="font-size:13px;color:#6b7280;">By <?php echo htmlspecialchars($row['author_name'] ?? 'Admin'); ?> on <?php echo date('d M Y', strtotime($row['published_at'] ?? $row['created_at'])); ?></p>
                    <p style="color:#374151;"><?php echo nl2br(htmlspecialchars($row['excerpt'] ?: substr($row['content'], 0, 150) . '...')); ?></p>
                    <details>
                        <summary style="cursor:pointer;color:#2563eb;">Read more</summary>
                        <div style="margin-top:10px;white-space:pre-wrap;color:#111827;"><?php echo htmlspecialchars($row['content']); ?></div>
                    </details>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No blog posts published yet.</p>
        <?php endif; ?>
    </div>
</div>
<?php include_once 'include/footer.php'; ?>

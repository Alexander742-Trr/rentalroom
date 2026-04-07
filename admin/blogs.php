<?php
session_start();
require_once '../db/config.php';
require_once '../include/security.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

$errors = [];
$success = '';

function slugifyTitle(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    return trim($text, '-') ?: 'post';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfPost();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $excerpt = trim($_POST['excerpt'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $status = ($_POST['status'] ?? 'Draft') === 'Published' ? 'Published' : 'Draft';

        if ($title === '' || $content === '') {
            $errors[] = "Title and content are required.";
        } else {
            $baseSlug = slugifyTitle($title);
            $slug = $baseSlug;
            $i = 1;
            while (true) {
                $check = $conn->prepare("SELECT id FROM blog_posts WHERE slug = ?");
                $check->bind_param("s", $slug);
                $check->execute();
                $exists = $check->get_result()->num_rows > 0;
                $check->close();
                if (!$exists) break;
                $slug = $baseSlug . '-' . $i++;
            }
            $author_id = (int)$_SESSION['user_id'];
            $published_at = ($status === 'Published') ? date('Y-m-d H:i:s') : null;
            $stmt = $conn->prepare("INSERT INTO blog_posts (title, slug, excerpt, content, status, author_id, published_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssis", $title, $slug, $excerpt, $content, $status, $author_id, $published_at);
            if ($stmt->execute()) $success = "Blog created.";
            else $errors[] = "Failed to create blog.";
            $stmt->close();
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM blog_posts WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            $success = "Blog deleted.";
        }
    }
}

$posts = $conn->query("SELECT b.*, u.name as author_name FROM blog_posts b LEFT JOIN users u ON b.author_id = u.id ORDER BY b.created_at DESC");
include_once("include/header.php");
?>
<div class="card mb-4">
    <div class="card-header"><h3 class="card-title">Blog Management</h3></div>
    <div class="card-body">
        <?php if (!empty($errors)): ?><div class="alert alert-danger"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <form method="POST" style="margin-bottom:20px;">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="create">
            <div class="mb-2"><input class="form-control" name="title" placeholder="Blog title" required></div>
            <div class="mb-2"><textarea class="form-control" name="excerpt" rows="2" placeholder="Short excerpt"></textarea></div>
            <div class="mb-2"><textarea class="form-control" name="content" rows="6" placeholder="Full content" required></textarea></div>
            <div class="mb-2">
                <select name="status" class="form-select">
                    <option value="Draft">Draft</option>
                    <option value="Published">Published</option>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Publish Blog</button>
        </form>

        <table class="table table-striped">
            <thead><tr><th>Title</th><th>Status</th><th>Author</th><th>Created</th><th>Action</th></tr></thead>
            <tbody>
            <?php while($row = $posts->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                    <td><?php echo htmlspecialchars($row['status']); ?></td>
                    <td><?php echo htmlspecialchars($row['author_name'] ?? 'Admin'); ?></td>
                    <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                    <td>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete blog?');">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include_once("include/footer.php"); ?>


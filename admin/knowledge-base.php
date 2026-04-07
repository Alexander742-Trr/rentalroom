<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Handle Add FAQ
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_faq'])) {
    $question = trim($_POST['question']);
    $answer = trim($_POST['answer']);
    if (!empty($question) && !empty($answer)) {
        $stmt = $conn->prepare("INSERT INTO faqs (question, answer) VALUES (?, ?)");
        $stmt->bind_param("ss", $question, $answer);
        $stmt->execute();
    }
    header("Location: knowledge-base.php");
    exit();
}

// Handle Delete FAQ
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM faqs WHERE id = $id");
    header("Location: knowledge-base.php");
    exit();
}

// Search Logic
$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM faqs WHERE 1=1";
if ($search) {
    $sql .= " AND (question LIKE '%$search%' OR answer LIKE '%$search%')";
}
$result = $conn->query($sql . " ORDER BY created_at DESC");

include_once("include/header.php");
?>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">Add New FAQ</h3></div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3"><label class="form-label">Question</label><input type="text" name="question" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Answer</label><textarea name="answer" class="form-control" rows="4" required></textarea></div>
                    <button type="submit" name="add_faq" class="btn btn-primary">Add FAQ</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Knowledge Base (FAQs)</h3>
                <div class="card-tools">
                    <form action="" method="GET">
                        <div class="input-group input-group-sm" style="width: 200px;">
                            <input type="text" name="search" class="form-control float-right" placeholder="Search FAQ" value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-default"><i class="bi bi-search"></i></button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="card-body p-0">
                <table class="table table-striped">
                    <thead><tr><th>Question</th><th>Answer</th><th style="width: 100px;">Action</th></tr></thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr><td><?php echo htmlspecialchars($row['question']); ?></td><td><?php echo nl2br(htmlspecialchars($row['answer'])); ?></td><td><a href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this FAQ?');" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></a></td></tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include_once("include/footer.php"); ?>

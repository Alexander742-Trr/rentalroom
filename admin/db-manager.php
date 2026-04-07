<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

requirePermission('manage_settings');

// Fetch Tables
$tables = [];
$res = $conn->query("SHOW TABLES");
while ($row = $res->fetch_row()) {
    $tables[] = $row[0];
}

$current_table = $_GET['table'] ?? '';
$sql_query = $_POST['sql_query'] ?? '';
$msg = "";
$error = "";
$query_results = null;

// Handle SQL Execution
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_sql'])) {
    if (!empty($sql_query)) {
        try {
            if ($conn->multi_query($sql_query)) {
                do {
                    if ($result = $conn->store_result()) {
                        $query_results = $result->fetch_all(MYSQLI_ASSOC);
                        $result->free();
                    }
                } while ($conn->more_results() && $conn->next_result());
                $msg = "Query executed successfully.";
                
                // Log History
                if (!isset($_SESSION['query_history'])) $_SESSION['query_history'] = [];
                array_unshift($_SESSION['query_history'], ['sql' => $sql_query, 'time' => date('H:i:s'), 'status' => 'Success']);
                if (count($_SESSION['query_history']) > 10) array_pop($_SESSION['query_history']);
            } else {
                $error = "Error: " . $conn->error;
                // Log History (Error)
                if (!isset($_SESSION['query_history'])) $_SESSION['query_history'] = [];
                array_unshift($_SESSION['query_history'], ['sql' => $sql_query, 'time' => date('H:i:s'), 'status' => 'Error']);
                if (count($_SESSION['query_history']) > 10) array_pop($_SESSION['query_history']);
            }
        } catch (Exception $e) {
            $error = "Exception: " . $e->getMessage();
        }
    }
}

// Handle Table View
$table_data = [];
$columns = [];
$col_details = [];
$pk = '';

if ($current_table && in_array($current_table, $tables)) {
    // Get Columns & PK
    $col_res = $conn->query("SHOW COLUMNS FROM `$current_table`");
    while ($row = $col_res->fetch_assoc()) {
        $columns[] = $row['Field'];
        $col_details[] = $row;
        if ($row['Key'] === 'PRI') $pk = $row['Field'];
    }

    // Get Data
    $data_res = $conn->query("SELECT * FROM `$current_table` LIMIT 100");
    while ($row = $data_res->fetch_assoc()) {
        $table_data[] = $row;
    }
}

include_once("include/header.php");
?>

<style>
    .db-grid { overflow-x: auto; }
    .db-cell { cursor: pointer; min-width: 100px; position: relative; }
    .db-cell:hover { background-color: #f8f9fa; outline: 1px solid #ccc; }
    .db-cell:focus { background-color: #fff; outline: 2px solid #0d6efd; cursor: text; }
    .sql-box { font-family: monospace; }
</style>

<div class="row">
    <!-- Sidebar: Tables -->
    <div class="col-md-3">
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Tables</h3>
                <div class="card-tools">
                    <button class="btn btn-xs btn-warning" onclick="optimizeDb()" title="Optimize Database"><i class="bi bi-speedometer2"></i></button>
                    <button class="btn btn-xs btn-success" data-bs-toggle="modal" data-bs-target="#createTableModal"><i class="bi bi-plus"></i> New</button>
                </div>
            </div>
            <div class="card-body p-0" style="max-height: 600px; overflow-y: auto;">
                <ul class="nav nav-pills flex-column">
                    <?php foreach ($tables as $t): ?>
                        <li class="nav-item">
                            <a href="?table=<?php echo $t; ?>" class="nav-link <?php echo $current_table === $t ? 'active' : ''; ?>">
                                <i class="bi bi-table"></i> <?php echo $t; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="col-md-9">
        
        <!-- SQL CLI & History -->
        <div class="card mb-4">
            <div class="card-header p-2">
                <ul class="nav nav-pills">
                    <li class="nav-item"><a class="nav-link active" href="#sql-tab" data-bs-toggle="tab"><i class="bi bi-terminal"></i> SQL Console</a></li>
                    <li class="nav-item"><a class="nav-link" href="#history-tab" data-bs-toggle="tab"><i class="bi bi-clock-history"></i> Query History</a></li>
                </ul>
            </div>
            <div class="card-body tab-content">
                <div class="tab-pane active" id="sql-tab">
                <form method="POST">
                    <textarea name="sql_query" class="form-control sql-box mb-2" rows="5" placeholder="SELECT * FROM users..."><?php echo htmlspecialchars($sql_query); ?></textarea>
                    <button type="submit" name="run_sql" class="btn btn-primary">Run Query</button>
                </form>
                <?php if ($msg) echo "<div class='alert alert-success mt-2'>$msg</div>"; ?>
                <?php if ($error) echo "<div class='alert alert-danger mt-2'>$error</div>"; ?>
                
                <?php if ($query_results): ?>
                    <div class="table-responsive mt-3">
                        <table class="table table-bordered table-sm">
                            <thead>
                                <tr><?php foreach (array_keys($query_results[0]) as $k) echo "<th>$k</th>"; ?></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($query_results as $row): ?>
                                    <tr><?php foreach ($row as $val) echo "<td>" . htmlspecialchars($val) . "</td>"; ?></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                </div>
                
                <div class="tab-pane" id="history-tab">
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th style="width: 100px;">Time</th>
                                <th>Query</th>
                                <th style="width: 100px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($_SESSION['query_history'])): ?>
                                <?php foreach ($_SESSION['query_history'] as $h): ?>
                                    <tr>
                                        <td class="text-muted small"><?php echo $h['time']; ?></td>
                                        <td class="font-monospace small text-break"><?php echo htmlspecialchars($h['sql']); ?></td>
                                        <td><span class="badge text-bg-<?php echo $h['status'] == 'Success' ? 'success' : 'danger'; ?>"><?php echo $h['status']; ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="3" class="text-center text-muted">No history yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Table Editor -->
        <?php if ($current_table): ?>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Editing: <strong><?php echo $current_table; ?></strong></h3>
                <div class="card-tools">
                    <button class="btn btn-sm btn-primary me-2" data-bs-toggle="modal" data-bs-target="#insertRowModal"><i class="bi bi-plus-lg"></i> Insert Row</button>
                    <button class="btn btn-sm btn-danger me-2" onclick="truncateTable()"><i class="bi bi-trash"></i> Truncate</button>
                    <span class="badge bg-warning text-dark">Double-click cell to edit, Enter to save</span>
                </div>
            </div>
            <div class="card-body p-0 db-grid">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <?php foreach ($columns as $col): ?>
                                <th><?php echo $col; ?> <?php if($col === $pk) echo '<i class="bi bi-key-fill text-warning"></i>'; ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($table_data as $row): ?>
                            <tr data-pk="<?php echo $row[$pk] ?? ''; ?>">
                                <td>
                                    <button class="btn btn-xs btn-danger" onclick="deleteRow('<?php echo $row[$pk] ?? ''; ?>')">&times;</button>
                                </td>
                                <?php foreach ($columns as $col): ?>
                                    <td class="db-cell" 
                                        contenteditable="true" 
                                        onblur="updateCell(this, '<?php echo $col; ?>', '<?php echo $row[$pk] ?? ''; ?>')"
                                        onkeydown="if(event.key==='Enter'){event.preventDefault();this.blur();}">
                                        <?php echo htmlspecialchars($row[$col] ?? ''); ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if(empty($table_data)) echo "<div class='p-3 text-center'>Table is empty.</div>"; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<!-- Insert Row Modal -->
<?php if ($current_table): ?>
<div class="modal fade" id="insertRowModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Insert into <?php echo $current_table; ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form id="insertRowForm">
                    <?php foreach ($col_details as $col): ?>
                        <div class="mb-2">
                            <label class="form-label small mb-1"><?php echo $col['Field']; ?> <span class="text-muted">(<?php echo $col['Type']; ?>)</span></label>
                            <input type="text" name="<?php echo $col['Field']; ?>" class="form-control form-control-sm" placeholder="<?php echo $col['Extra'] == 'auto_increment' ? 'Auto Increment' : ''; ?>">
                        </div>
                    <?php endforeach; ?>
                </form>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-primary" onclick="insertRow()">Insert</button></div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Create Table Modal -->
<div class="modal fade" id="createTableModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Create New Table</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label>Table Name</label>
                    <input type="text" id="newTableName" class="form-control" required>
                </div>
                <table class="table table-sm" id="newTableCols">
                    <thead>
                        <tr>
                            <th>Column Name</th>
                            <th>Type</th>
                            <th>Length</th>
                            <th>AI</th>
                            <th>PK</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><input type="text" class="form-control form-control-sm col-name" placeholder="id"></td>
                            <td>
                                <select class="form-select form-select-sm col-type">
                                    <option value="INT">INT</option>
                                    <option value="VARCHAR">VARCHAR</option>
                                    <option value="TEXT">TEXT</option>
                                    <option value="DATE">DATE</option>
                                    <option value="DATETIME">DATETIME</option>
                                    <option value="DECIMAL">DECIMAL</option>
                                    <option value="BOOLEAN">BOOLEAN</option>
                                </select>
                            </td>
                            <td><input type="text" class="form-control form-control-sm col-len" placeholder="11"></td>
                            <td><input type="checkbox" class="col-ai"></td>
                            <td><input type="radio" name="col_pk" class="col-pk" checked></td>
                            <td><button class="btn btn-xs btn-danger" onclick="this.closest('tr').remove()">&times;</button></td>
                        </tr>
                    </tbody>
                </table>
                <button type="button" class="btn btn-sm btn-secondary" onclick="addColumnRow()">+ Add Column</button>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-primary" onclick="createTable()">Create Table</button></div>
        </div>
    </div>
</div>

<script>
function updateCell(cell, column, id) {
    const value = cell.innerText;
    const table = '<?php echo $current_table; ?>';
    const pk = '<?php echo $pk; ?>';

    if (!pk || !id) return; // Cannot update without PK

    fetch('db-action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=update&table=${table}&pk_col=${pk}&pk_val=${id}&col=${column}&val=${encodeURIComponent(value)}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            cell.style.backgroundColor = '#d4edda'; // Green flash
            setTimeout(() => cell.style.backgroundColor = '', 500);
        } else {
            cell.style.backgroundColor = '#f8d7da'; // Red flash
            alert('Update failed: ' + data.message);
        }
    });
}

function deleteRow(id) {
    if (!confirm('Are you sure you want to delete this row?')) return;
    const table = '<?php echo $current_table; ?>';
    const pk = '<?php echo $pk; ?>';

    fetch('db-action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=delete&table=${table}&pk_col=${pk}&pk_val=${id}`
    }).then(() => location.reload());
}

function insertRow() {
    const form = document.getElementById('insertRowForm');
    const formData = new FormData(form);
    const data = {};
    formData.forEach((value, key) => data[key] = value);

    fetch('db-action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            action: 'insert',
            table: '<?php echo $current_table; ?>',
            ...Object.keys(data).reduce((acc, key) => ({ ...acc, [`data[${key}]`]: data[key] }), {})
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') location.reload();
        else alert('Error: ' + data.message);
    });
}

function addColumnRow() {
    const row = `<tr>
        <td><input type="text" class="form-control form-control-sm col-name"></td>
        <td><select class="form-select form-select-sm col-type"><option value="INT">INT</option><option value="VARCHAR">VARCHAR</option><option value="TEXT">TEXT</option><option value="DATE">DATE</option><option value="DATETIME">DATETIME</option><option value="DECIMAL">DECIMAL</option><option value="BOOLEAN">BOOLEAN</option></select></td>
        <td><input type="text" class="form-control form-control-sm col-len"></td>
        <td><input type="checkbox" class="col-ai"></td>
        <td><input type="radio" name="col_pk" class="col-pk"></td>
        <td><button class="btn btn-xs btn-danger" onclick="this.closest('tr').remove()">&times;</button></td>
    </tr>`;
    document.querySelector('#newTableCols tbody').insertAdjacentHTML('beforeend', row);
}

function createTable() {
    const name = document.getElementById('newTableName').value;
    if (!name) return alert('Table name required');

    const rows = document.querySelectorAll('#newTableCols tbody tr');
    let colsSql = [];
    let pk = '';

    rows.forEach(row => {
        const cName = row.querySelector('.col-name').value;
        const cType = row.querySelector('.col-type').value;
        const cLen = row.querySelector('.col-len').value;
        const cAi = row.querySelector('.col-ai').checked ? 'AUTO_INCREMENT' : '';
        const cPk = row.querySelector('.col-pk').checked;

        if (cName) {
            let def = `\`${cName}\` ${cType}`;
            if (cLen) def += `(${cLen})`;
            if (cAi) def += ` ${cAi}`;
            colsSql.push(def);
            if (cPk) pk = cName;
        }
    });

    if (pk) colsSql.push(`PRIMARY KEY (\`${pk}\`)`);
    const sql = `CREATE TABLE \`${name}\` (${colsSql.join(', ')})`;

    fetch('db-action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=create_table&sql=${encodeURIComponent(sql)}`
    }).then(res => res.json()).then(data => {
        if (data.status === 'success') location.href = `?table=${name}`;
        else alert('Error: ' + data.message);
    });
}

function truncateTable() {
    if (!confirm('Are you sure you want to TRUNCATE this table? All data will be lost permanently!')) return;
    const table = '<?php echo $current_table; ?>';
    
    fetch('db-action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=truncate&table=${table}`
    }).then(res => res.json()).then(data => {
        if (data.status === 'success') location.reload();
        else alert('Error: ' + data.message);
    });
}

function optimizeDb() {
    if (!confirm('Run optimization on all tables? This might take a moment.')) return;
    
    fetch('db-action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=optimize_db`
    }).then(res => res.json()).then(data => {
        alert(data.message);
    });
}
</script>

<?php include_once("include/footer.php"); ?>

<?php 
include '../config/db.php'; 

// --- 3. AUTO-INCREMENT LOGIC FOR FORMAT 00-00-00 ---
$next_sid = "25-00-01"; // Default starting ID
$last_id_query = $conn->query("SELECT student_id FROM students ORDER BY id DESC LIMIT 1");

if ($last_id_query && $last_id_query->num_rows > 0) {
    $last_sid = $last_id_query->fetch_assoc()['student_id'];
    
    // Remove dashes to get a raw number (e.g., "00-00-05" -> 5)
    $clean_number = (int)str_replace('-', '', $last_sid);
    
    // Increment
    $new_number = $clean_number + 1;
    
    // Pad back to 6 digits and inject dashes (e.g., 6 -> "00-00-06")
    $formatted = str_pad($new_number, 6, '0', STR_PAD_LEFT);
    $next_sid = implode('-', str_split($formatted, 2));
}
// --- 1. PHP LOGIC: HANDLE DATABASE ACTIONS ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $sid = $conn->real_escape_string($_POST['student_id']);
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $course = $conn->real_escape_string($_POST['course']);
    $year = $conn->real_escape_string($_POST['year_level']);

    if ($action == 'add') {
        $raw_password = !empty($_POST['password']) ? $_POST['password'] : $sid;
        $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO students (student_id, name, email, course, year_level, password) 
                VALUES ('$sid', '$name', '$email', '$course', '$year', '$hashed_password')";
    
    } elseif ($action == 'edit') {
        $id = (int)$_POST['id'];
        
        // 1. Update Student Table
        if (!empty($_POST['password'])) {
            $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $sql = "UPDATE students SET student_id='$sid', name='$name', email='$email', course='$course', year_level='$year', password='$hashed_password' WHERE id=$id";
        } else {
            $sql = "UPDATE students SET student_id='$sid', name='$name', email='$email', course='$course', year_level='$year' WHERE id=$id";
        }

        // 2. CONNECTED DATA FIX: Sync name change to Grades table
        // This ensures if you fix a typo in the name here, it updates in the grades list too.
        $sync_grades_sql = "UPDATE grades SET student_name='$name' WHERE student_id='$id'";
        $conn->query($sync_grades_sql);
    }
    
    if ($conn->query($sql)) {
        header("Location: index.php?msg=success");
        exit();
    }
}


// --- 2. PAGINATION & SEARCH ---
$limit = 5; 
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$whereClause = $search ? "WHERE name LIKE '%$search%' OR student_id LIKE '%$search%'" : "";

$totalRows = $conn->query("SELECT COUNT(*) AS total FROM students $whereClause")->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);

$result = $conn->query("SELECT * FROM students $whereClause ORDER BY id DESC LIMIT $limit OFFSET $offset");

include '../includes/header.php'; 
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root { --primary: #6366f1; --primary-dark: #4f46e5; --danger: #ef4444; --success: #10b981; --warning: #f59e0b; --bg-light: #f8fafc; --border: #e2e8f0; --text-main: #1e293b; --text-muted: #64748b; }
    body { background-color: var(--bg-light); font-family: 'Inter', sans-serif; color: var(--text-main); }
    .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
    .page-title h1 { font-size: 28px; font-weight: 700; margin: 0; letter-spacing: -0.5px; }
    .page-title p { color: var(--text-muted); margin: 5px 0 0; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 30px; }
    .stat-card { background: #fff; padding: 24px; border-radius: 16px; border: 1px solid var(--border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 20px; }
    .stat-icon { width: 54px; height: 54px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; }
    .stat-icon.indigo { background: #eef2ff; color: var(--primary); }
    .stat-icon.green { background: #ecfdf5; color: var(--success); }
    .content-card { background: #fff; border-radius: 16px; border: 1px solid var(--border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow: hidden; }
    .table-toolbar { padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; gap: 15px; }
    .search-box { position: relative; flex: 1; max-width: 400px; }
    .search-box input { width: 100%; padding: 10px 15px 10px 40px; border: 1px solid var(--border); border-radius: 10px; font-size: 14px; }
    .search-box i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--text-muted); }
    table { width: 100%; border-collapse: collapse; }
    th { background: #f8fafc; padding: 15px 20px; text-align: left; font-size: 12px; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.05em; }
    td { padding: 16px 20px; border-bottom: 1px solid var(--border); font-size: 14px; }
    .btn { padding: 10px 20px; border-radius: 10px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; font-size: 14px; border: none; cursor: pointer; transition: 0.2s; text-decoration: none; }
    .btn-primary { background: var(--primary); color: white; }
    .btn-danger { background: var(--danger); color: white; }
    .btn-outline { border: 1px solid var(--border); background: white; color: var(--text-main); }
    .action-btn { width: 36px; height: 36px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; transition: 0.2s; border: none; cursor: pointer; text-decoration: none; }
    .view-btn { background: #fffbeb; color: var(--warning); }
    .edit-btn { background: #eef2ff; color: var(--primary); }
    .delete-btn { background: #fee2e2; color: var(--danger); }
    .modal-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); backdrop-filter: blur(4px); display: none; align-items: center; justify-content: center; z-index: 1000; }
    .modal-backdrop.show { display: flex; }
    .modal-content { background: white; width: 100%; max-width: 480px; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); overflow: hidden; }
    .modal-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
    .modal-body { padding: 24px; }
    .modal-footer { padding: 15px 24px; background: #f8fafc; display: flex; justify-content: flex-end; gap: 10px; }
    .form-control { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; margin-top: 5px; margin-bottom: 15px; box-sizing: border-box; }
    .pagination { padding: 20px; display: flex; justify-content: center; gap: 5px; }
    .pagination a { padding: 8px 14px; border-radius: 8px; border: 1px solid var(--border); text-decoration: none; color: var(--text-main); font-size: 14px; }
    .pagination a.active { background: var(--primary); color: white; border-color: var(--primary); }
</style>

<div class="page-header">
    <div class="page-title">
        <h1>Student Records</h1>
        <p>Manage and monitor student enrollment and details.</p>
    </div>
    <div style="display:flex; gap:10px;">
         <button class="btn btn-outline" onclick="openModal('importModal')">
            <i class="fas fa-file-import"></i> Import CSV
        </button>
        <button class="btn btn-primary" onclick="openModal('addModal')"><i class="fas fa-plus"></i> Add Student</button>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon indigo"><i class="fas fa-users"></i></div>
        <div class="stat-info"><h3 style="margin:0"><?= $totalRows ?></h3><p style="margin:0; color:var(--text-muted)">Total Students</p></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-graduation-cap"></i></div>
        <div class="stat-info">
            <?php $totalC = $conn->query("SELECT COUNT(DISTINCT course) as t FROM students")->fetch_assoc()['t']; ?>
            <h3 style="margin:0"><?= $totalC ?></h3><p style="margin:0; color:var(--text-muted)">Active Courses</p>
        </div>
    </div>
</div>

<div class="content-card">
    <div class="table-toolbar">
        <form class="search-box" method="GET">
            <i class="fas fa-search"></i>
            <input type="text" name="search" placeholder="Search by name or ID..." value="<?= htmlspecialchars($search) ?>">
        </form>
        <a href="export_students.php?type=students" class="btn btn-outline" style="font-size: 13px;"><i class="fas fa-download"></i> Export CSV</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Student ID</th>
                <th>Name</th>
                <th>Course</th>
                <th>Year</th>
                <th style="text-align: right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td style="font-weight: 600; color: var(--primary);"><?= htmlspecialchars($row['student_id']) ?></td>
                <td style="font-weight: 500;"><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['course']) ?></td>
                <td><?= htmlspecialchars($row['year_level']) ?> Year</td>
                <td style="text-align: right;">
                    <a href="../grades/index.php?search=<?= urlencode($row['student_id']) ?>" class="action-btn view-btn" title="View Grades">
                        <i class="fas fa-book-open"></i>
                    </a>
                    <button class="action-btn edit-btn" onclick='prepareEditModal(<?= json_encode($row) ?>)'><i class="fas fa-pen"></i></button>
                    <button class="action-btn delete-btn" onclick="prepareDeleteModal(<?= $row['id'] ?>)"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" class="<?= ($i == $page) ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<div id="deleteModal" class="modal-backdrop">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin:0">Confirm Delete</h3>
            <i class="fas fa-times" onclick="closeModal('deleteModal')" style="cursor:pointer"></i>
        </div>
        <div class="modal-body">
            <div style="display:flex; align-items:center; gap:15px;">
                <div style="width:50px; height:50px; background:#fee2e2; color:var(--danger); border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:24px;">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div>
                    <p style="margin:0; font-weight:600; font-size:16px;">Are you sure?</p>
                    <p style="margin:5px 0 0; color:var(--text-muted); font-size:14px;">This will permanently remove the student and their access.</p>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('deleteModal')">Cancel</button>
            <a id="confirmDeleteLink" href="#" class="btn btn-danger">Delete Student</a>
        </div>
    </div>
</div>

<div id="addModal" class="modal-backdrop">
    <div class="modal-content">
        <div class="modal-header"><h3>Add Student</h3><i class="fas fa-times" onclick="closeModal('addModal')"></i></div>
        <form method="POST"><input type="hidden" name="action" value="add">
            <div class="modal-body">
                <label>Student ID Number </label>
                <input type="text" name="student_id" class="form-control" 
                  value="<?= $next_sid ?>" 
                    pattern="\d{2}-\d{2}-\d{2}" 
                    title="Format: 00-00-00" 
   readonly style="background-color: #f1f5f9; cursor: not-allowed;">
<p style="font-size: 11px; color: var(--text-muted); margin-top: -10px; margin-bottom: 15px;">
    <i class="fas fa-magic"></i> Suggested next ID based on your last record.
</p>
                <label>Name</label><input type="text" name="name" class="form-control" required>
                <label>Email</label><input type="email" name="email" class="form-control" required>
                <label>Course</label>
                <select name="course" class="form-control" required>
                    <option value="">Select Course</option>
                    <option value="BSIT">BSIT</option>
                    <option value="BSCS">BSCS</option>
                    <option value="BSIS">BSIS</option>
                    <option value="BSEMC">BSEMC</option>
                </select>
                <label>Year</label>
                <select name="year_level" class="form-control">
                    <option>1st</option><option>2nd</option><option>3rd</option><option>4th</option>
                </select>
                <label>Password (Optional)</label><input type="password" name="password" class="form-control" placeholder="Defaults to Student ID">
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
        </form>
    </div>
</div>

<div id="editModal" class="modal-backdrop">
    <div class="modal-content">
        <div class="modal-header"><h3>Edit Student</h3><i class="fas fa-times" onclick="closeModal('editModal')"></i></div>
        <form method="POST"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" id="edit_id">
            <div class="modal-body">
                <label>ID</label><input type="text" name="student_id" id="edit_sid" class="form-control" style=" cursor: not-allowed;" required>
                <label>Name</label><input type="text" name="name" id="edit_name" class="form-control" required>
                <label>Email</label><input type="email" name="email" id="edit_email" class="form-control" required>
                <label>Course</label>
                <select name="course" id="edit_course" class="form-control" required>
                    <option value="BSIT">BSIT</option>
                    <option value="BSCS">BSCS</option>
                    <option value="BSIS">BSIS</option>
                    <option value="BSEMC">BSEMC</option>
                </select>
                <label>Year</label>
                <select name="year_level" id="edit_year" class="form-control">
                    <option>1st</option><option>2nd</option><option>3rd</option><option>4th</option>
                </select>
                <label>Password (New)</label><input type="password" name="password" class="form-control" placeholder="Leave blank to keep current">
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('editModal')">Cancel</button><button type="submit" class="btn btn-primary">Update</button></div>
        </form>
    </div>
</div>

<div id="importModal" class="modal-backdrop">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin:0">Import Students from CSV</h3>
            <i class="fas fa-times" onclick="closeModal('importModal')" style="cursor:pointer"></i>
        </div>
        <form action="import_students.php" method="POST" enctype="multipart/form-data">
            <div class="modal-body">
                <div style="background: #eef2ff; padding: 15px; border-radius: 10px; margin-bottom: 20px; border: 1px solid var(--border);">
                    <p style="font-size: 13px; color: var(--primary-dark); margin: 0;">
                        <i class="fas fa-info-circle"></i> <strong>CSV Requirement:</strong><br>
                        Columns: student_id, name, email, course, year_level
                    </p>
                </div>
                <input type="file" name="csv_file" class="form-control" accept=".csv" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('importModal')">Cancel</button>
                <button type="submit" name="import" class="btn btn-primary">Start Upload</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) { document.getElementById(id).classList.add('show'); }
    function closeModal(id) { document.getElementById(id).classList.remove('show'); }
    
    function prepareEditModal(data) {
        document.getElementById('edit_id').value = data.id;
        document.getElementById('edit_sid').value = data.student_id;
        document.getElementById('edit_name').value = data.name;
        document.getElementById('edit_email').value = data.email;
        document.getElementById('edit_course').value = data.course;
        document.getElementById('edit_year').value = data.year_level;
        openModal('editModal');
    }

    function prepareDeleteModal(id) {
        document.getElementById('confirmDeleteLink').href = 'delete.php?id=' + id;
        openModal('deleteModal');
    }

    window.onclick = function(event) { if (event.target.classList.contains('modal-backdrop')) closeModal(event.target.id); }
</script>

<?php include '../includes/footer.php'; ?>
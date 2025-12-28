<?php 
include '../config/db.php'; 

// --- 1. PHP LOGIC: HANDLE DATABASE ACTIONS ---
$message = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    // Clean inputs
    $student_id = $conn->real_escape_string($_POST['student_id']);
    $subject    = $conn->real_escape_string($_POST['subject']);
    $grade      = $conn->real_escape_string($_POST['grade']);

    // AUTOMATICALLY FETCH STUDENT NAME AND COURSE
    $studentQuery = $conn->query("SELECT name, course FROM students WHERE id = '$student_id' LIMIT 1");
    $studentRow = $studentQuery->fetch_assoc();
    
    $student_name = $conn->real_escape_string($studentRow['name']);
    $course       = $conn->real_escape_string($studentRow['course']); 

    if ($action == 'add') {
        $sql = "INSERT INTO grades (student_id, student_name, subject, course, grade) 
                VALUES ('$student_id', '$student_name', '$subject', '$course', '$grade')";
        $success_msg = "Grade recorded successfully!";

    } elseif ($action == 'edit') {
        $id = (int)$_POST['id'];
        $sql = "UPDATE grades SET 
                student_id='$student_id', 
                student_name='$student_name', 
                subject='$subject', 
                course='$course', 
                grade='$grade' 
                WHERE id=$id";
        $success_msg = "Grade updated successfully!";
    }
    
    if ($conn->query($sql)) {
        header("Location: index.php?msg=" . urlencode($success_msg));
        exit();
    } else {
        echo "Error: " . $conn->error;
        exit;
    }
}

// --- 2. PAGINATION & SEARCH ---
$limit = 5; 
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$whereClause = $search ? "WHERE s.name LIKE '%$search%' OR g.subject LIKE '%$search%' OR s.student_id LIKE '%$search%'" : "";

$totalResult = $conn->query("SELECT COUNT(*) AS total FROM grades g INNER JOIN students s ON g.student_id = s.id $whereClause");
$totalRows = $totalResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);

$query = "SELECT g.*, s.student_id as sid_code, s.name as joined_name, s.course as joined_course
          FROM grades g 
          INNER JOIN students s ON g.student_id = s.id 
          $whereClause 
          ORDER BY g.id DESC LIMIT $limit OFFSET $offset";
$result = $conn->query($query);

// Stats
$totalGrades = $conn->query("SELECT COUNT(*) as total FROM grades")->fetch_assoc()['total'];
$avgGradeQuery = $conn->query("SELECT AVG(grade) as avg FROM grades");
$avgGrade = $avgGradeQuery->fetch_assoc()['avg'] ?? 0;

include '../includes/header.php'; 
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root { --primary: #6366f1; --primary-dark: #4f46e5; --danger: #ef4444; --success: #10b981; --bg-light: #f8fafc; --border: #e2e8f0; --text-main: #1e293b; --text-muted: #64748b; }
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
    .grade-pill { padding: 4px 12px; border-radius: 6px; font-weight: 600; font-size: 13px; }
    .grade-high { background: #ecfdf5; color: #065f46; }
    .grade-low { background: #fef2f2; color: #991b1b; }
    .btn { padding: 10px 20px; border-radius: 10px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; font-size: 14px; border: none; cursor: pointer; transition: 0.2s; text-decoration: none; }
    .btn-primary { background: var(--primary); color: white; }
    .btn-outline { border: 1px solid var(--border); background: white; color: var(--text-main); }
    .action-btn { width: 36px; height: 36px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; transition: 0.2s; border: none; cursor: pointer; }
    .edit-btn { background: #eef2ff; color: var(--primary); }
    .delete-btn { background: #fee2e2; color: var(--danger); }
    .modal-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); backdrop-filter: blur(4px); display: none; align-items: center; justify-content: center; z-index: 1000; }
    .modal-backdrop.show { display: flex; }
    .modal-content { background: white; width: 100%; max-width: 500px; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); overflow: hidden;}
    .modal-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
    .modal-body { padding: 24px; }
    .modal-footer { padding: 15px 24px; background: #f8fafc; display: flex; justify-content: flex-end; gap: 10px; }
    .form-control { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; margin-top: 5px; margin-bottom: 15px; font-family: inherit;}
    .pagination { padding: 20px; display: flex; justify-content: center; gap: 5px; }
    .pagination a { padding: 8px 14px; border-radius: 8px; border: 1px solid var(--border); text-decoration: none; color: var(--text-main); font-size: 14px; }
    .pagination a.active { background: var(--primary); color: white; border-color: var(--primary); }
</style>

<div class="page-header">
    <div class="page-title">
        <h1>Grades Management</h1>
        <p>Record and monitor academic performance across subjects.</p>
    </div>
    <div style="display:flex; gap:10px;">
        <button class="btn btn-outline" onclick="openModal('importModal')">
            <i class="fas fa-file-import"></i> Import CSV
        </button>
        <button class="btn btn-primary" onclick="openModal('addGradeModal')">
            <i class="fas fa-plus"></i> Add Grade
        </button>
    </div>
</div>

<div style="display:flex; gap:10px; margin-bottom: 20px;">
    <a href="export_grades.php" class="btn btn-outline">
        <i class="fas fa-file-export"></i> Export CSV
    </a>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon indigo"><i class="fas fa-file-invoice"></i></div>
        <div class="stat-info"><h3 style="margin:0"><?= $totalGrades ?></h3><p style="margin:0; color:var(--text-muted)">Total Entries</p></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-star"></i></div>
        <div class="stat-info"><h3 style="margin:0"><?= number_format($avgGrade, 1) ?></h3><p style="margin:0; color:var(--text-muted)">Average Grade</p></div>
    </div>
</div>

<div class="content-card">
    <div class="table-toolbar">
        <form class="search-box" method="GET">
            <i class="fas fa-search"></i>
            <input type="text" name="search" placeholder="Search student or subject..." value="<?= htmlspecialchars($search) ?>">
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>Student ID</th>
                <th>Name</th>
                <th>Subject</th>
                <th>Course/Year</th>
                <th>Grade</th>
                <th style="text-align: right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): 
                    $gradeClass = ($row['grade'] <= 3.0) ? 'grade-high' : 'grade-low'; 
                    $displayName = !empty($row['joined_name']) ? $row['joined_name'] : $row['student_name'];
                ?>
                <tr>
                    <td style="font-weight: 600; color: var(--primary);"><?= htmlspecialchars($row['sid_code']) ?></td>
                    <td style="font-weight: 500;"><?= htmlspecialchars($displayName) ?></td>
                    <td><?= htmlspecialchars($row['subject']) ?></td>
                    <td><?= htmlspecialchars($row['joined_course']) ?></td>
                    <td><span class="grade-pill <?= $gradeClass ?>"><?= number_format($row['grade'], 2) ?></span></td>
                    <td style="text-align: right;">
                        <button class="action-btn edit-btn" onclick='prepareEditModal(<?= json_encode($row) ?>)'>
                            <i class="fas fa-pen"></i>
                        </button>
                        <a href="#" class="action-btn delete-btn" onclick="openDeleteModal(<?= $row['id'] ?>); return false;">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center; padding: 40px; color: var(--text-muted);">No grade records found.</td></tr>
            <?php endif; ?>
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

<div id="importModal" class="modal-backdrop">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin:0">Import Grades from CSV</h3>
            <i class="fas fa-times" onclick="closeModal('importModal')" style="cursor:pointer"></i>
        </div>
        <form action="import_grades.php" method="POST" enctype="multipart/form-data">
            <div class="modal-body">
                <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 20px;">
                    Ensure your CSV has the following column order: <br>
                    <strong>student_id, name, subject, course, grade</strong>
                </p>
                <input type="file" name="csv_file" class="form-control" accept=".csv" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('importModal')">Cancel</button>
                <button type="submit" name="import" class="btn btn-primary">Start Upload</button>
            </div>
        </form>
    </div>
</div>

<div id="addGradeModal" class="modal-backdrop">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin:0">Add New Grade</h3>
            <i class="fas fa-times" onclick="closeModal('addGradeModal')" style="cursor:pointer"></i>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <label>Select Student</label>
                <select name="student_id" class="form-control" required>
                    <option value="">-- Choose Student --</option>
                    <?php 
                    $allStudents = $conn->query("SELECT id, name, student_id FROM students ORDER BY name ASC");
                    while($s = $allStudents->fetch_assoc()) echo "<option value='{$s['id']}'>{$s['student_id']} - {$s['name']}</option>";
                    ?>
                </select>

                <label>Subject</label>
                <select name="subject" class="form-control" required>
                    <option value="">-- Choose Subject --</option>
                    <option value="Data Structures">Data Structures</option>
                    <option value="Information Management">Information Management</option>
                    <option value="Web Development">Web Development</option>
                    <option value="Networking">Networking</option>
                    <option value="Software Engineering">Software Engineering</option>
                </select>

                <label>Grade</label>
                <input type="number" step="0.01" name="grade" class="form-control" required placeholder="1.0 - 5.0">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addGradeModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Grade</button>
            </div>
        </form>
    </div>
</div>

<div id="editGradeModal" class="modal-backdrop">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin:0">Edit Grade Record</h3>
            <i class="fas fa-times" onclick="closeModal('editGradeModal')" style="cursor:pointer"></i>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-body">
                <label>Student</label>
                <select name="student_id" id="edit_student_id" class="form-control" required>
                    <?php 
                    $allStudents->data_seek(0);
                    while($s = $allStudents->fetch_assoc()) echo "<option value='{$s['id']}'>{$s['student_id']} - {$s['name']}</option>";
                    ?>
                </select>

                <label>Subject</label>
                <select name="subject" id="edit_subject" class="form-control" required>
                    <option value="Data Structures">Data Structures</option>
                    <option value="Information Management">Information Management</option>
                    <option value="Web Development">Web Development</option>
                    <option value="Networking">Networking</option>
                    <option value="Software Engineering">Software Engineering</option>
                </select>

                <label>Grade</label>
                <input type="number" step="0.01" name="grade" id="edit_grade" class="form-control" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editGradeModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Grade</button>
            </div>
        </form>
    </div>
</div>

<div id="deleteModal" class="modal-backdrop">
    <div class="modal-content" style="max-width: 400px; text-align: center;">
        <div class="modal-body" style="padding: 40px 20px;">
            <div style="color: var(--danger); font-size: 50px; margin-bottom: 20px;">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <h3>Remove Grade?</h3>
            <p style="color: var(--text-muted);">This will permanently delete this grade record.</p>
        </div>
        <div class="modal-footer" style="justify-content: center;">
            <button class="btn btn-outline" onclick="closeModal('deleteModal')">Cancel</button>
            <a id="confirmDeleteBtn" href="#" class="btn" style="background: var(--danger); color: white;">Delete</a>
        </div>
    </div>
</div>

<script>
    function openModal(id) { document.getElementById(id).classList.add('show'); }
    function closeModal(id) { document.getElementById(id).classList.remove('show'); }
    
    function prepareEditModal(data) {
        document.getElementById('edit_id').value = data.id;
        document.getElementById('edit_student_id').value = data.student_id;
        document.getElementById('edit_subject').value = data.subject;
        document.getElementById('edit_grade').value = data.grade;
        openModal('editGradeModal');
    }

    function openDeleteModal(id) {
        document.getElementById('confirmDeleteBtn').href = 'delete.php?id=' + id;
        openModal('deleteModal');
    }

    window.onclick = function(event) {
        if (event.target.classList.contains('modal-backdrop')) {
            event.target.classList.remove('show');
        }
    }
</script>

<?php include '../includes/footer.php'; ?>
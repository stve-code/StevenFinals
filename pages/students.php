<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../includes/config.php';

$pageTitle = 'Student Management';
$msg = '';

// Handle Add/Edit/Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $sid   = sanitize($conn, $_POST['student_id']);
        $name  = sanitize($conn, $_POST['full_name']);
        $course = sanitize($conn, $_POST['course']);
        $year  = sanitize($conn, $_POST['year_level']);
        $email = sanitize($conn, $_POST['email']);
        $status = sanitize($conn, $_POST['status']);

        if ($action === 'add') {
            $conn->query("INSERT INTO students (student_id, full_name, course, year_level, email, status)
                          VALUES ('$sid','$name','$course','$year','$email','$status')");
            logActivity($conn, "New student registered: $name ($sid)");
            $msg = 'success:Student added successfully.';
        } else {
            $id = (int)$_POST['id'];
            $conn->query("UPDATE students SET student_id='$sid', full_name='$name', course='$course',
                          year_level='$year', email='$email', status='$status' WHERE id=$id");
            $msg = 'success:Student updated successfully.';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM students WHERE id=$id");
        $msg = 'success:Student deleted.';
    }
    header('Location: students.php?msg=' . urlencode($msg));
    exit();
}

if (isset($_GET['msg'])) $msg = $_GET['msg'];

// Pagination & search
$page = max(1, (int)($_GET['p'] ?? 1));
$perPage = 8;
$offset = ($page - 1) * $perPage;
$search = sanitize($conn, $_GET['q'] ?? '');
$courseFilter = sanitize($conn, $_GET['course'] ?? '');
$yearFilter   = sanitize($conn, $_GET['year'] ?? '');

$where = "WHERE 1=1";
if ($search) $where .= " AND (student_id LIKE '%$search%' OR full_name LIKE '%$search%' OR course LIKE '%$search%')";
if ($courseFilter) $where .= " AND course='$courseFilter'";
if ($yearFilter) $where .= " AND year_level='$yearFilter'";

$total = $conn->query("SELECT COUNT(*) as c FROM students $where")->fetch_assoc()['c'];
$pages = ceil($total / $perPage);
$students = $conn->query("SELECT * FROM students $where ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Management - ESTI CGMS</title>
<link rel="stylesheet" href="../css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<div class="layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content">
        <?php include '../includes/topbar.php'; ?>
        <div class="page-content">

            <?php if ($msg): list($type, $text) = explode(':', $msg, 2); ?>
            <div class="alert alert-<?= $type === 'success' ? 'success' : 'danger' ?>">
                <i class="fas fa-<?= $type === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <?= htmlspecialchars($text) ?>
            </div>
            <?php endif; ?>

            <div class="page-header">
                <div>
                    <h2>Student Management</h2>
                    <div class="breadcrumb"><i class="fas fa-home"></i> <a href="dashboard.php">Admin</a> / <a href="#">Student</a> / List</div>
                </div>
                <button class="btn-primary" onclick="openModal('addModal')">
                    <i class="fas fa-plus"></i> Add Student
                </button>
            </div>

            <!-- Filter Bar -->
            <form method="GET" action="">
            <div class="filter-bar">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" placeholder="Search by ID, Name or Course..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                </div>
                <select class="filter-select" name="course" onchange="this.form.submit()">
                    <option value="">All Courses</option>
                    <option value="BSIT" <?= ($_GET['course'] ?? '') === 'BSIT' ? 'selected' : '' ?>>BSIT</option>
                    <option value="BSA" <?= ($_GET['course'] ?? '') === 'BSA' ? 'selected' : '' ?>>BSA</option>
                    <option value="BEED" <?= ($_GET['course'] ?? '') === 'BEED' ? 'selected' : '' ?>>BEED</option>
                    <option value="BSHM" <?= ($_GET['course'] ?? '') === 'BSHM' ? 'selected' : '' ?>>BSHM</option>
                </select>
                <select class="filter-select" name="year" onchange="this.form.submit()">
                    <option value="">All Years</option>
                    <option value="1st Year" <?= ($_GET['year'] ?? '') === '1st Year' ? 'selected' : '' ?>>1st Year</option>
                    <option value="2nd Year" <?= ($_GET['year'] ?? '') === '2nd Year' ? 'selected' : '' ?>>2nd Year</option>
                    <option value="3rd Year" <?= ($_GET['year'] ?? '') === '3rd Year' ? 'selected' : '' ?>>3rd Year</option>
                    <option value="4th Year" <?= ($_GET['year'] ?? '') === '4th Year' ? 'selected' : '' ?>>4th Year</option>
                </select>
                <button type="submit" class="btn-primary" style="white-space:nowrap">
                    <i class="fas fa-search"></i> Search
                </button>
            </div>
            </form>

            <div class="data-card">
                <table>
                    <thead>
                        <tr>
                            <th>ID Number</th>
                            <th>Name</th>
                            <th>Course</th>
                            <th>Year Level</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($s = $students->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($s['student_id']) ?></td>
                            <td><?= htmlspecialchars($s['full_name']) ?></td>
                            <td><?= htmlspecialchars($s['course']) ?></td>
                            <td><?= htmlspecialchars($s['year_level']) ?></td>
                            <td><span class="badge badge-<?= strtolower($s['status']) ?>"><?= $s['status'] ?></span></td>
                            <td>
                                <div class="actions">
                                    <button class="btn-icon btn-view" onclick="viewStudent(<?= htmlspecialchars(json_encode($s)) ?>)" title="View"><i class="fas fa-eye"></i></button>
                                    <button class="btn-icon btn-edit" onclick="editStudent(<?= htmlspecialchars(json_encode($s)) ?>)" title="Edit"><i class="fas fa-pen"></i></button>
                                    <button class="btn-icon btn-delete" onclick="deleteStudent(<?= $s['id'] ?>, '<?= htmlspecialchars($s['full_name']) ?>')" title="Delete"><i class="fas fa-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
                <div class="pagination-bar">
                    <span>Showing <?= $offset + 1 ?> to <?= min($offset + $perPage, $total) ?> of <?= number_format($total) ?> entries</span>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                        <a href="?p=<?= $page-1 ?>&q=<?= urlencode($_GET['q'] ?? '') ?>&course=<?= urlencode($_GET['course'] ?? '') ?>&year=<?= urlencode($_GET['year'] ?? '') ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a>
                        <?php endif; ?>
                        <?php for ($i = max(1, $page-2); $i <= min($pages, $page+2); $i++): ?>
                        <a href="?p=<?= $i ?>&q=<?= urlencode($_GET['q'] ?? '') ?>&course=<?= urlencode($_GET['course'] ?? '') ?>&year=<?= urlencode($_GET['year'] ?? '') ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($pages > $page+2): ?>
                        <span class="page-btn">...</span>
                        <a href="?p=<?= $pages ?>&q=<?= urlencode($_GET['q'] ?? '') ?>" class="page-btn"><?= $pages ?></a>
                        <?php endif; ?>
                        <?php if ($page < $pages): ?>
                        <a href="?p=<?= $page+1 ?>&q=<?= urlencode($_GET['q'] ?? '') ?>&course=<?= urlencode($_GET['course'] ?? '') ?>&year=<?= urlencode($_GET['year'] ?? '') ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <div style="text-align:center;padding:16px;font-size:11px;color:var(--text-muted);">
            ©EducationalSystemsTechnologicalInstitute. All rights reserved.
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal-overlay" id="addModal">
<div class="modal">
    <div class="modal-header">
        <h3><i class="fas fa-user-plus" style="color:var(--primary)"></i> Add New Student</h3>
        <button class="modal-close" onclick="closeModal('addModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
    <input type="hidden" name="action" value="add">
    <div class="modal-body">
        <div class="form-row-2">
            <div class="form-group">
                <label>Student ID *</label>
                <input type="text" name="student_id" required placeholder="e.g. 20241009">
            </div>
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name" required placeholder="Last, First">
            </div>
        </div>
        <div class="form-row-2">
            <div class="form-group">
                <label>Course *</label>
                <select name="course" required>
                    <option value="">Select Course</option>
                    <option value="BSIT">BSIT</option>
                    <option value="BSA">BSA</option>
                    <option value="BEED">BEED</option>
                    <option value="BSHM">BSHM</option>
                    <option value="BSCRIM">BSCRIM</option>
                    <option value="BSBA">BSBA</option>
                </select>
            </div>
            <div class="form-group">
                <label>Year Level *</label>
                <select name="year_level" required>
                    <option value="">Select Year</option>
                    <option value="1st Year">1st Year</option>
                    <option value="2nd Year">2nd Year</option>
                    <option value="3rd Year">3rd Year</option>
                    <option value="4th Year">4th Year</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" placeholder="student@esti.edu.ph">
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status">
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
            </select>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save Student</button>
    </div>
    </form>
</div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
<div class="modal">
    <div class="modal-header">
        <h3><i class="fas fa-edit" style="color:var(--primary)"></i> Edit Student</h3>
        <button class="modal-close" onclick="closeModal('editModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
    <input type="hidden" name="action" value="edit">
    <input type="hidden" name="id" id="editId">
    <div class="modal-body">
        <div class="form-row-2">
            <div class="form-group">
                <label>Student ID *</label>
                <input type="text" name="student_id" id="editStudentId" required>
            </div>
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name" id="editName" required>
            </div>
        </div>
        <div class="form-row-2">
            <div class="form-group">
                <label>Course *</label>
                <select name="course" id="editCourse" required>
                    <option value="BSIT">BSIT</option>
                    <option value="BSA">BSA</option>
                    <option value="BEED">BEED</option>
                    <option value="BSHM">BSHM</option>
                    <option value="BSCRIM">BSCRIM</option>
                    <option value="BSBA">BSBA</option>
                </select>
            </div>
            <div class="form-group">
                <label>Year Level *</label>
                <select name="year_level" id="editYear" required>
                    <option value="1st Year">1st Year</option>
                    <option value="2nd Year">2nd Year</option>
                    <option value="3rd Year">3rd Year</option>
                    <option value="4th Year">4th Year</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" id="editEmail">
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status" id="editStatus">
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
            </select>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Update Student</button>
    </div>
    </form>
</div>
</div>

<!-- Delete Form -->
<form method="POST" id="deleteForm" style="display:none">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId">
</form>

<script src="../js/modal.js"></script>
<script>
function editStudent(s) {
    document.getElementById('editId').value = s.id;
    document.getElementById('editStudentId').value = s.student_id;
    document.getElementById('editName').value = s.full_name;
    document.getElementById('editCourse').value = s.course;
    document.getElementById('editYear').value = s.year_level;
    document.getElementById('editEmail').value = s.email || '';
    document.getElementById('editStatus').value = s.status;
    openModal('editModal');
}

function viewStudent(s) {
    alert(`ID: ${s.student_id}\nName: ${s.full_name}\nCourse: ${s.course}\nYear: ${s.year_level}\nStatus: ${s.status}`);
}

function deleteStudent(id, name) {
    if (confirm(`Delete student "${name}"? This cannot be undone.`)) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>
</body>
</html>

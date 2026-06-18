<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../includes/config.php';

$pageTitle = 'Faculty Management';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $fid    = sanitize($conn, $_POST['faculty_id']);
        $name   = sanitize($conn, $_POST['full_name']);
        $dept   = (int)$_POST['department_id'];
        $pos    = sanitize($conn, $_POST['position']);
        $email  = sanitize($conn, $_POST['email']);
        $status = sanitize($conn, $_POST['status']);

        if ($action === 'add') {
            $conn->query("INSERT INTO faculty (faculty_id, full_name, department_id, position, email, status)
                          VALUES ('$fid','$name',$dept,'$pos','$email','$status')");
            logActivity($conn, "Faculty account created: $name");
            $msg = 'success:Faculty added.';
        } else {
            $id = (int)$_POST['id'];
            $conn->query("UPDATE faculty SET faculty_id='$fid', full_name='$name', department_id=$dept,
                          position='$pos', email='$email', status='$status' WHERE id=$id");
            $msg = 'success:Faculty updated.';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM faculty WHERE id=$id");
        $msg = 'success:Faculty deleted.';
    }
    header('Location: faculty.php?msg=' . urlencode($msg));
    exit();
}

if (isset($_GET['msg'])) $msg = $_GET['msg'];

$search = sanitize($conn, $_GET['q'] ?? '');
$where = $search ? "WHERE f.full_name LIKE '%$search%' OR d.dept_code LIKE '%$search%'" : '';

$faculty = $conn->query("
    SELECT f.*, d.dept_code
    FROM faculty f
    LEFT JOIN departments d ON f.department_id = d.id
    $where
    ORDER BY f.faculty_id
");

$depts = $conn->query("SELECT id, dept_code, dept_name FROM departments WHERE status='Active' ORDER BY dept_code");
$dept_arr = [];
while ($d = $depts->fetch_assoc()) $dept_arr[] = $d;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Faculty Management - ESTI CGMS</title>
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
            <div class="alert alert-<?= $type === 'success' ? 'success' : 'danger' ?>"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($text) ?></div>
            <?php endif; ?>

            <div class="page-header">
                <div>
                    <h2>Faculty Management</h2>
                    <div class="breadcrumb"><i class="fas fa-home"></i> <a href="dashboard.php">Admin</a> / <a href="#">Faculty</a> / List</div>
                </div>
                <button class="btn-primary" onclick="openModal('addModal')"><i class="fas fa-briefcase"></i> Add Faculty</button>
            </div>

            <form method="GET">
            <div class="filter-bar">
                <div class="search-box" style="flex:1">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" placeholder="Search by Name or Department..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Search</button>
            </div>
            </form>

            <div class="data-card">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Department</th>
                            <th>Position</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($f = $faculty->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($f['faculty_id']) ?></td>
                            <td><?= htmlspecialchars($f['full_name']) ?></td>
                            <td><?= htmlspecialchars($f['dept_code'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($f['position']) ?></td>
                            <td><span class="badge badge-<?= strtolower($f['status']) ?>"><?= $f['status'] ?></span></td>
                            <td>
                                <div class="actions">
                                    <button class="btn-icon btn-view" onclick="viewFaculty(<?= htmlspecialchars(json_encode($f)) ?>)" title="View"><i class="fas fa-eye"></i></button>
                                    <button class="btn-icon btn-edit" onclick="editFaculty(<?= htmlspecialchars(json_encode($f)) ?>)" title="Edit"><i class="fas fa-pen"></i></button>
                                    <button class="btn-icon btn-delete" onclick="deleteFaculty(<?= $f['id'] ?>, '<?= htmlspecialchars($f['full_name']) ?>')" title="Delete"><i class="fas fa-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div style="text-align:center;padding:16px;font-size:11px;color:var(--text-muted);">©EducationalSystemsTechnologicalInstitute. All rights reserved.</div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal-overlay" id="addModal">
<div class="modal">
    <div class="modal-header">
        <h3><i class="fas fa-user-tie" style="color:var(--primary)"></i> Add Faculty</h3>
        <button class="modal-close" onclick="closeModal('addModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
    <input type="hidden" name="action" value="add">
    <div class="modal-body">
        <div class="form-row-2">
            <div class="form-group">
                <label>Faculty ID *</label>
                <input type="text" name="faculty_id" required placeholder="e.g. F0008">
            </div>
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name" required placeholder="Full name">
            </div>
        </div>
        <div class="form-group">
            <label>Department *</label>
            <select name="department_id" required>
                <option value="">Select Department</option>
                <?php foreach ($dept_arr as $d): ?>
                <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['dept_code'] . ' - ' . $d['dept_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row-2">
            <div class="form-group">
                <label>Position *</label>
                <select name="position" required>
                    <option value="Instructor">Instructor</option>
                    <option value="Assistant Professor">Assistant Professor</option>
                    <option value="Associate Professor">Associate Professor</option>
                    <option value="Professor">Professor</option>
                    <option value="Dean">Dean</option>
                </select>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" placeholder="faculty@esti.edu.ph">
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save Faculty</button>
    </div>
    </form>
</div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
<div class="modal">
    <div class="modal-header">
        <h3><i class="fas fa-edit" style="color:var(--primary)"></i> Edit Faculty</h3>
        <button class="modal-close" onclick="closeModal('editModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
    <input type="hidden" name="action" value="edit">
    <input type="hidden" name="id" id="editId">
    <div class="modal-body">
        <div class="form-row-2">
            <div class="form-group">
                <label>Faculty ID *</label>
                <input type="text" name="faculty_id" id="editFId" required>
            </div>
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name" id="editName" required>
            </div>
        </div>
        <div class="form-group">
            <label>Department *</label>
            <select name="department_id" id="editDept">
                <?php foreach ($dept_arr as $d): ?>
                <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['dept_code'] . ' - ' . $d['dept_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row-2">
            <div class="form-group">
                <label>Position *</label>
                <select name="position" id="editPos">
                    <option value="Instructor">Instructor</option>
                    <option value="Assistant Professor">Assistant Professor</option>
                    <option value="Associate Professor">Associate Professor</option>
                    <option value="Professor">Professor</option>
                    <option value="Dean">Dean</option>
                </select>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" id="editStatus">
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" id="editEmail">
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Update Faculty</button>
    </div>
    </form>
</div>
</div>

<form method="POST" id="deleteForm" style="display:none">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId">
</form>

<script src="../js/modal.js"></script>
<script>
function editFaculty(f) {
    document.getElementById('editId').value = f.id;
    document.getElementById('editFId').value = f.faculty_id;
    document.getElementById('editName').value = f.full_name;
    document.getElementById('editDept').value = f.department_id || '';
    document.getElementById('editPos').value = f.position;
    document.getElementById('editEmail').value = f.email || '';
    document.getElementById('editStatus').value = f.status;
    openModal('editModal');
}
function viewFaculty(f) {
    alert(`ID: ${f.faculty_id}\nName: ${f.full_name}\nDepartment: ${f.dept_code || 'N/A'}\nPosition: ${f.position}\nEmail: ${f.email || 'N/A'}\nStatus: ${f.status}`);
}
function deleteFaculty(id, name) {
    if (confirm(`Delete faculty "${name}"?`)) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>
</body>
</html>

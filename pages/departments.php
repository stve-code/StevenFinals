<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../includes/config.php';

$pageTitle = 'Department Management';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $code   = sanitize($conn, $_POST['dept_code']);
        $name   = sanitize($conn, $_POST['dept_name']);
        $chair  = sanitize($conn, $_POST['chairperson']);
        $status = sanitize($conn, $_POST['status']);

        if ($action === 'add') {
            $conn->query("INSERT INTO departments (dept_code, dept_name, chairperson, status) VALUES ('$code','$name','$chair','$status')");
            $msg = 'success:Department added.';
        } else {
            $id = (int)$_POST['id'];
            $conn->query("UPDATE departments SET dept_code='$code', dept_name='$name', chairperson='$chair', status='$status' WHERE id=$id");
            $msg = 'success:Department updated.';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM departments WHERE id=$id");
        $msg = 'success:Department deleted.';
    }
    header('Location: departments.php?msg=' . urlencode($msg));
    exit();
}

if (isset($_GET['msg'])) $msg = $_GET['msg'];

$departments = $conn->query("SELECT * FROM departments ORDER BY dept_code");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Department Management - ESTI CGMS</title>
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
                    <h2>Department Management</h2>
                    <div class="breadcrumb"><i class="fas fa-home"></i> <a href="dashboard.php">Admin</a> / <a href="#">Department</a> / List</div>
                </div>
                <button class="btn-primary" onclick="openModal('addModal')"><i class="fas fa-briefcase"></i> Add Department</button>
            </div>

            <div class="data-card">
                <table>
                    <thead>
                        <tr>
                            <th>Department Code</th>
                            <th>Department Name</th>
                            <th>Chairperson</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($d = $departments->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($d['dept_code']) ?></strong></td>
                            <td><?= htmlspecialchars($d['dept_name']) ?></td>
                            <td><?= htmlspecialchars($d['chairperson']) ?></td>
                            <td><span class="badge badge-<?= strtolower($d['status']) ?>"><?= $d['status'] ?></span></td>
                            <td>
                                <div class="actions">
                                    <button class="btn-icon btn-edit" onclick="editDept(<?= htmlspecialchars(json_encode($d)) ?>)" title="Edit"><i class="fas fa-pen"></i></button>
                                    <button class="btn-icon btn-delete" onclick="deleteDept(<?= $d['id'] ?>, '<?= htmlspecialchars($d['dept_code']) ?>')" title="Delete"><i class="fas fa-trash"></i></button>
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
        <h3><i class="fas fa-building" style="color:var(--primary)"></i> Add Department</h3>
        <button class="modal-close" onclick="closeModal('addModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
    <input type="hidden" name="action" value="add">
    <div class="modal-body">
        <div class="form-group">
            <label>Department Code *</label>
            <input type="text" name="dept_code" required placeholder="e.g. BSCS">
        </div>
        <div class="form-group">
            <label>Department Name *</label>
            <input type="text" name="dept_name" required placeholder="Full department name">
        </div>
        <div class="form-group">
            <label>Chairperson</label>
            <input type="text" name="chairperson" placeholder="Prof. Full Name">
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
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save Department</button>
    </div>
    </form>
</div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
<div class="modal">
    <div class="modal-header">
        <h3><i class="fas fa-edit" style="color:var(--primary)"></i> Edit Department</h3>
        <button class="modal-close" onclick="closeModal('editModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
    <input type="hidden" name="action" value="edit">
    <input type="hidden" name="id" id="editId">
    <div class="modal-body">
        <div class="form-group">
            <label>Department Code *</label>
            <input type="text" name="dept_code" id="editCode" required>
        </div>
        <div class="form-group">
            <label>Department Name *</label>
            <input type="text" name="dept_name" id="editName" required>
        </div>
        <div class="form-group">
            <label>Chairperson</label>
            <input type="text" name="chairperson" id="editChair">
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
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Update</button>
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
function editDept(d) {
    document.getElementById('editId').value = d.id;
    document.getElementById('editCode').value = d.dept_code;
    document.getElementById('editName').value = d.dept_name;
    document.getElementById('editChair').value = d.chairperson || '';
    document.getElementById('editStatus').value = d.status;
    openModal('editModal');
}
function deleteDept(id, code) {
    if (confirm(`Delete department "${code}"?`)) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>
</body>
</html>

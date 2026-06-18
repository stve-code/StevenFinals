<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../includes/config.php';

$pageTitle = 'Subject Management';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $code  = sanitize($conn, $_POST['subject_code']);
        $desc  = sanitize($conn, $_POST['subject_desc']);
        $units = (int)$_POST['units'];
        $type  = sanitize($conn, $_POST['type']);
        $status = sanitize($conn, $_POST['status']);

        if ($action === 'add') {
            $conn->query("INSERT INTO subjects (subject_code, subject_desc, units, type, status)
                          VALUES ('$code','$desc',$units,'$type','$status')");
            logActivity($conn, "New subject added: $desc ($code)");
            $msg = 'success:Subject added successfully.';
        } else {
            $id = (int)$_POST['id'];
            $conn->query("UPDATE subjects SET subject_code='$code', subject_desc='$desc', units=$units, type='$type', status='$status' WHERE id=$id");
            $msg = 'success:Subject updated.';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM subjects WHERE id=$id");
        $msg = 'success:Subject deleted.';
    }
    header('Location: subjects.php?msg=' . urlencode($msg));
    exit();
}

if (isset($_GET['msg'])) $msg = $_GET['msg'];

$search = sanitize($conn, $_GET['q'] ?? '');
$where = $search ? "WHERE subject_code LIKE '%$search%' OR subject_desc LIKE '%$search%'" : '';
$subjects = $conn->query("SELECT * FROM subjects $where ORDER BY subject_code");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Subject Management - ESTI CGMS</title>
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
                    <h2>Subject Management</h2>
                    <div class="breadcrumb"><i class="fas fa-home"></i> <a href="dashboard.php">Admin</a> / <a href="#">Subject</a> / List</div>
                </div>
                <button class="btn-primary" onclick="openModal('addModal')"><i class="fas fa-plus"></i> Add Subject</button>
            </div>

            <form method="GET">
            <div class="filter-bar">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" placeholder="Search by Subject Code or Description..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Search</button>
            </div>
            </form>

            <div class="data-card">
                <table>
                    <thead>
                        <tr>
                            <th>Subject Code</th>
                            <th>Subject Description</th>
                            <th>Units</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($s = $subjects->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($s['subject_code']) ?></strong></td>
                            <td><?= htmlspecialchars($s['subject_desc']) ?></td>
                            <td><?= $s['units'] ?></td>
                            <td><?= htmlspecialchars($s['type']) ?></td>
                            <td><span class="badge badge-<?= strtolower($s['status']) ?>"><?= $s['status'] ?></span></td>
                            <td>
                                <div class="actions">
                                    <button class="btn-icon btn-edit" onclick="editSubject(<?= htmlspecialchars(json_encode($s)) ?>)" title="Edit"><i class="fas fa-pen"></i></button>
                                    <button class="btn-icon btn-delete" onclick="deleteSubject(<?= $s['id'] ?>, '<?= htmlspecialchars($s['subject_code']) ?>')" title="Delete"><i class="fas fa-trash"></i></button>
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
        <h3><i class="fas fa-book" style="color:var(--primary)"></i> Add New Subject</h3>
        <button class="modal-close" onclick="closeModal('addModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
    <input type="hidden" name="action" value="add">
    <div class="modal-body">
        <div class="form-row-2">
            <div class="form-group">
                <label>Subject Code *</label>
                <input type="text" name="subject_code" required placeholder="e.g. IT206">
            </div>
            <div class="form-group">
                <label>Units *</label>
                <input type="number" name="units" min="1" max="6" value="3" required>
            </div>
        </div>
        <div class="form-group">
            <label>Subject Description *</label>
            <input type="text" name="subject_desc" required placeholder="Full subject name">
        </div>
        <div class="form-row-2">
            <div class="form-group">
                <label>Type *</label>
                <select name="type" required>
                    <option value="Major">Major</option>
                    <option value="Minor">Minor</option>
                    <option value="GE">GE</option>
                    <option value="PE">PE</option>
                    <option value="Elective">Elective</option>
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
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save Subject</button>
    </div>
    </form>
</div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
<div class="modal">
    <div class="modal-header">
        <h3><i class="fas fa-edit" style="color:var(--primary)"></i> Edit Subject</h3>
        <button class="modal-close" onclick="closeModal('editModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
    <input type="hidden" name="action" value="edit">
    <input type="hidden" name="id" id="editId">
    <div class="modal-body">
        <div class="form-row-2">
            <div class="form-group">
                <label>Subject Code *</label>
                <input type="text" name="subject_code" id="editCode" required>
            </div>
            <div class="form-group">
                <label>Units *</label>
                <input type="number" name="units" id="editUnits" min="1" max="6" required>
            </div>
        </div>
        <div class="form-group">
            <label>Subject Description *</label>
            <input type="text" name="subject_desc" id="editDesc" required>
        </div>
        <div class="form-row-2">
            <div class="form-group">
                <label>Type *</label>
                <select name="type" id="editType">
                    <option value="Major">Major</option>
                    <option value="Minor">Minor</option>
                    <option value="GE">GE</option>
                    <option value="PE">PE</option>
                    <option value="Elective">Elective</option>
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
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Update Subject</button>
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
function editSubject(s) {
    document.getElementById('editId').value = s.id;
    document.getElementById('editCode').value = s.subject_code;
    document.getElementById('editDesc').value = s.subject_desc;
    document.getElementById('editUnits').value = s.units;
    document.getElementById('editType').value = s.type;
    document.getElementById('editStatus').value = s.status;
    openModal('editModal');
}
function deleteSubject(id, code) {
    if (confirm(`Delete subject "${code}"?`)) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>
</body>
</html>

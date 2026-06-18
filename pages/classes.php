<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../includes/config.php';

$pageTitle = 'Class and Section Management';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $class_name = sanitize($conn, $_POST['class_name']);
        $section    = sanitize($conn, $_POST['section']);
        $course     = sanitize($conn, $_POST['course']);
        $year       = sanitize($conn, $_POST['year_level']);
        $adviser_id = (int)$_POST['adviser_id'];
        $status     = sanitize($conn, $_POST['status']);

        if ($action === 'add') {
            $conn->query("INSERT INTO classes (class_name, section, course, year_level, adviser_id, status)
                          VALUES ('$class_name','$section','$course','$year',$adviser_id,'$status')");
            $msg = 'success:Class added successfully.';
        } else {
            $id = (int)$_POST['id'];
            $conn->query("UPDATE classes SET class_name='$class_name', section='$section', course='$course',
                          year_level='$year', adviser_id=$adviser_id, status='$status' WHERE id=$id");
            $msg = 'success:Class updated.';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM classes WHERE id=$id");
        $msg = 'success:Class deleted.';
    }
    header('Location: classes.php?msg=' . urlencode($msg));
    exit();
}

if (isset($_GET['msg'])) $msg = $_GET['msg'];

$search = sanitize($conn, $_GET['q'] ?? '');
$where = $search ? "WHERE c.class_name LIKE '%$search%' OR c.section LIKE '%$search%' OR c.course LIKE '%$search%'" : '';

$classes = $conn->query("
    SELECT c.*, f.full_name as adviser_name,
           (SELECT COUNT(*) FROM students s WHERE s.course = c.course AND s.year_level = c.year_level) as student_count
    FROM classes c
    LEFT JOIN faculty f ON c.adviser_id = f.id
    $where
    ORDER BY c.course, c.section
");

$faculty_list = $conn->query("SELECT id, full_name FROM faculty WHERE status='Active' ORDER BY full_name");
$faculty_arr = [];
while ($f = $faculty_list->fetch_assoc()) $faculty_arr[] = $f;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Class and Section - ESTI CGMS</title>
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
                    <h2>Class and Section</h2>
                    <div class="breadcrumb"><i class="fas fa-home"></i> <a href="dashboard.php">Admin</a> / <a href="#">Class & Section</a> / List</div>
                </div>
                <button class="btn-primary" onclick="openModal('addModal')"><i class="fas fa-plus"></i> Add Class/Section</button>
            </div>

            <form method="GET">
            <div class="filter-bar">
                <div class="search-box" style="flex:1">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" placeholder="Search by Class or Section..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Search</button>
            </div>
            </form>

            <div class="data-card">
                <table>
                    <thead>
                        <tr>
                            <th>Class</th>
                            <th>Section</th>
                            <th>Course</th>
                            <th>Year Level</th>
                            <th>Adviser</th>
                            <th>Students</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($c = $classes->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($c['class_name']) ?></td>
                            <td><?= htmlspecialchars($c['section']) ?></td>
                            <td><?= htmlspecialchars($c['course']) ?></td>
                            <td><?= htmlspecialchars($c['year_level']) ?></td>
                            <td><?= htmlspecialchars($c['adviser_name'] ?? 'N/A') ?></td>
                            <td><?= $c['student_count'] ?></td>
                            <td>
                                <div class="actions">
                                    <button class="btn-icon btn-edit" onclick="editClass(<?= htmlspecialchars(json_encode($c)) ?>)" title="Edit"><i class="fas fa-pen"></i></button>
                                    <button class="btn-icon btn-delete" onclick="deleteClass(<?= $c['id'] ?>, '<?= htmlspecialchars($c['class_name'].' '.$c['section']) ?>')" title="Delete"><i class="fas fa-trash"></i></button>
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
        <h3><i class="fas fa-users" style="color:var(--primary)"></i> Add New Class/Section</h3>
        <button class="modal-close" onclick="closeModal('addModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
    <input type="hidden" name="action" value="add">
    <div class="modal-body">
        <div class="form-row-2">
            <div class="form-group">
                <label>Class Name *</label>
                <input type="text" name="class_name" required placeholder="e.g. BSIT">
            </div>
            <div class="form-group">
                <label>Section *</label>
                <input type="text" name="section" required placeholder="e.g. 2A">
            </div>
        </div>
        <div class="form-row-2">
            <div class="form-group">
                <label>Course *</label>
                <select name="course" required>
                    <option value="">Select</option>
                    <option>BSIT</option><option>BSA</option><option>BEED</option>
                    <option>BSHM</option><option>BSCRIM</option><option>BSBA</option>
                </select>
            </div>
            <div class="form-group">
                <label>Year Level *</label>
                <select name="year_level" required>
                    <option value="">Select</option>
                    <option>1st Year</option><option>2nd Year</option>
                    <option>3rd Year</option><option>4th Year</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Adviser</label>
            <select name="adviser_id">
                <option value="0">-- Select Adviser --</option>
                <?php foreach ($faculty_arr as $f): ?>
                <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['full_name']) ?></option>
                <?php endforeach; ?>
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
    <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save Class</button>
    </div>
    </form>
</div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
<div class="modal">
    <div class="modal-header">
        <h3><i class="fas fa-edit" style="color:var(--primary)"></i> Edit Class</h3>
        <button class="modal-close" onclick="closeModal('editModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
    <input type="hidden" name="action" value="edit">
    <input type="hidden" name="id" id="editId">
    <div class="modal-body">
        <div class="form-row-2">
            <div class="form-group">
                <label>Class Name *</label>
                <input type="text" name="class_name" id="editClass" required>
            </div>
            <div class="form-group">
                <label>Section *</label>
                <input type="text" name="section" id="editSection" required>
            </div>
        </div>
        <div class="form-row-2">
            <div class="form-group">
                <label>Course *</label>
                <select name="course" id="editCourse">
                    <option>BSIT</option><option>BSA</option><option>BEED</option>
                    <option>BSHM</option><option>BSCRIM</option><option>BSBA</option>
                </select>
            </div>
            <div class="form-group">
                <label>Year Level *</label>
                <select name="year_level" id="editYear">
                    <option>1st Year</option><option>2nd Year</option>
                    <option>3rd Year</option><option>4th Year</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Adviser</label>
            <select name="adviser_id" id="editAdviser">
                <option value="0">-- Select Adviser --</option>
                <?php foreach ($faculty_arr as $f): ?>
                <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['full_name']) ?></option>
                <?php endforeach; ?>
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
    <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Update Class</button>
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
function editClass(c) {
    document.getElementById('editId').value = c.id;
    document.getElementById('editClass').value = c.class_name;
    document.getElementById('editSection').value = c.section;
    document.getElementById('editCourse').value = c.course;
    document.getElementById('editYear').value = c.year_level;
    document.getElementById('editAdviser').value = c.adviser_id || 0;
    document.getElementById('editStatus').value = c.status;
    openModal('editModal');
}
function deleteClass(id, name) {
    if (confirm(`Delete class "${name}"?`)) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>
</body>
</html>

<?php
require_once __DIR__ . '/../includes/auth.php';
requireFacultyLogin();
require_once __DIR__ . '/../includes/config.php';

$facultyName = $_SESSION['faculty_name'];
$facultyId   = $_SESSION['faculty_id'];
$faculty     = $conn->query("SELECT * FROM faculty WHERE id = '$facultyId' LIMIT 1")->fetch_assoc();

// Save grade — uses only columns that exist: grade, remarks
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_grade'])) {
    $gradeId  = (int)$_POST['grade_id'];
    $midterm  = $_POST['midterm_grade'] !== '' ? (float)$_POST['midterm_grade'] : null;
    $final    = $_POST['final_grade']   !== '' ? (float)$_POST['final_grade']   : null;

    if ($midterm !== null && $final !== null) {
        $gwa     = round(($midterm + $final) / 2, 2);
        $remarks = $gwa >= 75 ? 'Passed' : 'Failed';
        $conn->query("UPDATE grades SET grade=$gwa, remarks='$remarks' WHERE id=$gradeId");
    }

    // Log activity — activity_log only has (action, created_at)
    $msg = $conn->real_escape_string("Grade updated for grade ID #$gradeId by $facultyName");
    $conn->query("INSERT INTO activity_log (action, created_at) VALUES ('$msg', NOW())");

    header('Location: grades.php' . (isset($_GET['class_id']) ? '?class_id='.$_GET['class_id'] : ''));
    exit();
}

// Get all classes for this faculty — no subject_id join
$allClassesResult = $conn->query("
    SELECT * FROM classes
    WHERE adviser_id = '$facultyId' AND status = 'Active'
    ORDER BY class_name, section
");
$allClassesList = [];
if ($allClassesResult && $allClassesResult->num_rows > 0) {
    while ($row = $allClassesResult->fetch_assoc()) {
        $allClassesList[] = $row;
    }
}

// Get all subjects
$allSubjects = $conn->query("SELECT * FROM subjects WHERE status = 'Active' ORDER BY subject_code");
$allSubjectsList = [];
if ($allSubjects && $allSubjects->num_rows > 0) {
    while ($row = $allSubjects->fetch_assoc()) {
        $allSubjectsList[] = $row;
    }
}

// Selected class
$selectedClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$selectedClass   = null;
$gradeRows       = null;

if ($selectedClassId) {
    $selectedClass = $conn->query("
        SELECT * FROM classes WHERE id = $selectedClassId LIMIT 1
    ")->fetch_assoc();

    // grades table columns: id, student_id, subject_id, class_id, grade, remarks, created_at
    $gradeRows = $conn->query("
        SELECT st.id as student_db_id, st.student_id, st.full_name,
               g.id as grade_id, g.grade as gwa, g.remarks
        FROM students st
        LEFT JOIN grades g ON g.student_id = st.id AND g.class_id = $selectedClassId
        WHERE st.status = 'Active'
        ORDER BY st.full_name
    ");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ESTI - Grade Management</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'Poppins',sans-serif; background:#f5f6fa; display:flex; min-height:100vh; }

/* ── Sidebar ── */
.sidebar {
    width:220px; background:linear-gradient(180deg,#1a3a1f,#2e7d32);
    display:flex; flex-direction:column;
    position:fixed; height:100vh; z-index:100;
}
.sidebar-brand {
    padding:14px 16px; display:flex; align-items:center; gap:10px;
    border-bottom:1px solid rgba(255,255,255,0.1);
}
.brand-logo { width:56px; height:56px; border-radius:50%; object-fit:cover; border:2px solid rgba(255,255,255,0.3); flex-shrink:0; }
.brand-name { color:#fff; font-size:15px; font-weight:700; line-height:1.2; }
.brand-sub  { color:rgba(255,255,255,0.55); font-size:8px; line-height:1.4; letter-spacing:0.5px; margin-top:2px; }
.sidebar-divider { border:none; border-top:1px solid rgba(255,255,255,0.1); margin:0; }
.sidebar-portal-label {
    color:rgba(255,255,255,0.9); font-size:12px; font-weight:700;
    letter-spacing:2px; padding:14px 20px 6px; text-transform:uppercase;
}
.nav-item {
    display:flex; align-items:center; gap:12px;
    padding:12px 20px; color:rgba(255,255,255,0.8);
    text-decoration:none; font-size:13px; transition:all 0.2s;
    border-left:3px solid transparent;
}
.nav-item:hover { background:rgba(255,255,255,0.1); color:#fff; }
.nav-item.active { background:rgba(255,255,255,0.15); color:#fff; border-left-color:#fff; }
.nav-item i { width:18px; text-align:center; }
.sidebar-footer { margin-top:auto; }
.faculty-profile {
    padding:12px 16px; display:flex; align-items:center; gap:10px;
    border-top:1px solid rgba(255,255,255,0.1); cursor:pointer;
}
.faculty-avatar {
    width:40px; height:40px; border-radius:50%;
    background:rgba(255,255,255,0.2);
    display:flex; align-items:center; justify-content:center;
    color:#fff; font-size:18px; flex-shrink:0;
}
.faculty-info-name { color:#fff; font-size:12px; font-weight:600; }
.faculty-info-role { color:rgba(255,255,255,0.6); font-size:10px; }
.faculty-chevron   { color:rgba(255,255,255,0.5); font-size:10px; margin-left:auto; }
.sidebar-copy { color:rgba(255,255,255,0.25); font-size:8.5px; text-align:center; padding:8px 12px 12px; line-height:1.5; }

/* ── Main ── */
.main-content { margin-left:220px; flex:1; display:flex; flex-direction:column; }

/* ── Topbar ── */
.topbar {
    background:#fff; padding:10px 24px;
    display:flex; justify-content:space-between; align-items:center;
    box-shadow:0 1px 3px rgba(0,0,0,0.08); position:sticky; top:0; z-index:50;
}
.topbar-left { font-size:18px; color:#777; cursor:pointer; }
.topbar-right { display:flex; align-items:center; gap:10px; }
.tb-chip {
    display:flex; align-items:center; gap:5px;
    background:#f5f5f5; border:1px solid #e8e8e8;
    padding:5px 12px; border-radius:20px; font-size:11px; color:#555; cursor:pointer;
}
.tb-chip i { color:#2e7d32; font-size:10px; }
.tb-notif {
    position:relative; width:34px; height:34px;
    background:#f5f5f5; border:1px solid #e8e8e8; border-radius:50%;
    display:flex; align-items:center; justify-content:center;
    cursor:pointer; color:#555; font-size:13px;
}
.tb-notif-badge {
    position:absolute; top:-3px; right:-3px;
    background:#e53935; color:#fff; font-size:8px;
    width:15px; height:15px; border-radius:50%;
    display:flex; align-items:center; justify-content:center; font-weight:700;
}
.tb-user {
    display:flex; align-items:center; gap:8px;
    background:#f5f5f5; border:1px solid #e8e8e8;
    padding:5px 12px 5px 6px; border-radius:20px; cursor:pointer;
}
.tb-avatar {
    width:26px; height:26px; border-radius:50%;
    background:#2e7d32; display:flex; align-items:center; justify-content:center;
    color:#fff; font-size:11px; flex-shrink:0;
}
.tb-name { font-size:11px; font-weight:600; color:#333; }
.tb-role { font-size:9px; color:#888; }

/* ── Page ── */
.page-content { padding:20px 28px; flex:1; }
.page-header { margin-bottom:20px; }
.page-header h1 { font-size:20px; font-weight:700; color:#1a1a1a; }
.page-header h1 span { font-weight:400; }
.breadcrumb { font-size:11px; color:#aaa; margin-top:3px; }

/* ── Selection ── */
.section-label {
    font-size:12px; font-weight:700; color:#333;
    letter-spacing:0.5px; text-transform:uppercase;
    margin-bottom:12px; padding-bottom:8px;
    border-bottom:1px solid #eee;
}
.selection-grid {
    display:grid; grid-template-columns:1fr 1fr;
    gap:16px; margin-bottom:20px;
}
.sel-panel {
    background:#fff; border-radius:10px;
    box-shadow:0 1px 5px rgba(0,0,0,0.07); overflow:hidden;
}
.sel-panel-title { font-size:14px; font-weight:700; color:#1a1a1a; padding:14px 18px 4px; }
.sel-panel-body  { padding:0 18px 16px; }
.sel-label { font-size:11px; color:#888; margin-bottom:5px; margin-top:10px; font-weight:500; }
.sel-select {
    width:100%; border:1px solid #ddd; border-radius:7px;
    padding:9px 12px; font-family:'Poppins',sans-serif;
    font-size:12px; color:#333; background:#fff;
    cursor:pointer; outline:none; transition:border-color 0.2s;
}
.sel-select:focus { border-color:#2e7d32; }
.btn-apply {
    width:100%; background:#1a1a2e; color:#fff; border:none;
    padding:10px; border-radius:7px; font-family:'Poppins',sans-serif;
    font-size:12px; font-weight:600; cursor:pointer;
    transition:background 0.2s; margin-top:12px;
}
.btn-apply:hover { background:#2e7d32; }

/* ── Grade Grid ── */
.grade-section-label {
    font-size:12px; font-weight:700; color:#333;
    letter-spacing:0.5px; text-transform:uppercase;
    margin-bottom:12px; padding-bottom:8px;
    border-bottom:1px solid #eee;
}
.grade-card {
    background:#fff; border-radius:10px;
    box-shadow:0 1px 5px rgba(0,0,0,0.07); overflow:hidden;
}
table { width:100%; border-collapse:collapse; }
thead tr { background:#1a1a2e; }
th { padding:11px 16px; font-size:11px; font-weight:600; color:#fff; text-align:left; }
td { padding:10px 16px; font-size:12px; border-bottom:1px solid #f0f0f0; color:#333; }
tr:last-child td { border-bottom:none; }
tbody tr:hover td { background:#fafffe; }
.grade-input {
    width:90px; border:1px solid #ddd; border-radius:5px;
    padding:6px 10px; font-family:'Poppins',sans-serif;
    font-size:12px; text-align:center; outline:none;
    transition:border-color 0.2s; background:#f9f9f9;
}
.grade-input:focus { border-color:#2e7d32; background:#fff; }
.gwa-cell { font-weight:700; color:#333; }
.btn-save {
    background:#2e7d32; color:#fff; border:none;
    padding:7px 20px; border-radius:5px;
    font-family:'Poppins',sans-serif; font-size:11px;
    font-weight:600; cursor:pointer; transition:background 0.2s; width:100%;
}
.btn-save:hover { background:#1b5e20; }
.no-data { text-align:center; padding:40px; color:#ccc; font-size:12px; }
.no-data i { display:block; font-size:28px; margin-bottom:8px; color:#ddd; }
.page-footer { text-align:center; padding:14px; font-size:10px; color:#bbb; }

.class-info-bar {
    background:#e8f5e9; border:1px solid #c8e6c9; border-radius:8px;
    padding:10px 16px; margin-bottom:16px; font-size:12px; color:#2e7d32;
    display:flex; gap:20px; align-items:center;
}
.class-info-bar b { color:#1b5e20; }
</style>
</head>
<body>

<!-- ── Sidebar ── -->
<div class="sidebar">
    <div class="sidebar-brand">
        <img src="../assets/ESTI LOGO.jpg" alt="ESTI" class="brand-logo">
        <div>
            <div class="brand-name">ESTI</div>
            <div class="brand-sub">COLLEGE GRADING<br>MANAGEMENT SYSTEM</div>
        </div>
    </div>
    <hr class="sidebar-divider">
    <div class="sidebar-portal-label">Faculty Portal</div>
    <nav>
        <a href="dashboard.php" class="nav-item">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <a href="grades.php" class="nav-item active">
            <i class="fas fa-user-graduate"></i> Grade Management
        </a>
        <a href="../logout.php" class="nav-item">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="faculty-profile">
            <div class="faculty-avatar"><i class="fas fa-user"></i></div>
            <div class="faculty-info">
                <div class="faculty-info-name">Prof. <?= htmlspecialchars($facultyName) ?></div>
                <div class="faculty-info-role"><?= htmlspecialchars($faculty['position'] ?? 'Instructor') ?></div>
            </div>
            <i class="fas fa-chevron-up faculty-chevron"></i>
        </div>
        <div class="sidebar-copy">© 2024 Educational Systems<br>Technological Institute<br>All rights reserved.</div>
    </div>
</div>

<!-- ── Main ── -->
<div class="main-content">
    <div class="topbar">
        <div class="topbar-left"><i class="fas fa-bars"></i></div>
        <div class="topbar-right">
            <div class="tb-chip">
                <i class="fas fa-user"></i>
                <?= htmlspecialchars($faculty['faculty_id'] ?? '') ?>
            </div>
            <div class="tb-chip">
                <i class="fas fa-calendar-alt"></i>
                2nd Semester, SY 2023–2024
                <i class="fas fa-chevron-down" style="font-size:9px;color:#aaa;"></i>
            </div>
            <div class="tb-notif">
                <i class="fas fa-bell"></i>
            </div>
            <div class="tb-user">
                <div class="tb-avatar"><i class="fas fa-user"></i></div>
                <div>
                    <div class="tb-name">Prof. <?= htmlspecialchars($facultyName) ?></div>
                    <div class="tb-role"><?= htmlspecialchars($faculty['position'] ?? 'Instructor') ?></div>
                </div>
                <i class="fas fa-chevron-down" style="font-size:9px;color:#aaa;margin-left:4px;"></i>
            </div>
        </div>
    </div>

    <div class="page-content">
        <div class="page-header">
            <h1>Grade Management: <span>Select &amp; Edit Grades</span></h1>
            <div class="breadcrumb">Home / Grade Management</div>
        </div>

        <!-- Class Selection -->
        <div class="section-label">Class Selection</div>
        <div class="selection-grid">

            <!-- By Class -->
            <div class="sel-panel">
                <div class="sel-panel-title">By Class ID/Section</div>
                <div class="sel-panel-body">
                    <div class="sel-label">Current Semester SY 2023-2024</div>
                    <form method="GET" action="">
                        <select name="semester" class="sel-select" style="margin-bottom:8px;">
                            <option>2nd Semester</option>
                            <option>1st Semester</option>
                        </select>
                        <div class="sel-label">Select Class ID/Section</div>
                        <select name="class_id" class="sel-select">
                            <option value="">Select Class ID/Section...</option>
                            <?php foreach ($allClassesList as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $selectedClassId == $c['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['class_name'].' ['.$c['section'].'] - '.$c['course'].' '.$c['year_level']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn-apply">Apply Selection</button>
                    </form>
                </div>
            </div>

            <!-- By Subject -->
            <div class="sel-panel">
                <div class="sel-panel-title">By Assigned Subject</div>
                <div class="sel-panel-body">
                    <div class="sel-label">Select Subject</div>
                    <form method="GET" action="">
                        <select name="subject_id" class="sel-select">
                            <option value="">Select Subject...</option>
                            <?php foreach ($allSubjectsList as $s): ?>
                            <option value="<?= $s['id'] ?>">
                                <?= htmlspecialchars($s['subject_code'].' — '.$s['subject_desc']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn-apply">Apply Selection</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Grade Input Grid -->
        <div class="grade-section-label">Grade Input Grid</div>

        <?php if ($selectedClass && $gradeRows): ?>

        <!-- Class info bar -->
        <div class="class-info-bar">
            <span><b>Class:</b> <?= htmlspecialchars($selectedClass['class_name']) ?></span>
            <span><b>Section:</b> <?= htmlspecialchars($selectedClass['section']) ?></span>
            <span><b>Course:</b> <?= htmlspecialchars($selectedClass['course']) ?></span>
            <span><b>Year Level:</b> <?= htmlspecialchars($selectedClass['year_level']) ?></span>
        </div>

        <div class="grade-card">
            <table>
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Midterm Grade</th>
                        <th>Final Grade</th>
                        <th>Computed GWA</th>
                        <th>Remarks</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $hasRows = false;
                while ($row = $gradeRows->fetch_assoc()):
                    $hasRows = true;

                    // Auto-create grade record if none exists
                    if (!$row['grade_id']) {
                        $conn->query("INSERT INTO grades (student_id, class_id, subject_id)
                            VALUES ({$row['student_db_id']}, $selectedClassId, NULL)");
                        $row['grade_id'] = $conn->insert_id;
                    }

                    $gwa     = $row['gwa'] ?? null;
                    $remarks = $gwa !== null ? ($gwa >= 75 ? 'Passed' : 'Failed') : '—';
                ?>
                <tr>
                    <td><?= htmlspecialchars($row['student_id']) ?></td>
                    <td><?= htmlspecialchars($row['full_name']) ?></td>
                    <form method="POST" style="display:contents;">
                        <input type="hidden" name="grade_id" value="<?= $row['grade_id'] ?>">
                        <td>
                            <input type="number" name="midterm_grade" class="grade-input"
                                   value=""
                                   min="0" max="100" step="0.01" placeholder="0–100"
                                   oninput="computeGWA(this, <?= $row['grade_id'] ?>)">
                        </td>
                        <td>
                            <input type="number" name="final_grade" class="grade-input"
                                   value=""
                                   min="0" max="100" step="0.01" placeholder="0–100"
                                   oninput="computeGWA(this, <?= $row['grade_id'] ?>)">
                        </td>
                        <td class="gwa-cell" id="gwa_<?= $row['grade_id'] ?>">
                            <?= $gwa !== null ? number_format($gwa, 2) : '—' ?>
                        </td>
                        <td id="remarks_<?= $row['grade_id'] ?>">
                            <?= $remarks ?>
                        </td>
                        <td>
                            <button type="submit" name="save_grade" class="btn-save">Save</button>
                        </td>
                    </form>
                </tr>
                <?php endwhile; ?>
                <?php if (!$hasRows): ?>
                <tr><td colspan="7" class="no-data">No students found for this class.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php else: ?>
        <div class="grade-card">
            <div class="no-data">
                <i class="fas fa-graduation-cap"></i>
                Select a class above to view and edit grades.
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="page-footer">©2024 Educational Systems Technological Institute. All rights reserved.</div>
</div>

<script>
function computeGWA(input, gradeId) {
    const row    = input.closest('tr');
    const inputs = row.querySelectorAll('input[type="number"]');
    const mid    = parseFloat(inputs[0].value) || 0;
    const fin    = parseFloat(inputs[1].value) || 0;
    const gwaEl  = document.getElementById('gwa_'     + gradeId);
    const remEl  = document.getElementById('remarks_' + gradeId);
    if (mid > 0 && fin > 0) {
        const gwa = ((mid + fin) / 2).toFixed(2);
        gwaEl.textContent = gwa;
        remEl.textContent = parseFloat(gwa) >= 75 ? 'Passed' : 'Failed';
    } else {
        gwaEl.textContent = '—';
        remEl.textContent = '—';
    }
}
</script>
</body>
</html>
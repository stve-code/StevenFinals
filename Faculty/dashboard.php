<?php
require_once __DIR__ . '/../includes/auth.php';
requireFacultyLogin();
require_once __DIR__ . '/../includes/config.php';

$facultyName = $_SESSION['faculty_name'];
$facultyId   = $_SESSION['faculty_id'];

// Get faculty info
$faculty = $conn->query("SELECT * FROM faculty WHERE id = '$facultyId' LIMIT 1")->fetch_assoc();

// Get assigned classes (no subject_id join — classes table doesn't have it)
$classResult = $conn->query("
    SELECT * FROM classes
    WHERE adviser_id = '$facultyId' AND status = 'Active'
    ORDER BY class_name, section
");
$totalClasses = $classResult ? $classResult->num_rows : 0;

// Store classes in array so we can reuse without data_seek issues
$classesList = [];
if ($classResult && $classResult->num_rows > 0) {
    while ($row = $classResult->fetch_assoc()) {
        $classesList[] = $row;
    }
}

// Total students taught (grades table has no midterm/final, just grade)
$totalStudentsResult = $conn->query("
    SELECT COUNT(DISTINCT g.student_id) as total
    FROM grades g
    INNER JOIN classes c ON g.class_id = c.id
    WHERE c.adviser_id = '$facultyId'
");
$totalStudents = ($totalStudentsResult && $row = $totalStudentsResult->fetch_assoc()) ? (int)$row['total'] : 0;

// Pending grades = grades with no grade value yet
$pendingResult = $conn->query("
    SELECT COUNT(*) as total FROM grades g
    INNER JOIN classes c ON g.class_id = c.id
    WHERE c.adviser_id = '$facultyId' AND g.grade IS NULL
");
$pendingGrades = ($pendingResult && $row = $pendingResult->fetch_assoc()) ? (int)$row['total'] : 0;

// Recent activities
$activities = $conn->query("SELECT * FROM activity_log ORDER BY created_at DESC LIMIT 5");
$activitiesList = [];
if ($activities && $activities->num_rows > 0) {
    while ($row = $activities->fetch_assoc()) {
        $activitiesList[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ESTI - Faculty Dashboard</title>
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
    padding:14px 16px;
    display:flex; align-items:center; gap:10px;
    border-bottom:1px solid rgba(255,255,255,0.1);
}
.brand-logo {
    width:56px; height:56px; border-radius:50%;
    object-fit:cover; border:2px solid rgba(255,255,255,0.3);
    flex-shrink:0;
}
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
.faculty-chevron { color:rgba(255,255,255,0.5); font-size:10px; margin-left:auto; }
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
.page-content { padding:18px 24px; flex:1; }
.breadcrumb  { font-size:11px; color:#aaa; margin-bottom:4px; }
.page-title  { font-size:21px; font-weight:700; color:#1a1a1a; margin-bottom:16px; }

/* ── Stats grid ── */
.stats-grid {
    display:grid; grid-template-columns:repeat(3,1fr);
    gap:14px; margin-bottom:16px;
}
.scard { border-radius:8px; padding:14px 16px; color:#fff; overflow:hidden; }
.scard-overview { background:#263238; }
.scard-students { background:#1565c0; }
.scard-pending  { background:#b71c1c; }
.scard-title {
    font-size:10px; font-weight:700; letter-spacing:1px;
    text-transform:uppercase; opacity:0.85;
    padding-bottom:8px; border-bottom:1px solid rgba(255,255,255,0.12);
    margin-bottom:10px;
}
.scard-value { font-size:32px; font-weight:700; line-height:1; margin-bottom:2px; }
.scard-sub   { font-size:10px; opacity:0.75; margin-bottom:8px; }
.ov-list { margin-top:6px; }
.ov-item {
    display:flex; align-items:center; gap:8px;
    font-size:10px; opacity:0.85; padding:4px 0;
    border-bottom:1px solid rgba(255,255,255,0.07);
}
.ov-bar-wrap { flex:1; height:4px; background:rgba(255,255,255,0.15); border-radius:2px; }
.ov-bar      { height:100%; border-radius:2px; background:rgba(255,255,255,0.7); }
.students-body { display:flex; align-items:center; gap:14px; margin-top:6px; }
.donut-wrap {
    width:60px; height:60px; border-radius:50%;
    border:6px solid rgba(255,255,255,0.15);
    border-top-color:rgba(255,255,255,0.8);
    flex-shrink:0;
}
.students-stats { font-size:11px; }
.students-stats div { margin-bottom:3px; }
.students-stats b { font-size:14px; }
.pending-thead {
    display:grid; grid-template-columns:2fr 1fr 1fr 1.2fr;
    font-size:9px; opacity:0.6; margin-bottom:2px; gap:4px;
}
.pending-row2 {
    display:grid; grid-template-columns:2fr 1fr 1fr 1.2fr;
    font-size:10px; opacity:0.85;
    padding:3px 0; border-bottom:1px solid rgba(255,255,255,0.08);
    gap:4px; align-items:center;
}
.p-tag {
    background:rgba(255,255,255,0.15);
    padding:1px 6px; border-radius:6px; font-size:9px; width:fit-content;
}

/* ── Classes table ── */
.card {
    background:#fff; border-radius:8px;
    box-shadow:0 1px 4px rgba(0,0,0,0.07); overflow:hidden;
}
.card-header {
    padding:11px 18px; border-bottom:1px solid #f0f0f0;
    display:flex; justify-content:space-between; align-items:center;
}
.card-title { font-size:12px; font-weight:700; color:#333; text-transform:uppercase; letter-spacing:0.5px; }
.filter-sel {
    border:1px solid #ddd; border-radius:5px;
    padding:4px 8px; font-family:'Poppins',sans-serif;
    font-size:10px; color:#555; background:#fff; cursor:pointer;
}
table { width:100%; border-collapse:collapse; }
th {
    background:#fafafa; padding:9px 14px;
    font-size:11px; font-weight:600; color:#666;
    text-align:left; border-bottom:1px solid #eee;
}
td { padding:9px 14px; font-size:11px; border-bottom:1px solid #f5f5f5; color:#444; }
tr:last-child td { border-bottom:none; }
tr:hover td { background:#fafffe; }
.btn-vg {
    background:#1b5e20; color:#fff; border:none;
    padding:4px 10px; border-radius:4px;
    font-family:'Poppins',sans-serif; font-size:10px;
    cursor:pointer; text-decoration:none; margin-right:3px;
    display:inline-block; transition:background 0.2s;
}
.btn-vg:hover { background:#2e7d32; }
.btn-vo {
    background:#fff; color:#2e7d32;
    border:1px solid #2e7d32; padding:4px 10px; border-radius:4px;
    font-family:'Poppins',sans-serif; font-size:10px;
    cursor:pointer; text-decoration:none; display:inline-block;
    transition:all 0.2s;
}
.btn-vo:hover { background:#e8f5e9; }

/* ── Bottom grid ── */
.bottom-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-top:14px; }
.act-item {
    display:flex; align-items:flex-start; gap:8px;
    padding:9px 16px; border-bottom:1px solid #f5f5f5; font-size:11px;
}
.act-bar { width:3px; border-radius:2px; align-self:stretch; flex-shrink:0; min-height:30px; }
.act-bar.green  { background:#2e7d32; }
.act-bar.blue   { background:#1565c0; }
.act-bar.orange { background:#e65100; }
.act-bar.red    { background:#c62828; }
.act-bar.yellow { background:#f9a825; }
.act-text { flex:1; color:#444; line-height:1.5; }
.act-text b { color:#222; }
.due-red    { color:#c62828; font-weight:700; }
.due-orange { color:#e65100; font-weight:700; }
.due-yellow { color:#f9a825; font-weight:700; }
.act-time { color:#bbb; font-size:10px; white-space:nowrap; margin-top:1px; }
.page-footer { text-align:center; padding:14px; font-size:10px; color:#bbb; }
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
        <a href="dashboard.php" class="nav-item active">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <a href="grades.php" class="nav-item">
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
                <?php if ($pendingGrades > 0): ?>
                <span class="tb-notif-badge"><?= $pendingGrades ?></span>
                <?php endif; ?>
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
        <div class="breadcrumb">Home / Dashboard</div>
        <div class="page-title">Dashboard: Faculty Overview</div>

        <!-- Stats -->
        <div class="stats-grid">

            <!-- Overview -->
            <div class="scard scard-overview">
                <div class="scard-title">Overview of Assigned Classes</div>
                <div class="scard-value"><?= $totalClasses ?></div>
                <div class="scard-sub">
                    Total classes &nbsp;·&nbsp; Current Semester (2023-2024)<br>
                    <b><?= $pendingGrades ?></b> Pending Grade Submissions
                </div>
                <div class="ov-list">
                <?php
                $barWidths = [90,75,65,50,35];
                foreach (array_slice($classesList, 0, 5) as $idx => $c):
                    $w = $barWidths[$idx] ?? 30;
                ?>
                <div class="ov-item">
                    <span style="min-width:110px;"><?= htmlspecialchars($c['class_name'].' ['.$c['section'].']') ?></span>
                    <div class="ov-bar-wrap"><div class="ov-bar" style="width:<?= $w ?>%"></div></div>
                </div>
                <?php endforeach; ?>
                </div>
            </div>

            <!-- Students -->
            <div class="scard scard-students">
                <div class="scard-title">Total Students Taught</div>
                <div class="scard-value"><?= number_format($totalStudents) ?></div>
                <div class="scard-sub">Across all sections</div>
                <div class="students-body">
                    <div class="donut-wrap"></div>
                    <div class="students-stats">
                        <div><b><?= $totalStudents ?></b> Active</div>
                        <div><b>0</b> Inactive</div>
                    </div>
                </div>
            </div>

            <!-- Pending -->
            <div class="scard scard-pending">
                <div class="scard-title">Pending Grade Submissions</div>
                <div class="scard-value"><?= $pendingGrades ?></div>
                <div class="scard-sub">Grades due in <b>3 days</b></div>
                <div class="pending-thead">
                    <span>Course [Sec]</span><span>Type</span>
                    <span>Count</span><span>Due Date</span>
                </div>
                <?php foreach (array_slice($classesList, 0, 4) as $c): ?>
                <div class="pending-row2">
                    <span><?= htmlspecialchars($c['class_name'].' ['.$c['section'].']') ?></span>
                    <span class="p-tag">Finals</span>
                    <span>15</span>
                    <span>Oct 15, 2024</span>
                </div>
                <?php endforeach; ?>
            </div>

        </div>

        <!-- Classes Table -->
        <div class="card" style="margin-bottom:14px;">
            <div class="card-header">
                <div class="card-title">My Classes (Active Sections)</div>
                <select class="filter-sel">
                    <option>Filter (current semester) ▾</option>
                    <option>2023-2024</option>
                    <option>2022-2023</option>
                </select>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Course ID/Section</th>
                        <th>Course Name</th>
                        <th>Year Level</th>
                        <th>Students</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($classesList)): ?>
                    <?php foreach ($classesList as $c): ?>
                    <tr>
                        <td><b><?= htmlspecialchars($c['class_name'].' ['.$c['section'].']') ?></b></td>
                        <td><?= htmlspecialchars($c['course'] ?? $c['class_name']) ?></td>
                        <td><?= htmlspecialchars($c['year_level'] ?? '—') ?></td>
                        <td><?= $c['students'] ?? 0 ?></td>
                        <td>
                            <a href="grades.php?class_id=<?= $c['id'] ?>" class="btn-vg">View Grades</a>
                            <a href="grades.php?class_id=<?= $c['id'] ?>" class="btn-vo">View Outlines</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center;padding:24px;color:#ccc;">No classes assigned yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Bottom grid -->
        <div class="bottom-grid">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Recent Activities &amp; Deadlines</div>
                </div>
                <?php
                $barColors = ['green','blue','orange','red','yellow'];
                $dueColors = ['due-red','due-red','due-orange','due-orange','due-yellow'];
                $dueDays   = ['2 days','1 day','1 day','3 days','3 days'];
                if (!empty($activitiesList)):
                    foreach ($activitiesList as $i => $act):
                        $bc  = $barColors[$i % count($barColors)];
                        $dc  = $dueColors[$i % count($dueColors)];
                        $due = $dueDays[$i % count($dueDays)];
                ?>
                <div class="act-item">
                    <div class="act-bar <?= $bc ?>"></div>
                    <div class="act-text">
                        <?= htmlspecialchars($act['action']) ?>
                    </div>
                    <div class="act-time"><?= date('M j', strtotime($act['created_at'])) ?></div>
                </div>
                <?php endforeach; else: ?>
                <div style="padding:20px;text-align:center;color:#ccc;font-size:11px;">No recent activities.</div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <div class="card-title">Upcoming Deadlines</div>
                </div>
                <?php if (!empty($classesList)):
                    foreach ($classesList as $i => $c):
                        $dc  = $dueColors[$i % count($dueColors)];
                        $due = $dueDays[$i % count($dueDays)];
                        $bc  = $barColors[$i % count($barColors)];
                ?>
                <div class="act-item">
                    <div class="act-bar <?= $bc ?>"></div>
                    <div class="act-text">
                        Grade submission for
                        <b><?= htmlspecialchars($c['class_name'].' ['.$c['section'].']') ?></b>
                        due in <span class="<?= $dc ?>"><?= $due ?></span>
                    </div>
                    <div class="act-time">Oct 15</div>
                </div>
                <?php endforeach; else: ?>
                <div style="padding:20px;text-align:center;color:#ccc;font-size:11px;">No upcoming deadlines.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="page-footer">©2024 Educational Systems Technological Institute. All rights reserved.</div>
</div>
</body>
</html>
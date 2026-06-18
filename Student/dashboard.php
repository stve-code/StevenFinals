<?php
require_once __DIR__ . '/../includes/auth.php';
requireStudentLogin();
require_once __DIR__ . '/../includes/config.php';

$studentNo   = $_SESSION['student_no'];
$studentName = $_SESSION['student_name'];

// Fetch student info
$result  = $conn->query("SELECT * FROM students WHERE student_id = '$studentNo' LIMIT 1");
$student = $result->fetch_assoc();

// Fetch grades — grades table has: id, student_id, subject_id, class_id, grade, remarks, created_at
// No midterm_grade or final_grade columns
$gradesList = [];
$gradesResult = $conn->query("
    SELECT g.grade, g.remarks, g.subject_id, g.class_id,
           s.subject_code, s.subject_desc AS subject_name, s.units,
           c.class_name, c.section, c.course, c.year_level
    FROM grades g
    LEFT JOIN subjects s ON g.subject_id = s.id
    LEFT JOIN classes c ON g.class_id = c.id
    JOIN students st ON g.student_id = st.id
    WHERE st.student_id = '$studentNo'
    AND g.grade IS NOT NULL
    ORDER BY s.subject_code
");
if ($gradesResult && $gradesResult->num_rows > 0) {
    while ($row = $gradesResult->fetch_assoc()) {
        $gradesList[] = $row;
    }
}

// Also get classes student is enrolled in (even without grades yet)
$classesResult = $conn->query("
    SELECT DISTINCT c.class_name, c.section, c.course, c.year_level
    FROM grades g
    JOIN classes c ON g.class_id = c.id
    JOIN students st ON g.student_id = st.id
    WHERE st.student_id = '$studentNo'
    LIMIT 1
");
$classInfo = $classesResult ? $classesResult->fetch_assoc() : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ESTI - Student Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'Poppins',sans-serif; background:#f0f2f5; display:flex; min-height:100vh; }

/* ── Sidebar ── */
.sidebar {
    width:220px; background:linear-gradient(180deg,#1b5e20,#2e7d32);
    display:flex; flex-direction:column;
    position:fixed; height:100vh; z-index:100;
}
.sidebar-brand {
    padding:18px 16px; display:flex; align-items:center; gap:10px;
    border-bottom:1px solid rgba(255,255,255,0.1);
}
.brand-logo { width:52px; height:52px; border-radius:50%; object-fit:cover; border:2px solid rgba(255,255,255,0.3); }
.brand-name { color:#fff; font-size:15px; font-weight:700; }
.brand-sub  { color:rgba(255,255,255,0.6); font-size:8px; line-height:1.4; letter-spacing:1px; }
.sidebar-label {
    color:rgba(255,255,255,0.9); font-size:11px; font-weight:700;
    letter-spacing:2px; padding:18px 16px 10px; text-transform:uppercase;
}
.nav-item {
    display:flex; align-items:center; gap:12px;
    padding:13px 20px; color:rgba(255,255,255,0.85);
    text-decoration:none; font-size:13px; transition:all 0.2s;
}
.nav-item:hover, .nav-item.active { background:rgba(255,255,255,0.15); color:#fff; }
.nav-item i { width:18px; text-align:center; font-size:14px; }
.sidebar-footer { margin-top:auto; border-top:1px solid rgba(255,255,255,0.1); padding:8px 0; }
.sidebar-copy { color:rgba(255,255,255,0.3); font-size:9px; text-align:center; padding:8px 12px; line-height:1.5; }

/* ── Main ── */
.main-content { margin-left:220px; flex:1; display:flex; flex-direction:column; }

/* ── Topbar ── */
.topbar {
    background:#fff; padding:10px 28px;
    display:flex; justify-content:flex-end; align-items:center;
    box-shadow:0 1px 4px rgba(0,0,0,0.08); position:sticky; top:0; z-index:50;
}
.topbar-user { display:flex; align-items:center; gap:10px; cursor:pointer; }
.user-avatar {
    width:36px; height:36px; border-radius:50%;
    background:#e0e0e0; display:flex; align-items:center; justify-content:center;
    color:#555; font-size:16px;
}
.user-info { text-align:right; }
.user-name { font-weight:700; color:#222; font-size:13px; }
.user-id   { color:#888; font-size:11px; }
.chevron   { color:#888; font-size:11px; margin-left:2px; }

/* ── Page ── */
.page-content { padding:24px 32px; flex:1; }
.page-toprow {
    display:flex; justify-content:space-between;
    align-items:center; margin-bottom:20px;
}
.breadcrumb { font-size:11px; color:#aaa; }
.btn-print {
    background:#2e7d32; color:#fff; border:none;
    padding:9px 18px; border-radius:7px;
    font-family:'Poppins',sans-serif; font-size:12px;
    font-weight:600; cursor:pointer;
    display:flex; align-items:center; gap:8px;
    text-decoration:none; transition:background 0.2s;
}
.btn-print:hover { background:#1b5e20; }

/* ── Student Info Bar ── */
.student-info-bar {
    background:#fff; border:1px solid #dee2e6; border-radius:8px;
    padding:14px 20px; margin-bottom:16px;
    display:grid; grid-template-columns:repeat(4,1fr); gap:12px;
}
.info-item label { font-size:10px; color:#888; text-transform:uppercase; letter-spacing:0.5px; display:block; margin-bottom:3px; }
.info-item span  { font-size:13px; font-weight:600; color:#222; }

/* ── Report Card ── */
.report-card {
    background:#fff; border-radius:4px;
    border:1px solid #dee2e6; overflow:hidden;
}

/* Report Header */
.report-header {
    padding:20px 24px 16px;
    display:flex; align-items:center; gap:16px;
    border-bottom:2px solid #dee2e6;
}
.report-logo { width:70px; height:70px; border-radius:50%; object-fit:cover; flex-shrink:0; }
.report-header-text { text-align:center; flex:1; }
.report-header-text h2 {
    font-size:15px; font-weight:700; color:#1b5e20;
    text-transform:uppercase; letter-spacing:0.5px;
}
.report-header-text h3 {
    font-size:12px; font-weight:600; color:#333;
    margin-top:2px; text-transform:uppercase;
}
.rpt-title { font-size:13px; font-weight:700; color:#222; margin-top:6px; text-transform:uppercase; }
.rpt-sem   { font-size:11px; color:#888; margin-top:2px; }

/* Student details in report */
.rpt-student-info {
    display:grid; grid-template-columns:1fr 1fr;
    gap:4px 24px; padding:12px 24px;
    border-bottom:1px solid #dee2e6;
    font-size:11px; color:#444;
}
.rpt-student-info span b { color:#222; }

/* ── Grade Table ── */
.grade-table { width:100%; border-collapse:collapse; }
.grade-table th {
    background:#f8f9fa; padding:10px 14px;
    font-size:11px; font-weight:700; color:#333;
    text-align:left;
    border-top:2px solid #dee2e6;
    border-bottom:2px solid #dee2e6;
    border-right:1px solid #dee2e6;
    text-transform:uppercase; letter-spacing:0.3px;
}
.grade-table th:last-child { border-right:none; }
.grade-table td {
    padding:10px 14px; font-size:12px;
    border-bottom:1px solid #dee2e6;
    border-right:1px solid #dee2e6;
    color:#333;
}
.grade-table td:last-child { border-right:none; }
.grade-table tbody tr:last-child td { border-bottom:2px solid #dee2e6; }
.grade-table tbody tr:hover td { background:#f8faf8; }
.badge-passed { background:#e8f5e9; color:#2e7d32; padding:2px 8px; border-radius:10px; font-size:10px; font-weight:700; }
.badge-failed { background:#ffebee; color:#c62828; padding:2px 8px; border-radius:10px; font-size:10px; font-weight:700; }
.badge-pending { background:#fff8e1; color:#f57f17; padding:2px 8px; border-radius:10px; font-size:10px; font-weight:700; }

/* ── Dashed Divider ── */
.dash-divider { border:none; border-top:1px dashed #aaa; margin:16px 24px; }

/* ── Signature ── */
.signature-area {
    padding:16px 32px 12px;
    display:flex; justify-content:space-between; align-items:flex-end;
}
.sig-block { text-align:center; }
.sig-line  { width:160px; border-bottom:1px solid #333; margin-bottom:5px; }
.sig-label { font-size:11px; color:#555; }
.sig-logo  { width:60px; height:60px; border-radius:50%; object-fit:cover; }

/* ── Generated Line ── */
.generated-line {
    text-align:center; padding:8px 16px 16px;
    font-size:11px; color:#555; font-style:italic;
}

/* ── Footer ── */
.page-footer { text-align:center; padding:14px; font-size:10px; color:#aaa; }

/* ── Print ── */
@media print {
    .sidebar, .topbar, .btn-print, .no-print { display:none !important; }
    .main-content { margin-left:0; }
    .page-content { padding:0; }
    body { background:#fff; }
    .report-card { box-shadow:none; border:none; border-radius:0; }
    .student-info-bar { border:none; }
}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-brand">
        <img src="../assets/ESTI LOGO.jpg" alt="ESTI" class="brand-logo">
        <div>
            <div class="brand-name">ESTI</div>
            <div class="brand-sub">COLLEGE GRADING<br>MANAGEMENT SYSTEM</div>
        </div>
    </div>
    <div class="sidebar-label">Student Portal</div>
    <nav>
        <a href="dashboard.php" class="nav-item active">
            <i class="fas fa-user-graduate"></i> Student Grades
        </a>
        <a href="../logout.php" class="nav-item">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="sidebar-copy">
            ©Educational Systems Technological<br>Institute. All rights reserved.
        </div>
    </div>
</div>

<!-- Main -->
<div class="main-content">

    <!-- Topbar -->
    <div class="topbar">
        <div class="topbar-user">
            <div class="user-info">
                <div class="user-name">Welcome, <?= htmlspecialchars(strtoupper($studentName)) ?>!</div>
                <div class="user-id">[Student ID: <?= htmlspecialchars($studentNo) ?>]</div>
            </div>
            <div class="user-avatar"><i class="fas fa-user"></i></div>
            <i class="fas fa-chevron-down chevron"></i>
        </div>
    </div>

    <!-- Page Content -->
    <div class="page-content">

        <!-- Breadcrumb + Print -->
        <div class="page-toprow no-print">
            <div class="breadcrumb">Home / Grade Management</div>
            <a href="javascript:window.print()" class="btn-print">
                <i class="fas fa-print"></i> PRINT OFFICIAL REPORT
            </a>
        </div>

        <!-- Student Info Bar -->
        <div class="student-info-bar no-print">
            <div class="info-item">
                <label>Student Name</label>
                <span><?= htmlspecialchars($student['full_name'] ?? $studentName) ?></span>
            </div>
            <div class="info-item">
                <label>Student ID</label>
                <span><?= htmlspecialchars($studentNo) ?></span>
            </div>
            <div class="info-item">
                <label>Course</label>
                <span><?= htmlspecialchars($student['course'] ?? $classInfo['course'] ?? '—') ?></span>
            </div>
            <div class="info-item">
                <label>Year Level</label>
                <span><?= htmlspecialchars($student['year_level'] ?? $classInfo['year_level'] ?? '—') ?></span>
            </div>
        </div>

        <!-- Report Card -->
        <div class="report-card">

            <!-- Header -->
            <div class="report-header">
                <img src="../assets/ESTI LOGO.jpg" alt="ESTI" class="report-logo">
                <div class="report-header-text">
                    <h2>Educational Systems Technological Institute</h2>
                    <h3>College Grading Management System</h3>
                    <div class="rpt-title">Official Student Grades Report</div>
                    <div class="rpt-sem">Current Semester: 2nd Semester, SY 2023-2024</div>
                </div>
                <img src="../assets/ESTI LOGO.jpg" alt="ESTI" class="report-logo">
            </div>

            <!-- Student details inside report -->
            <div class="rpt-student-info">
                <span><b>Name:</b> <?= htmlspecialchars(strtoupper($student['full_name'] ?? $studentName)) ?></span>
                <span><b>Course:</b> <?= htmlspecialchars($student['course'] ?? $classInfo['course'] ?? '—') ?></span>
                <span><b>Student ID:</b> <?= htmlspecialchars($studentNo) ?></span>
                <span><b>Year Level:</b> <?= htmlspecialchars($student['year_level'] ?? $classInfo['year_level'] ?? '—') ?></span>
            </div>

            <!-- Grade Table -->
            <table class="grade-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Subject Code</th>
                        <th>Subject Title</th>
                        <th>Units</th>
                        <th>Grade</th>
                        <th>Remarks</th>
                        <th>Academic Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $totalUnits = 0;
                $totalGrade = 0;
                $gradeCount = 0;
                $allPassed  = true;

                if (!empty($gradesList)):
                    foreach ($gradesList as $i => $g):
                        $grade   = $g['grade'] !== null ? (float)$g['grade'] : null;
                        $remarks = $g['remarks'] ?? ($grade !== null ? ($grade >= 75 ? 'Passed' : 'Failed') : 'Pending');
                        $units   = $g['units'] ?? 3;
                        if ($grade !== null) {
                            $totalUnits += $units;
                            $totalGrade += $grade;
                            $gradeCount++;
                            if ($grade < 75) $allPassed = false;
                        }
                        $subjectCode = $g['subject_code'] ?? '—';
                        $subjectName = $g['subject_name'] ?? ('Class: '.$g['class_name'].' ['.$g['section'].']');
                ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><b><?= htmlspecialchars($subjectCode) ?></b></td>
                    <td><?= htmlspecialchars($subjectName) ?></td>
                    <td style="text-align:center;"><?= $units ?></td>
                    <td style="text-align:center;font-weight:700;">
                        <?= $grade !== null ? number_format($grade, 2) : '—' ?>
                    </td>
                    <td>
                        <?php if ($remarks === 'Passed'): ?>
                            <span class="badge-passed">Passed</span>
                        <?php elseif ($remarks === 'Failed'): ?>
                            <span class="badge-failed">Failed</span>
                        <?php else: ?>
                            <span class="badge-pending">Pending</span>
                        <?php endif; ?>
                    </td>
                    <td>Regular</td>
                </tr>
                <?php endforeach; else: ?>
                <tr>
                    <td colspan="7" style="text-align:center;padding:30px;color:#aaa;font-size:12px;">
                        <i class="fas fa-graduation-cap" style="font-size:24px;display:block;margin-bottom:8px;color:#ddd;"></i>
                        No grades available yet. Grades will appear here once submitted by your faculty.
                    </td>
                </tr>
                <?php endif; ?>
                </tbody>
            </table>

            <!-- Summary -->
            <?php if ($gradeCount > 0):
                $avgGrade = $totalGrade / $gradeCount;
            ?>
            <table style="width:100%;border-collapse:collapse;">
                <tr>
                    <td style="width:33%;text-align:center;padding:12px 14px;
                        border-bottom:1px solid #dee2e6;border-right:1px solid #dee2e6;
                        font-weight:700;font-size:12px;color:#333;">
                        TOTAL UNITS ENROLLED: <?= $totalUnits ?>
                    </td>
                    <td style="width:33%;text-align:center;padding:12px 14px;
                        border-bottom:1px solid #dee2e6;border-right:1px solid #dee2e6;
                        font-weight:700;font-size:12px;color:#333;">
                        GENERAL WEIGHTED AVERAGE (GWA)
                    </td>
                    <td style="width:34%;text-align:center;padding:12px 14px;
                        border-bottom:1px solid #dee2e6;
                        font-weight:700;font-size:16px;color:#1b5e20;">
                        <?= number_format($avgGrade, 2) ?>
                    </td>
                </tr>
                <tr>
                    <td style="text-align:center;padding:12px 14px;
                        border-right:1px solid #dee2e6;
                        border-bottom:2px solid #dee2e6;
                        font-size:11px;color:#666;">
                        Semester: 2nd Semester, SY 2023-2024
                    </td>
                    <td style="text-align:center;padding:12px 14px;
                        border-right:1px solid #dee2e6;
                        border-bottom:2px solid #dee2e6;
                        font-weight:700;font-size:12px;color:#333;">
                        GENERAL ACADEMIC STATUS:
                    </td>
                    <td style="text-align:center;padding:12px 14px;
                        border-bottom:2px solid #dee2e6;
                        font-weight:700;font-size:13px;">
                        <?php if ($allPassed): ?>
                            <span class="badge-passed" style="font-size:12px;padding:4px 16px;">PASSED</span>
                        <?php else: ?>
                            <span class="badge-failed" style="font-size:12px;padding:4px 16px;">FAILED</span>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
            <?php endif; ?>

            <!-- Dashed Divider -->
            <hr class="dash-divider">

            <!-- Signature -->
            <div class="signature-area">
                <div class="sig-block">
                    <div class="sig-line"></div>
                    <div class="sig-label">"Certified True Copy"</div>
                </div>
                <div class="sig-block">
                    <div class="sig-line"></div>
                    <div class="sig-label">[Registrar Signature Line]</div>
                </div>
                <div>
                    <img src="../assets/ESTI LOGO.jpg" alt="ESTI" class="sig-logo">
                </div>
                <div class="sig-block">
                    <div class="sig-line"></div>
                    <div class="sig-label">[School Dean Signature Line]</div>
                </div>
            </div>

            <!-- Generated Line -->
            <div class="generated-line">
                "This report is generated for [<?= htmlspecialchars(strtoupper($studentName)) ?>] on [<?= date('F j, Y') ?>]."
            </div>

        </div><!-- end report-card -->
    </div><!-- end page-content -->

    <div class="page-footer no-print">
        ©Educational Systems Technological Institute. All rights reserved.
    </div>
</div>

</body>
</html>
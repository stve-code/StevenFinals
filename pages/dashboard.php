<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../includes/config.php';

$pageTitle = 'Dashboard';

// Stats
$totalStudents  = $conn->query("SELECT COUNT(*) as c FROM students WHERE status='Active'")->fetch_assoc()['c'];
$totalSubjects  = $conn->query("SELECT COUNT(*) as c FROM subjects WHERE status='Active'")->fetch_assoc()['c'];
$totalClasses   = $conn->query("SELECT COUNT(*) as c FROM classes WHERE status='Active'")->fetch_assoc()['c'];
$totalDepts     = $conn->query("SELECT COUNT(*) as c FROM departments WHERE status='Active'")->fetch_assoc()['c'];
$totalFaculty   = $conn->query("SELECT COUNT(*) as c FROM faculty WHERE status='Active'")->fetch_assoc()['c'];

// Recent students
$recentStudents = $conn->query("SELECT * FROM students ORDER BY created_at DESC LIMIT 5");

// Recent activities
$activities = $conn->query("SELECT * FROM activity_log ORDER BY created_at DESC LIMIT 5");

// Grade summary (mock data for demo)
$gradeSummary = [
    ['label' => 'Excellent (90–100)', 'count' => 210, 'pct' => 16.9, 'color' => '#2e7d32'],
    ['label' => 'Very Good (80–89)', 'count' => 345, 'pct' => 27.7, 'color' => '#1565c0'],
    ['label' => 'Good (70–79)',       'count' => 410, 'pct' => 32.9, 'color' => '#e65100'],
    ['label' => 'Satisfactory (60–69)', 'count' => 210, 'pct' => 16.9, 'color' => '#fbc02d'],
    ['label' => 'Below 60',           'count' => 70,  'pct' => 5.6,  'color' => '#c62828'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - ESTI CGMS</title>
<link rel="stylesheet" href="../css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
</head>
<body>
<div class="layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content">
        <?php include '../includes/topbar.php'; ?>
        <div class="page-content">

            <h2 style="font-size:15px;font-weight:600;color:var(--text-muted);margin-bottom:4px;">DASHBOARD</h2>
            <h1 style="font-size:20px;font-weight:700;margin-bottom:20px;">WELCOME, <span style="color:var(--primary)"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator') ?></span></h1>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-users"></i></div>
                    <div class="stat-info">
                        <p><?= number_format($totalStudents) ?></p>
                        <span>Total Students</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-book-open"></i></div>
                    <div class="stat-info">
                        <p><?= $totalSubjects ?></p>
                        <span>Total Subjects</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-chalkboard"></i></div>
                    <div class="stat-info">
                        <p><?= $totalClasses ?></p>
                        <span>Total Classes</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-building"></i></div>
                    <div class="stat-info">
                        <p><?= $totalDepts ?></p>
                        <span>Departments</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon teal"><i class="fas fa-user-tie"></i></div>
                    <div class="stat-info">
                        <p><?= $totalFaculty ?></p>
                        <span>Faculty Members</span>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-header">
                        <div class="chart-title"><i class="fas fa-chart-line"></i> Enrollment Overview</div>
                        <select class="year-select">
                            <option>2023-2024</option>
                            <option>2022-2023</option>
                        </select>
                    </div>
                    <canvas id="enrollmentChart" height="160"></canvas>
                </div>
                <div class="chart-card">
                    <div class="chart-header">
                        <div class="chart-title"><i class="fas fa-chart-pie"></i> Grade Summary</div>
                    </div>
                    <div style="display:flex;align-items:center;gap:20px;">
                        <div style="position:relative;width:160px;flex-shrink:0;">
                            <canvas id="gradeChart" width="160" height="160"></canvas>
                            <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;">
                                <div style="font-size:20px;font-weight:700;"><?= number_format($totalStudents) ?></div>
                                <div style="font-size:10px;color:var(--text-muted)">Students</div>
                            </div>
                        </div>
                        <div class="grade-legend">
                            <?php foreach ($gradeSummary as $g): ?>
                            <div class="legend-item">
                                <div class="legend-dot" style="background:<?= $g['color'] ?>"></div>
                                <span><?= $g['label'] ?></span>
                                <span class="legend-count"><?= $g['count'] ?></span>
                                <span class="legend-pct">(<?= $g['pct'] ?>%)</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom -->
            <div class="bottom-grid">
                <div class="data-card">
                    <div class="data-card-header">
                        <div class="data-card-title"><i class="fas fa-user-graduate"></i> Recent Students</div>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>ID Number</th>
                                <th>Name</th>
                                <th>Course</th>
                                <th>Year Level</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($s = $recentStudents->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($s['student_id']) ?></td>
                                <td><?= htmlspecialchars($s['full_name']) ?></td>
                                <td><?= htmlspecialchars($s['course']) ?></td>
                                <td><?= htmlspecialchars($s['year_level']) ?></td>
                                <td><span class="badge badge-<?= strtolower($s['status']) ?>"><?= $s['status'] ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <div class="data-card">
                    <div class="data-card-header">
                        <div class="data-card-title"><i class="fas fa-bell"></i> Recent Activities</div>
                    </div>
                    <?php
                    $icons = ['fa-user-plus','fa-star','fa-book','fa-user-tie','fa-edit'];
                    $i = 0;
                    while ($act = $activities->fetch_assoc()):
                        $icon = $icons[$i % count($icons)];
                        $time = date('g:i A', strtotime($act['created_at']));
                        $dayDiff = floor((time() - strtotime($act['created_at'])) / 86400);
                        $timeLabel = $dayDiff === 0 ? $time : ($dayDiff === 1 ? 'Yesterday' : date('M j', strtotime($act['created_at'])));
                        $i++;
                    ?>
                    <div class="activity-item">
                        <div class="activity-icon"><i class="fas <?= $icon ?>"></i></div>
                        <div class="activity-text"><?= htmlspecialchars($act['action']) ?></div>
                        <div class="activity-time"><?= $timeLabel ?></div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

        </div>
        <div style="text-align:center;padding:16px;font-size:11px;color:var(--text-muted);">
            ©EducationalSystemsTechnologicalInstitute. All rights reserved.
        </div>
    </div>
</div>
<script>
// Enrollment Chart
const ctx = document.getElementById('enrollmentChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
        datasets: [{
            data: [600, 750, 800, 720, 680, 900, 1050, 1150, 1000, 950, 1100, 1245],
            borderColor: '#2e7d32',
            backgroundColor: 'rgba(46,125,50,0.12)',
            tension: 0.4,
            fill: true,
            pointRadius: 3,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#f0f4f0' }, ticks: { font: { family: 'Poppins', size: 10 } } },
            x: { grid: { display: false }, ticks: { font: { family: 'Poppins', size: 10 } } }
        }
    }
});

// Grade Summary Chart
const gCtx = document.getElementById('gradeChart').getContext('2d');
new Chart(gCtx, {
    type: 'doughnut',
    data: {
        datasets: [{
            data: [210, 345, 410, 210, 70],
            backgroundColor: ['#2e7d32','#1565c0','#e65100','#fbc02d','#c62828'],
            borderWidth: 2,
        }]
    },
    options: {
        cutout: '68%',
        plugins: { legend: { display: false } },
        responsive: false,
    }
});
</script>
</body>
</html>

<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['admin_id']))   { header('Location: /STEVENFINALS/pages/dashboard.php'); exit(); }
if (isset($_SESSION['faculty_id'])) { header('Location: /STEVENFINALS/Faculty/dashboard.php'); exit(); }
if (isset($_SESSION['student_id'])) { header('Location: /STEVENFINALS/Student/dashboard.php'); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ESTI - Select Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body {
    font-family: 'Poppins', sans-serif;
    min-height: 100vh;
    background: linear-gradient(135deg, #1a3a1a 0%, #2e7d32 50%, #1a3a1a 100%);
    display: flex;
    align-items: center;
    justify-content: center;
}
.portal-container { text-align: center; padding: 40px 20px; }
.portal-logo {
    width: 110px; height: 110px;
    border-radius: 50%; object-fit: cover;
    border: 4px solid rgba(255,255,255,0.3);
    margin-bottom: 20px;
    box-shadow: 0 8px 32px rgba(0,0,0,0.3);
}
.portal-title {
    color: #fff; font-size: 24px;
    font-weight: 700; letter-spacing: 2px; margin-bottom: 4px;
}
.portal-subtitle {
    color: #ffd700; font-size: 12px;
    letter-spacing: 3px; margin-bottom: 8px;
}
.portal-desc { color: rgba(255,255,255,0.7); font-size: 13px; margin-bottom: 50px; }
.portal-cards { display: flex; gap: 24px; justify-content: center; flex-wrap: wrap; }
.portal-card {
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.15);
    border-radius: 20px; padding: 40px 36px;
    width: 200px; cursor: pointer;
    text-decoration: none;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}
.portal-card:hover {
    background: rgba(255,255,255,0.18);
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
    border-color: rgba(255,215,0,0.5);
}
.portal-card-icon {
    width: 70px; height: 70px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 16px; font-size: 28px; color: #fff;
}
.icon-admin   { background: linear-gradient(135deg, #1565c0, #42a5f5); }
.icon-faculty { background: linear-gradient(135deg, #2e7d32, #66bb6a); }
.icon-student { background: linear-gradient(135deg, #e65100, #ffa726); }
.portal-card-title { color: #fff; font-size: 15px; font-weight: 600; margin-bottom: 6px; }
.portal-card-desc  { color: rgba(255,255,255,0.6); font-size: 11px; line-height: 1.5; }
.portal-footer { color: rgba(255,255,255,0.4); font-size: 11px; margin-top: 50px; }
</style>
</head>
<body>
<div class="portal-container">
    <img src="assets/ESTI LOGO.jpg" alt="ESTI Logo" class="portal-logo">
    <div class="portal-title">EDUCATIONAL SYSTEMS TECHNOLOGICAL INSTITUTE</div>
    <div class="portal-subtitle">COLLEGE GRADING MANAGEMENT SYSTEM</div>
    <div class="portal-desc">Select your portal to continue</div>

    <div class="portal-cards">
        <a href="/STEVENFINALS/index.php" class="portal-card">
            <div class="portal-card-icon icon-admin">
                <i class="fas fa-user-shield"></i>
            </div>
            <div class="portal-card-title">Admin Portal</div>
            <div class="portal-card-desc">System administration and management</div>
        </a>
        <a href="/STEVENFINALS/Faculty/index.php" class="portal-card">
            <div class="portal-card-icon icon-faculty">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
            <div class="portal-card-title">Faculty Portal</div>
            <div class="portal-card-desc">Grade management and class overview</div>
        </a>
        <a href="/STEVENFINALS/Student/index.php" class="portal-card">
            <div class="portal-card-icon icon-student">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="portal-card-title">Student Portal</div>
            <div class="portal-card-desc">View grades and academic records</div>
        </a>
    </div>

    <div class="portal-footer">© 2024 Educational Systems Technological Institute. All rights reserved.</div>
</div>
</body>
</html>
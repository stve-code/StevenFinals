<?php
$current = basename($_SERVER['PHP_SELF'], '.php');
?>
<div class="sidebar">
    <div class="sidebar-brand">
        <!-- Removed graduation cap fallback, replaced with ESTI logo only -->
        <img src="../assets/ESTI LOGO.jpg" alt="ESTI Logo" class="brand-logo">
        <div class="brand-text">
            <span class="brand-name">ESTI</span>
            <span class="brand-sub">College Grading<br>Management System</span>
        </div>
    </div>

    <div class="sidebar-label">ADMIN PORTAL</div>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?= $current === 'dashboard' ? 'active' : '' ?>">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <a href="students.php" class="nav-item <?= $current === 'students' ? 'active' : '' ?>">
            <i class="fas fa-user-graduate"></i> Student
        </a>
        <a href="subjects.php" class="nav-item <?= $current === 'subjects' ? 'active' : '' ?>">
            <i class="fas fa-book"></i> Subject
        </a>
        <a href="classes.php" class="nav-item <?= $current === 'classes' ? 'active' : '' ?>">
            <i class="fas fa-users"></i> Class and Section
        </a>
        <a href="departments.php" class="nav-item <?= $current === 'departments' ? 'active' : '' ?>">
            <i class="fas fa-building"></i> Department
        </a>
        <a href="faculty.php" class="nav-item <?= $current === 'faculty' ? 'active' : '' ?>">
            <i class="fas fa-chalkboard-teacher"></i> Faculty
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="../logout.php" class="nav-item">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>
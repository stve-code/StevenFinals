<?php
$adminName = $_SESSION['admin_name'] ?? 'Administrator';
?>
<div class="topbar">
    <div class="page-title"><?= $pageTitle ?? 'Dashboard' ?></div>
    <div class="topbar-right">
        <div class="admin-info">
            <div class="admin-avatar"><i class="fas fa-user"></i></div>
            <div class="admin-name-role">
                <span><?= htmlspecialchars($adminName) ?></span>
                <span>Administrator</span>
            </div>
            <i class="fas fa-chevron-down" style="font-size:11px;color:var(--text-muted)"></i>
        </div>
    </div>
</div>

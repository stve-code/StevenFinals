<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/config.php';

if (isStudentLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($conn, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $result = $conn->query("SELECT * FROM students WHERE student_id = '$username' AND status = 'Active' LIMIT 1");
    if ($result && $row = $result->fetch_assoc()) {
        $passwordMatch = password_verify($password, $row['password'])
                      || $password === $row['password'];
        if ($passwordMatch) {
            if ($password === $row['password']) {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $conn->query("UPDATE students SET password='$hashed' WHERE id={$row['id']}");
            }
            $_SESSION['student_id']   = $row['id'];
            $_SESSION['student_name'] = $row['full_name'];
            $_SESSION['student_no']   = $row['student_id'];
            header('Location: dashboard.php');
            exit();
        }
    }
    $error = 'Invalid Student ID or password. Please try again.';
}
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
body {
    font-family: 'Poppins', sans-serif;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: url('../assets/BC.jpg') center center / cover no-repeat fixed;
    /* FIXED: removed greenish fallback color, use black so no strip shows */
    background-color: #000;
}
/* FIXED: removed body::before white overlay that was tinting the background */
.login-card {
    position: relative;
    z-index: 1;
    /* FIXED: pure white instead of rgba(255,255,255,0.97) */
    background: #ffffff;
    border-radius: 20px;
    /* FIXED: width and padding adjusted to match reference */
    width: 385px;
    padding: 36px 40px 28px;
    box-shadow: 0 24px 64px rgba(0,0,0,0.35);
    text-align: center;
}
.logo-wrap { margin-bottom: 16px; }
.logo-wrap img {
    width: 110px; height: 110px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid #e0e0e0;
    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
}
.card-title {
    font-size: 16px;
    font-weight: 700;
    color: #1b5e20;
    letter-spacing: 0.5px;
    line-height: 1.4;
    margin-bottom: 6px;
    text-align: center;
}
.card-sub { font-size: 13px; color: #777; margin-bottom: 28px; text-align: center; }
.form-group { margin-bottom: 16px; text-align: left; }
.form-group label {
    font-size: 12px; font-weight: 500;
    color: #444; display: block; margin-bottom: 6px;
}
.input-wrap {
    display: flex; align-items: center;
    background: #f5f7fa; border: 1.5px solid #e0e0e0;
    border-radius: 10px; padding: 0 14px;
    transition: border-color 0.2s, background 0.2s;
}
.input-wrap:focus-within { border-color: #2e7d32; background: #fff; }
.input-wrap i { color: #bbb; font-size: 14px; margin-right: 10px; flex-shrink: 0; }
.input-wrap input {
    flex: 1; border: none; background: transparent;
    padding: 13px 0; font-family: 'Poppins', sans-serif;
    font-size: 13px; outline: none; color: #333;
}
.form-row {
    display: flex; justify-content: space-between;
    align-items: center; margin-bottom: 20px; font-size: 12px;
}
.checkbox-label { display: flex; align-items: center; gap: 8px; color: #555; cursor: pointer; }
.checkbox-label input { accent-color: #2e7d32; }
.forgot-link { color: #2e7d32; text-decoration: none; font-weight: 500; }
.forgot-link:hover { text-decoration: underline; }
.alert-error {
    background: #fff5f5; border: 1px solid #ffcdd2;
    color: #c62828; border-radius: 8px;
    padding: 10px 14px; font-size: 12px;
    margin-bottom: 16px; text-align: left;
    display: flex; align-items: center; gap: 8px;
}
.btn-login {
    width: 100%; background: #1b5e20; color: #fff;
    border: none; border-radius: 10px; padding: 14px;
    font-family: 'Poppins', sans-serif; font-size: 14px;
    font-weight: 700; letter-spacing: 1.5px; cursor: pointer;
    transition: background 0.2s, transform 0.1s; margin-bottom: 18px;
}
.btn-login:hover { background: #2e7d32; transform: translateY(-1px); }
.card-footer { font-size: 11px; color: #bbb; margin-top: 4px; }
</style>
</head>
<body>
<div class="login-card">
    <div class="logo-wrap">
        <img src="../assets/ESTI LOGO.jpg" alt="ESTI Logo">
    </div>
    <div class="card-title">EDUCATIONAL SYSTEMS<br>TECHNOLOGICAL INSTITUTE</div>
    <div class="card-sub">College Grading Management System</div>

    <?php if ($error): ?>
    <div class="alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>Student ID / Username</label>
            <div class="input-wrap">
                <i class="fas fa-user"></i>
                <input type="text" name="username"
                       placeholder="Enter your Student ID"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required>
            </div>
        </div>
        <div class="form-group">
            <label>Password</label>
            <div class="input-wrap">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" id="passField"
                       placeholder="Enter your password" required>
                <i class="fas fa-eye-slash" id="togglePass"
                   onclick="togglePass()"
                   style="cursor:pointer;color:#bbb;font-size:14px;margin-left:8px;flex-shrink:0;"></i>
            </div>
        </div>
        <div class="form-row">
            <label class="checkbox-label">
                <input type="checkbox" name="remember"> Remember me
            </label>
            <a href="#" class="forgot-link">Forgot password?</a>
        </div>
        <button type="submit" class="btn-login">LOGIN</button>
    </form>

    <div class="card-footer">© 2024 Educational Systems Technological Institute</div>
</div>

<script>
function togglePass() {
    const f = document.getElementById('passField');
    const i = document.getElementById('togglePass');
    if (f.type === 'password') {
        f.type = 'text';
        i.classList.replace('fa-eye-slash', 'fa-eye');
    } else {
        f.type = 'password';
        i.classList.replace('fa-eye', 'fa-eye-slash');
    }
}
</script>
</body>
</html>
<?php
session_start();
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($code) || empty($password)) {
        $error = 'Please enter both user code and password.';
    } else {
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT code, name, pcode, alloweddays FROM userm WHERE code = ?");
            $stmt->execute([$code]);
            $user = $stmt->fetch();

            if ($user && $user['pcode'] === $password) {
                $_SESSION['user_code'] = $user['code'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['login_time'] = time();

                // Load permissions
                $stmt = $db->prepare("SELECT menuitem FROM userd WHERE code = ?");
                $stmt->execute([$user['code']]);
                $_SESSION['permissions'] = array_column($stmt->fetchAll(), 'menuitem');

                // Log login
                $stmt = $db->prepare("INSERT INTO userhist (code, tdate, time1) VALUES (?, CURDATE(), CURTIME())");
                $stmt->execute([$user['code']]);

                redirect('modules/dashboard/index.php');
            } else {
                $error = 'Invalid user code or password.';
            }
        } catch (PDOException $e) {
            $error = 'Database connection error. Please check configuration.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
<div class="login-container">
    <div class="login-box">
        <h1><?= APP_NAME ?></h1>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= sanitize($error) ?></div>
        <?php endif; ?>
        <form method="POST" action="">
            <div class="form-group">
                <label for="code">User Code</label>
                <input type="text" id="code" name="code" class="form-control" required
                       value="<?= sanitize($_POST['code'] ?? '') ?>" autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;margin-top:10px;">Login</button>
        </form>
    </div>
</div>
</body>
</html>

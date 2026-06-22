<?php
require_once __DIR__ . '/../app/Auth.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (Auth::attempt(trim((string) post('email')), (string) post('password'))) {
        header('Location: cash.php');
        exit;
    }
    $error = 'Invalid email or password.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="min-vh-100 d-flex align-items-center">
<main class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="app-panel p-4 shadow-sm">
                <div class="text-center mb-4">
                    <img src="<?= STORE_LOGO ?>" alt="" width="72" height="72">
                    <h1 class="h4 mt-3 mb-1"><?= STORE_NAME ?></h1>
                    <p class="text-muted mb-0">Point of Sale System</p>
                </div>
                <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                <form method="post" class="vstack gap-3">
                    <div>
                        <label class="form-label">Email</label>
                        <input class="form-control" type="email" name="email" required autofocus>
                    </div>
                    <div>
                        <label class="form-label">Password</label>
                        <input class="form-control" type="password" name="password" required>
                    </div>
                    <button class="btn btn-dark w-100" type="submit">Sign in</button>
                </form>
                <div class="small text-muted mt-3">
                    Admin: admin@example.com / admin123<br>
                    Cashier: cashier@example.com / cashier123
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>

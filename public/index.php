<?php
require_once __DIR__ . '/../app/helpers.php';
header('Location: ' . (current_user() ? 'dashboard.php' : 'login.php'));
exit;

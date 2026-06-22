<?php
require_once __DIR__ . '/../../app/DashboardService.php';
require_login();
json_response(['ok' => true, 'stats' => DashboardService::today()]);

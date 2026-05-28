<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireAuth();

header('Content-Type: application/json');

$horizon = (int) ($_GET['horizon'] ?? 12);
$horizon = max(1, min(120, $horizon));

try {
    $result = AnalyticsService::getForecast($horizon);
    echo json_encode(['success' => true, 'data' => $result]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

<?php
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'success' => true,
    'service' => 'ClaimBack Lost and Found API',
    'api_base' => '/Lost-found/backend/api.php',
    'health' => '/Lost-found/backend/api.php/health',
]);
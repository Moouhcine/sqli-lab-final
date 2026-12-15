<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
$mode = trim((string) @file_get_contents('/var/lib/sqli-lab-control/mode')) ?: 'corrected';
if ($mode !== 'vulnerable') {
    http_response_code(403);
    echo json_encode(['error' => 'Accès refusé par le mode corrigé.', 'mode' => 'corrected'], JSON_THROW_ON_ERROR);
    exit;
}
echo json_encode([
    'service' => 'internal-inventory-api',
    'environment' => 'training',
    'flag' => 'FLAG{ssrf_reached_private_docker_api}',
], JSON_THROW_ON_ERROR);

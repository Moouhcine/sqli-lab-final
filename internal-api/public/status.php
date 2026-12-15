<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
$mode = trim((string) @file_get_contents('/var/lib/sqli-lab-control/mode')) ?: 'corrected';
echo json_encode([
    'service' => 'internal-inventory-api',
    'state' => 'healthy',
    'checked_at' => gmdate(DATE_ATOM),
    'lab_mode' => $mode,
], JSON_THROW_ON_ERROR);

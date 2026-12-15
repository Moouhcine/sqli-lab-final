<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/Project.php';
projectGuard();

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !in_array($_POST['mode'] ?? null, ['vulnerable', 'corrected'], true)
    || !is_string($_POST['csrf'] ?? null)
    || !hash_equals($_SESSION['scenario_csrf'], $_POST['csrf'])) {
    http_response_code(400);
    exit('Réglage du mode refusé.');
}

labSetMode($_POST['mode']);
$returnTo = $_POST['return_to'] ?? '/';
if (!is_string($returnTo) || !str_starts_with($returnTo, '/') || str_starts_with($returnTo, '//') || str_contains($returnTo, "\r") || str_contains($returnTo, "\n")) {
    $returnTo = '/';
}
header('Location: ' . $returnTo, true, 303);

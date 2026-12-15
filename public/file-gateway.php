<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/Project.php';
projectGuard();

header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');

$requestedPath = is_string($_GET['path'] ?? null) ? $_GET['path'] : '';
$files = [
    'public/guide.txt' => ['owner' => 'alice', 'path' => dirname(__DIR__) . '/fixtures/cwe-22/public/guide.txt'],
    'private/secret.txt' => ['owner' => 'yassine', 'path' => dirname(__DIR__) . '/fixtures/cwe-22/private/secret.txt'],
];

if (!isset($files[$requestedPath])) {
    http_response_code(404);
    exit("Fichier introuvable.\n");
}

$file = $files[$requestedPath];
if (labCurrentMode() === 'corrected' && $file['owner'] !== 'alice') {
    http_response_code(403);
    exit("Accès refusé : ce fichier n’appartient pas à la session Alice.\n");
}

$content = file_get_contents($file['path']);
if ($content === false) {
    http_response_code(500);
    exit("Lecture du fichier impossible.\n");
}

echo $content;

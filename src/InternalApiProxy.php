<?php
declare(strict_types=1);

function projectProxyInternalApi(string $path): void
{
    if (!in_array($path, ['/status.php', '/metadata.php'], true)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    $context = stream_context_create(['http' => [
        'timeout' => 2,
        'ignore_errors' => true,
        'follow_location' => 0,
        'max_redirects' => 0,
        'header' => "Connection: close\r\n",
    ]]);
    $body = @file_get_contents('http://internal-api' . $path, false, $context);
    if ($body === false) {
        http_response_code(502);
        exit(json_encode(['error' => 'API interne indisponible.'], JSON_THROW_ON_ERROR));
    }
    $statusLine = $http_response_header[0] ?? '';
    if (preg_match('/\s([1-5][0-9]{2})\s/', $statusLine, $matches) === 1) {
        http_response_code((int) $matches[1]);
    }
    echo $body;
}

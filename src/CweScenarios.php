<?php
declare(strict_types=1);

final class CweScenarios
{
    private const BRUTE_FORCE_CANDIDATES = [
        'match_last' => ['guess-demo-1', 'guess-demo-2', 'guess-demo-3', 'alice-demo-42'],
        'no_match' => ['guess-demo-1', 'guess-demo-2', 'guess-demo-3', 'guess-demo-4'],
    ];
    private const BRUTE_FORCE_MAX_ATTEMPTS = 3;

    public static function bruteForce(PDO $pdo, string $mode, string $sequence): array
    {
        self::validateMode($mode);
        if (!array_key_exists($sequence, self::BRUTE_FORCE_CANDIDATES)) {
            throw new InvalidArgumentException('Choisis une séquence de démonstration prédéfinie.');
        }

        $query = 'SELECT password_hash FROM users WHERE username = :username LIMIT 1';
        $lookupStart = hrtime(true);
        $statement = $pdo->prepare($query);
        $statement->bindValue(':username', 'alice', PDO::PARAM_STR);
        $statement->execute();
        $passwordHash = $statement->fetchColumn();
        $statement->closeCursor();
        if (!is_string($passwordHash)) {
            throw new RuntimeException('Le compte fictif Alice est absent de la base de démonstration.');
        }

        $executionLog = [[
            'step' => 'Lecture MySQL',
            'operation' => 'SELECT password_hash avec paramètre lié :username',
            'result' => 'Compte fictif trouvé; hachage masqué.',
            'duration_ms' => (hrtime(true) - $lookupStart) / 1_000_000,
        ]];
        $attempts = 0;
        $accepted = false;
        $candidates = self::BRUTE_FORCE_CANDIDATES[$sequence];
        foreach ($candidates as $index => $candidate) {
            if ($mode === 'corrected' && $attempts >= self::BRUTE_FORCE_MAX_ATTEMPTS) {
                $executionLog[] = [
                    'step' => 'Limiteur',
                    'operation' => 'Plafond pédagogique de ' . self::BRUTE_FORCE_MAX_ATTEMPTS . ' échecs',
                    'candidate' => $candidate,
                    'result' => 'Candidat ' . ($index + 1) . ' non vérifié.',
                ];
                break;
            }
            $attempts++;
            $verificationStart = hrtime(true);
            $accepted = password_verify($candidate, $passwordHash);
            $executionLog[] = [
                'step' => 'Vérification ' . $attempts,
                'operation' => 'password_verify()',
                'candidate' => $candidate,
                'result' => $accepted ? 'Correspondance' : 'Pas de correspondance',
                'duration_ms' => (hrtime(true) - $verificationStart) / 1_000_000,
            ];
            if ($accepted) {
                break;
            }
        }

        $limited = $mode === 'corrected'
            && !$accepted
            && $attempts === self::BRUTE_FORCE_MAX_ATTEMPTS
            && count($candidates) > $attempts;
        $status = $accepted ? 200 : ($limited ? 429 : 401);
        $message = $accepted
            ? 'La simulation a trouvé le mot de passe fictif après ' . $attempts . ' tentative(s).'
            : ($limited
                ? 'Limite de démonstration atteinte après ' . $attempts . ' tentatives; le reste de la séquence n’a pas été vérifié.'
                : 'Aucun mot de passe fictif correspondant dans cette séquence.');

        return [
            'status' => $status,
            'message' => $message,
            'summary' => $attempts . ' tentative(s) de hachage vérifiée(s); '
                . ($accepted ? 'accès fictif obtenu.' : ($limited ? 'séquence interrompue par la limite.' : 'accès fictif refusé.')),
            'attempts' => $attempts,
            'accepted' => $accepted,
            'query' => $query,
            'bindings' => [':username' => ['value' => 'alice', 'type' => 'STR']],
            'execution_log' => $executionLog,
        ];
    }

    public static function idor(PDO $pdo, string $mode, string $documentId): array
    {
        self::validateMode($mode);
        if (preg_match('/\A[1-9][0-9]{0,8}\z/', $documentId) !== 1) {
            throw new InvalidArgumentException('Saisis un identifiant de document entier positif.');
        }

        $viewer = 'alice'; // Identité de session fixe du labo; elle ne vient pas du formulaire.
        $query = $mode === 'vulnerable'
            ? 'SELECT id, owner_username, title, body FROM scenario_documents WHERE id = :document_id LIMIT 1'
            : 'SELECT id, owner_username, title, body FROM scenario_documents WHERE id = :document_id AND owner_username = :viewer LIMIT 1';
        $statement = $pdo->prepare($query);
        $statement->bindValue(':document_id', (int) $documentId, PDO::PARAM_INT);
        if ($mode === 'corrected') {
            $statement->bindValue(':viewer', $viewer, PDO::PARAM_STR);
        }
        $statement->execute();
        $document = $statement->fetch();
        $statement->closeCursor();

        return [
            'status' => $document === false ? ($mode === 'corrected' ? 403 : 404) : 200,
            'message' => $document === false
                ? ($mode === 'corrected'
                    ? 'Aucun document accessible à la session de démonstration ne correspond à cet identifiant.'
                    : 'Aucun document de démonstration ne correspond à cet identifiant.')
                : ($mode === 'vulnerable'
                    ? 'Le document est renvoyé après une recherche par identifiant seulement.'
                    : 'Le document appartient à la session de démonstration.'),
            'document' => $document === false ? null : $document,
            'viewer' => $viewer,
            'document_id' => $documentId,
            'query' => $query,
            'bindings' => $mode === 'corrected'
                ? [':document_id' => ['value' => (int) $documentId, 'type' => 'INT'], ':viewer' => ['value' => $viewer, 'type' => 'STR']]
                : [':document_id' => ['value' => (int) $documentId, 'type' => 'INT']],
        ];
    }

    public static function pathTraversal(string $mode, string $requestedPath): array
    {
        self::validateMode($mode);
        if ($requestedPath === '' || strlen($requestedPath) > 200 || preg_match('/[\x00-\x1F\x7F]/', $requestedPath) === 1) {
            throw new InvalidArgumentException('Saisis un chemin relatif de 1 à 200 caractères, sans caractère de contrôle.');
        }

        if ($mode === 'corrected' && $requestedPath !== 'guide.txt') {
            return ['status' => 403, 'message' => 'Chemin refusé : seuls les noms de fichiers explicitement autorisés sont acceptés.', 'content' => null, 'resolved' => null];
        }

        $fixtureRoot = realpath(dirname(__DIR__) . '/fixtures/cwe-22');
        $publicRoot = realpath(dirname(__DIR__) . '/fixtures/cwe-22/public');
        if ($fixtureRoot === false || $publicRoot === false) {
            throw new RuntimeException('Les fixtures locales du scénario sont absentes.');
        }

        $resolved = realpath($publicRoot . DIRECTORY_SEPARATOR . $requestedPath);
        $fixtureBoundary = $fixtureRoot . DIRECTORY_SEPARATOR;
        if ($resolved === false || !str_starts_with($resolved, $fixtureBoundary) || !is_file($resolved)) {
            return ['status' => 404, 'message' => 'Fichier de démonstration introuvable.', 'content' => null, 'resolved' => null];
        }

        $content = file_get_contents($resolved);
        if ($content === false) {
            return ['status' => 500, 'message' => 'Lecture de la fixture impossible.', 'content' => null, 'resolved' => basename($resolved)];
        }

        return [
            'status' => 200,
            'message' => $mode === 'vulnerable'
                ? 'Le chemin résolu sort du dossier public de l’application.'
                : 'Le nom correspond à la liste autorisée.',
            'content' => $content,
            'resolved' => basename($resolved),
        ];
    }

    public static function ssrf(string $mode, string $target): array
    {
        self::validateMode($mode);
        if ($target === '' || strlen($target) > 2048 || preg_match('/[\x00-\x20\x7F]/', $target) === 1) {
            throw new InvalidArgumentException('Saisis une URL locale valide de 1 à 2048 caractères.');
        }
        $parts = parse_url($target);
        if (!is_array($parts)) {
            throw new InvalidArgumentException('Saisis une URL valide pour l’API locale sur le port 8080.');
        }
        $host = strtolower((string) ($parts['host'] ?? ''));
        $port = $parts['port'] ?? null;
        $localApiAddress = $host === '127.0.0.1' && $port === 8080;
        $dockerApiAddress = $host === 'internal-api' && ($port === null || $port === 80);
        if (strtolower((string) ($parts['scheme'] ?? '')) !== 'http'
            || (!$localApiAddress && !$dockerApiAddress)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || !str_starts_with((string) ($parts['path'] ?? '/'), '/')) {
            throw new InvalidArgumentException('Utilise l’API locale http://127.0.0.1:8080/api/status.php ou /api/metadata.php, sans identifiants ni paramètres.');
        }

        $path = (string) ($parts['path'] ?? '/');
        $apiPath = $localApiAddress && str_starts_with($path, '/api/') ? substr($path, 4) : $path;
        $localUrl = 'http://internal-api' . $apiPath;
        if ($mode === 'corrected' && $apiPath !== '/status.php') {
            return [
                'status' => 403,
                'message' => 'Destination bloquée par la liste d’autorisation.',
                'target' => $localUrl,
                'response' => null,
            ];
        }

        $context = stream_context_create([
            'http' => [
                'timeout' => 2,
                'ignore_errors' => true,
                'follow_location' => 0,
                'max_redirects' => 0,
                'header' => "Connection: close\r\n",
            ],
        ]);
        $response = @file_get_contents($localUrl, false, $context);
        if ($response === false) {
            return ['status' => 502, 'message' => 'Le service interne de démonstration n’a pas répondu.', 'target' => $localUrl, 'response' => null];
        }

        return [
            'status' => 200,
            'message' => 'Le serveur a envoyé une requête HTTP à l’URL locale fournie.',
            'target' => $localUrl,
            'response' => $response,
        ];
    }

    private static function validateMode(string $mode): void
    {
        if (!in_array($mode, ['vulnerable', 'corrected'], true)) {
            throw new InvalidArgumentException('Mode non reconnu.');
        }
    }
}

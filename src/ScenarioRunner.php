<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/CweScenarios.php';

final class ScenarioRunner
{
    public const NUMERIC_WITNESS = '1 AND 1=1';
    public const BLIND_BOOLEAN_TRUE = '1 AND 1=1';
    public const BLIND_BOOLEAN_FALSE = '1 AND 1=2';
    public const BLIND_TIME_TRUE = '1 AND IF(1=1, SLEEP(1), 0)';
    public const BLIND_TIME_FALSE = '1 AND IF(1=2, SLEEP(1), 0)';
    public const AUTH_BYPASS = "' OR '1'='1' -- ";
    public const UNION_INJECTION = '0 UNION SELECT id, name, price FROM products ORDER BY id -- ';
    private const STUDENT_FILTER = 'SELECT id, name, email, department FROM students WHERE id = ';
    private const STUDENT = self::STUDENT_FILTER . ':id';
    private const AUTH = 'SELECT id, username, password_hash, display_name FROM users WHERE username = :username LIMIT 1';
    private const CATEGORY = 'SELECT id, name, price FROM products WHERE category_id = :category_id';
    private const UNION = "SELECT id, name, price FROM products WHERE category_id = :category_a\nUNION\nSELECT id, name, price FROM products WHERE category_id = :category_b\nORDER BY id";
    private const PRODUCT_NAME = 'SELECT id, name, price FROM products WHERE name = :name';
    private const PRODUCT_ID = 'SELECT id FROM products WHERE id = :id';
    private const LINKED_SORT = 'SELECT id, name, price FROM products ORDER BY :sort, id ASC';

    public function run(string $scenario, string $mode, array $input): array
    {
        $start = hrtime(true);
        $allowedModes = $scenario === 'errors'
            ? ['vulnerable', 'masked', 'corrected']
            : ['vulnerable', 'corrected'];

        $result = [
            'scenario' => $scenario,
            'mode' => $mode,
            'input' => [],
            'sql_parts' => [],
            'sql_template' => null,
            'bound' => [],
            'executed' => false,
            'columns' => [],
            'rows' => [],
            'public_message' => null,
            'diagnostic' => null,
            'incident' => null,
            'http_status' => 200,
            'duration_ms' => 0.0,
            'blind' => null,
            'operation_type' => 'sql',
            'operation' => null,
            'output' => null,
            'application_log' => [],
        ];

        try {
            if (!in_array($mode, $allowedModes, true)) {
                throw new InvalidArgumentException('Mode non reconnu pour ce scénario.');
            }

            if (in_array($scenario, ['cwe_307', 'cwe_639', 'cwe_22', 'cwe_918'], true)) {
                $this->runApplicationScenario($scenario, $mode, $input, $result);
            } elseif ($mode === 'corrected') {
                $this->runCorrected($scenario, $input, $result);
            } else {
                $this->validateWitness($scenario, $input);
                $this->runVulnerable($scenario, $input, $result);
            }
        } catch (InvalidArgumentException $exception) {
            $result['http_status'] = 400;
            $result['public_message'] = $exception->getMessage();
        } catch (LabDatabaseUnavailable $exception) {
            $result['http_status'] = 503;
            $result['public_message'] = $exception->getMessage();
        } catch (PDOException $exception) {
            $this->handlePdoException($scenario, $mode, $exception, $result);
        }

        $result['duration_ms'] = (hrtime(true) - $start) / 1_000_000;
        return $result;
    }

    private function runApplicationScenario(string $scenario, string $mode, array $input, array &$result): void
    {
        $result['operation_type'] = 'application';
        if (!in_array($mode, ['vulnerable', 'corrected'], true)) {
            throw new InvalidArgumentException('Mode non reconnu pour ce scénario.');
        }

        try {
            if ($scenario === 'cwe_307') {
                $sequence = self::text($input, 'sequence');
                $observation = CweScenarios::bruteForce(labDatabase(false), $mode, $sequence);
                $result['input'] = ['sequence' => $sequence];
                $result['operation'] = 'Vérifier une séquence fixe pour le compte fictif Alice.';
                $result['sql_template'] = $observation['query'];
                $result['bound'] = $observation['bindings'];
                $result['output'] = $observation['summary'];
                $result['public_message'] = $observation['message'];
                $result['application_log'] = $observation['execution_log'];
            } elseif ($scenario === 'cwe_639') {
                $documentId = self::text($input, 'document_id');
                $observation = CweScenarios::idor(labDatabase(false), $mode, $documentId);
                $result['input'] = ['document_id' => $documentId];
                $result['operation'] = null;
                $result['sql_template'] = $observation['query'];
                $result['bound'] = $observation['bindings'];
                $result['output'] = $observation['document'] === null
                    ? null
                    : json_encode($observation['document'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $result['public_message'] = $observation['message'];
            } elseif ($scenario === 'cwe_22') {
                $requestedPath = self::text($input, 'requested_path');
                $observation = CweScenarios::pathTraversal($mode, $requestedPath);
                $result['input'] = ['requested_path' => $requestedPath];
                $result['operation'] = 'Résoudre le chemin sélectionné : ' . $requestedPath;
                $result['output'] = $observation['content'] === null
                    ? null
                    : 'Fichier effectivement résolu : ' . $observation['resolved'] . "\n\n" . $observation['content'];
                $result['public_message'] = $observation['message'];
            } else {
                $target = self::text($input, 'target_url');
                $observation = CweScenarios::ssrf($mode, $target);
                $result['input'] = ['target_url' => $target];
                $result['operation'] = 'Requête HTTP du serveur vers : ' . $observation['target'];
                $result['output'] = $observation['response'];
                $result['public_message'] = $observation['message'];
            }

            $result['executed'] = true;
            $result['http_status'] = $observation['status'];
        } catch (LabDatabaseUnavailable $exception) {
            $result['http_status'] = 503;
            $result['public_message'] = $exception->getMessage();
        } catch (PDOException $exception) {
            $result['http_status'] = 500;
            $result['public_message'] = 'Le scénario applicatif n’a pas pu terminer son action locale.';
            error_log('Scénario ' . $scenario . ' : ' . $exception->getMessage());
        } catch (RuntimeException $exception) {
            $result['http_status'] = 500;
            $result['public_message'] = 'Le scénario applicatif n’a pas pu terminer son action locale.';
            error_log('Scénario ' . $scenario . ' : ' . $exception->getMessage());
        }
    }

    private function runCorrected(string $scenario, array $input, array &$result): void
    {
        [$sql, $bindings, $columns, $repetitions] = $this->planCorrected($scenario, $input, $result);
        $result['sql_template'] = $sql;
        $result['bound'] = $bindings;
        $result['columns'] = $columns;

        $statement = labDatabase(false)->prepare($sql);
        foreach ($bindings as $name => $binding) {
            $statement->bindValue($name, $binding['value'], $binding['type'] === 'INT' ? PDO::PARAM_INT : PDO::PARAM_STR);
        }

        if ($scenario === 'blind_time') {
            $samples = [];
            for ($trial = 0; $trial < $repetitions; $trial++) {
                $trialStart = hrtime(true);
                $result['executed'] = true;
                $statement->execute();
                $statement->fetchColumn();
                $statement->closeCursor();
                $samples[] = (hrtime(true) - $trialStart) / 1_000_000;
            }
            $result['blind'] = self::statistics($samples);
            $result['public_message'] = 'Recherche terminée.';
            return;
        }

        $result['executed'] = true;
        $statement->execute();

        if ($scenario === 'auth') {
            $user = $statement->fetch();
            if ($user !== false && password_verify(self::text($input, 'password'), (string) $user['password_hash'])) {
                unset($user['password_hash']);
                $result['rows'] = [$user];
                $result['public_message'] = 'Authentification corrigée acceptée.';
            } else {
                $result['public_message'] = 'Identifiants refusés par la version corrigée.';
            }
            return;
        }

        if ($scenario === 'blind_boolean') {
            $found = $statement->fetchColumn() !== false;
            $result['blind'] = ['found' => $found];
            $result['public_message'] = $found ? 'Produit trouvé' : 'Produit introuvable';
            return;
        }

        $result['rows'] = $statement->fetchAll();
        $result['public_message'] = $result['rows'] === [] ? 'Aucun résultat correspondant.' : null;
    }

    private function validateWitness(string $scenario, array $input): void
    {
        $field = $scenario === 'union' ? 'category_id' : 'id';
        $ordinaryId = static fn (string $value): bool =>
            preg_match('/\A[1-9][0-9]{0,18}\z/', $value) === 1 && filter_var($value, FILTER_VALIDATE_INT) !== false;

        $accepted = match ($scenario) {
            'numeric' => self::text($input, $field) === self::NUMERIC_WITNESS || $ordinaryId(self::text($input, $field)),
            'blind_boolean' => $ordinaryId(self::text($input, $field))
                || in_array(self::text($input, $field), [self::BLIND_BOOLEAN_TRUE, self::BLIND_BOOLEAN_FALSE], true),
            'blind_time' => $ordinaryId(self::text($input, $field))
                || in_array(self::text($input, $field), [self::BLIND_TIME_TRUE, self::BLIND_TIME_FALSE], true),
            'union' => self::text($input, 'variant') === 'reference'
                || $ordinaryId(self::text($input, $field))
                || self::text($input, $field) === self::UNION_INJECTION,
            'auth' => (self::text($input, 'username') === self::AUTH_BYPASS
                || preg_match('/\A[a-zA-Z0-9_-]{1,80}\z/', self::text($input, 'username')) === 1)
                && preg_match('/\A[a-zA-Z0-9_-]{0,100}\z/', self::text($input, 'password')) === 1,
            'errors' => self::isValidErrorWitness(self::text($input, 'name')),
            'order_by' => self::isValidOrderWitness(
                self::text($input, 'sort', 'name'),
                self::text($input, 'dir', 'ASC')
            ),
            default => false,
        };
        if (!$accepted) {
            throw new InvalidArgumentException('Saisie refusée. Ce formulaire compare des témoins ordinaires.');
        }
    }

    private function runVulnerable(string $scenario, array $input, array &$result): void
    {
        $productColumns = ['id', 'name', 'price'];
        $pdo = labDatabase(false);

        if ($scenario === 'numeric') {
            $id = self::text($input, 'id');
            $result['input'] = ['id' => $id];
            $result['columns'] = ['id', 'name', 'email', 'department'];
            $filter = $id === self::NUMERIC_WITNESS ? self::NUMERIC_WITNESS : $id;
            $result['sql_parts'] = [self::part(self::STUDENT_FILTER, false), self::part($filter, true)];
            $sql = self::STUDENT_FILTER . $filter;
            $result['sql_template'] = $sql;
            $result['executed'] = true;
            $result['rows'] = $pdo->query($sql)->fetchAll();
            $result['public_message'] = $result['rows'] === [] ? 'Aucun étudiant correspondant.' : null;
            return;
        }

        if ($scenario === 'auth') {
            // Préserver exactement la saisie (y compris l'espace final après -- )
            $username = self::text($input, 'username');
            $password = self::text($input, 'password');
            $result['input'] = ['username' => $username, 'password' => '[masqué]'];
            $result['columns'] = ['id', 'username', 'display_name'];
            $result['sql_parts'] = [
                self::part("SELECT id, username, display_name FROM users_vulnerable WHERE username = '", false),
                self::part($username, true),
                self::part("' AND password = '", false),
                self::part($password, true),
                self::part("'", false),
            ];
            $sql = self::assembleSql($result['sql_parts']);
            // Masquer le mot de passe dans l'affichage SQL tout en exécutant la vraie requête
            $result['sql_template'] = "SELECT id, username, display_name FROM users_vulnerable WHERE username = '" . $username . "' AND password = '[masqué]'";
            $result['sql_parts'][3]['text'] = '[masqué]';
            $result['executed'] = true;
            $user = $pdo->query($sql)->fetch();
            if ($user !== false) {
                unset($user['password'], $user['password_hash']);
                $result['rows'] = [$user];
                $result['public_message'] = 'Authentification réussie (mode vulnérable).';
            } else {
                $result['public_message'] = 'Identifiants invalides.';
            }
            return;
        }

        if ($scenario === 'union') {
            if (self::text($input, 'variant') === 'reference') {
                $result['input'] = ['variant' => 'reference'];
                $result['columns'] = $productColumns;
                $result['sql_parts'] = [self::part(self::UNION, false)];
                $result['sql_template'] = self::UNION;
                $result['bound'] = [
                    ':category_a' => self::binding(1, 'INT'),
                    ':category_b' => self::binding(2, 'INT'),
                ];
                $statement = $pdo->prepare(self::UNION);
                $statement->bindValue(':category_a', 1, PDO::PARAM_INT);
                $statement->bindValue(':category_b', 2, PDO::PARAM_INT);
                $result['executed'] = true;
                $statement->execute();
                $result['rows'] = $statement->fetchAll();
                return;
            }

            $categoryId = self::text($input, 'category_id');
            $result['input'] = ['category_id' => $categoryId];
            $result['columns'] = $productColumns;
            $result['sql_parts'] = [
                self::part('SELECT id, name, price FROM products WHERE category_id = ', false),
                self::part($categoryId, true),
            ];
            $sql = self::assembleSql($result['sql_parts']);
            $result['sql_template'] = $sql;
            $result['executed'] = true;
            $result['rows'] = $pdo->query($sql)->fetchAll();
            $result['public_message'] = $result['rows'] === [] ? 'Aucun produit dans cette catégorie.' : null;
            return;
        }

        if ($scenario === 'errors') {
            // Pas de trim() afin de préserver l'espace final de '-- '
            $name = self::text($input, 'name');
            $result['input'] = ['name' => $name];
            $result['columns'] = $productColumns;
            $result['sql_parts'] = [
                self::part("SELECT id, name, price FROM products WHERE name = '", false),
                self::part($name, true),
                self::part("'", false),
            ];
            $sql = self::assembleSql($result['sql_parts']);
            $result['sql_template'] = $sql;
            $result['executed'] = true;
            $result['rows'] = $pdo->query($sql)->fetchAll();
            $result['public_message'] = $result['rows'] === [] ? 'Aucun produit correspondant.' : null;
            return;
        }

        if ($scenario === 'blind_boolean') {
            $id = self::text($input, 'id');
            $result['input'] = ['id' => $id];
            $result['sql_parts'] = [
                self::part('SELECT id FROM products WHERE id = ', false),
                self::part($id, true),
            ];
            $sql = self::assembleSql($result['sql_parts']);
            $result['sql_template'] = $sql;
            $result['executed'] = true;
            $found = $pdo->query($sql)->fetchColumn() !== false;
            $result['blind'] = ['found' => $found];
            $result['public_message'] = $found ? 'Produit trouvé' : 'Produit introuvable';
            return;
        }

        if ($scenario === 'blind_time') {
            $id = self::text($input, 'id');
            $requested = self::text($input, 'repetitions', '5');
            $repetitions = in_array($requested, ['1', '3', '5', '7'], true) ? (int) $requested : 5;
            $result['input'] = ['id' => $id, 'repetitions' => (string) $repetitions];
            $result['sql_parts'] = [
                self::part('SELECT id FROM products WHERE id = ', false),
                self::part($id, true),
            ];
            $sql = self::assembleSql($result['sql_parts']);
            $result['sql_template'] = $sql;

            $samples = [];
            for ($trial = 0; $trial < $repetitions; $trial++) {
                $trialStart = hrtime(true);
                $result['executed'] = true;
                $statement = $pdo->query($sql);
                $statement->fetchColumn();
                $statement->closeCursor();
                $samples[] = (hrtime(true) - $trialStart) / 1_000_000;
            }
            $result['blind'] = self::statistics($samples);
            $result['public_message'] = 'Recherche terminée.';
            return;
        }

        if ($scenario === 'order_by') {
            $sort = self::text($input, 'sort', 'name');
            $direction = self::text($input, 'dir', 'ASC');
            $variant = self::text($input, 'variant');
            $result['input'] = ['sort' => $sort, 'dir' => $direction, 'variant' => $variant];
            $result['columns'] = $productColumns;

            if ($variant === 'linked') {
                $result['sql_template'] = self::LINKED_SORT;
                $result['bound'] = [':sort' => self::binding($sort, 'STR')];
                $statement = $pdo->prepare(self::LINKED_SORT);
                $statement->bindValue(':sort', $sort, PDO::PARAM_STR);
                $result['executed'] = true;
                $statement->execute();
                $result['rows'] = $statement->fetchAll();
                return;
            }

            $result['sql_parts'] = [
                self::part('SELECT id, name, price FROM products ORDER BY ', false),
                self::part($sort, true),
                self::part(' ', false),
                self::part($direction, true),
                self::part(', id ASC', false),
            ];
            $sql = self::assembleSql($result['sql_parts']);
            $result['sql_template'] = $sql;
            $result['executed'] = true;
            $result['rows'] = $pdo->query($sql)->fetchAll();
            $result['public_message'] = $result['rows'] === [] ? 'Le catalogue est vide.' : null;
            return;
        }

        throw new InvalidArgumentException('Scénario inconnu.');
    }

    private function handlePdoException(
        string $scenario,
        string $mode,
        PDOException $exception,
        array &$result
    ): void {
        $result['http_status'] = 500;
        $result['public_message'] = 'La recherche a échoué.';

        if ($scenario === 'auth') {
            error_log('Scénario auth : SQLSTATE ' . $exception->getCode());
            return;
        }

        $label = 'Scénario ' . $scenario;
        if ($scenario === 'errors' && $mode === 'masked') {
            $result['incident'] = 'A6-' . bin2hex(random_bytes(6));
            $label .= ' [' . $result['incident'] . ']';
        }
        error_log($label . ' : ' . $exception->getMessage());

        if ($scenario === 'errors' && $mode === 'vulnerable') {
            $result['public_message'] = 'Erreur SQL détectée.';
            $result['diagnostic'] = [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ];
        }
    }

    private function planCorrected(string $scenario, array $input, array &$result): array
    {
        $productColumns = ['id', 'name', 'price'];
        $sql = match ($scenario) {
            'numeric' => self::STUDENT,
            'auth' => self::AUTH,
            'union' => self::CATEGORY,
            'errors' => self::PRODUCT_NAME,
            'blind_boolean', 'blind_time' => self::PRODUCT_ID,
            'order_by' => null,
            default => throw new InvalidArgumentException('Scénario inconnu.'),
        };
        $result['sql_template'] = $sql;

        if ($scenario === 'auth') {
            $username = self::text($input, 'username');
            $result['input'] = ['username' => $username, 'password' => '[masqué]'];
            return [$sql, [':username' => self::binding($username, 'STR')], ['id', 'username', 'display_name'], 1];
        }
        if ($scenario === 'errors') {
            $name = self::text($input, 'name');
            $result['input'] = ['name' => $name];
            $value = trim($name);
            if ($value === '' || mb_strlen($value) > 120) {
                throw new InvalidArgumentException('Saisis un nom de produit de 1 à 120 caractères.');
            }
            return [$sql, [':name' => self::binding($value, 'STR')], $productColumns, 1];
        }
        if ($scenario === 'order_by') {
            $sort = self::text($input, 'sort', 'name');
            $direction = self::text($input, 'dir', 'ASC');
            $variant = self::text($input, 'variant');
            $result['input'] = ['sort' => $sort, 'dir' => $direction, 'variant' => $variant];
            if ($variant === 'linked') {
                return [self::LINKED_SORT, [':sort' => self::binding($sort, 'STR')], $productColumns, 1];
            }
            $columns = ['name' => 'name', 'price' => 'price'];
            $directions = ['ASC' => 'ASC', 'DESC' => 'DESC'];
            $column = $columns[strtolower(trim($sort))] ?? 'name';
            $direction = $directions[strtoupper(trim($direction))] ?? 'ASC';
            return ["SELECT id, name, price FROM products ORDER BY $column $direction, id ASC", [], $productColumns, 1];
        }
        if ($scenario === 'union' && self::text($input, 'variant') === 'reference') {
            $result['input'] = ['variant' => 'reference'];
            return [self::UNION, [':category_a' => self::binding(1, 'INT'), ':category_b' => self::binding(2, 'INT')], $productColumns, 1];
        }

        $field = $scenario === 'union' ? 'category_id' : 'id';
        $value = self::text($input, $field);
        $result['input'] = [$field => $value];
        $repetitions = 1;
        if ($scenario === 'blind_time') {
            $requested = self::text($input, 'repetitions', '5');
            $result['input']['repetitions'] = $requested;
            $repetitions = in_array($requested, ['1', '3', '5', '7'], true) ? (int) $requested : 5;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new InvalidArgumentException($field === 'id'
                ? 'Identifiant invalide. Saisis un entier supérieur ou égal à 1.'
                : 'Identifiant de catégorie invalide. Saisis un entier supérieur ou égal à 1.');
        }
        $columns = match ($scenario) {
            'numeric' => ['id', 'name', 'email', 'department'],
            'union' => $productColumns,
            default => [],
        };
        return [$sql, [':' . $field => self::binding($id, 'INT')], $columns, $repetitions];
    }

    private static function part(string $text, bool $isUser): array
    {
        return ['type' => $isUser ? 'user' : 'fixed', 'text' => $text];
    }

    private static function assembleSql(array $parts): string
    {
        $out = '';
        foreach ($parts as $part) {
            $out .= $part['text'];
        }
        return $out;
    }

    private static function text(array $input, string $field, string $default = ''): string
    {
        $value = $input[$field] ?? $default;
        return is_string($value) || is_int($value) ? (string) $value : '';
    }

    private static function isValidErrorWitness(string $value): bool
    {
        $length = mb_strlen($value, 'UTF-8');
        return $length >= 1
            && $length <= 120
            && preg_match('/[\x00-\x1F\x7F]/', $value) !== 1;
    }

    private static function isValidOrderWitness(string $sort, string $direction): bool
    {
        return mb_strlen($sort, 'UTF-8') <= 120
            && mb_strlen($direction, 'UTF-8') <= 40
            && preg_match('/[\x00-\x1F\x7F]/', $sort) !== 1
            && preg_match('/[\x00-\x1F\x7F]/', $direction) !== 1;
    }

    private static function binding(string|int $value, string $type): array
    {
        return ['value' => $value, 'type' => $type];
    }

    private static function statistics(array $samples): array
    {
        $sorted = $samples;
        sort($sorted, SORT_NUMERIC);
        $count = count($sorted);
        return [
            'samples_ms' => $samples,
            'min_ms' => $sorted[0],
            'median_ms' => ($sorted[intdiv($count - 1, 2)] + $sorted[intdiv($count, 2)]) / 2,
            'mean_ms' => array_sum($sorted) / $count,
        ];
    }
}

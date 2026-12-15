<?php
declare(strict_types=1);
require __DIR__ . '/audit.php';
require dirname(__DIR__) . '/src/Database.php';

$start = hrtime(true);
$modes = [
    'vulnerable' => ['vulnerable-title', '1. Mode vulnérable · détails exposés', 'Concaténation SQL directe et affichage complet de l’exception PDO (message, fichier, ligne).'],
    'masked' => ['masked-title', '2. Mode masqué · erreur générique', 'La même requête est exécutée. En cas d’erreur, la page affiche une référence également enregistrée dans le journal serveur.'],
    'corrected' => ['corrected-title', '3. Mode corrigé · requête préparée PDO', 'La saisie est transmise comme donnée liée au paramètre :name via prepare() et bindValue().'],
];
$rawMode = $_GET['mode'] ?? 'vulnerable';
$mode = is_string($rawMode) && isset($modes[$rawMode]) ? $rawMode : 'vulnerable';
$submitted = array_key_exists('name', $_GET);
$rawName = $_GET['name'] ?? '';
// Ne pas utiliser trim() en mode vulnérable/masqué afin de préserver l'espace final du commentaire SQL (-- )
$name = is_string($rawName) ? $rawName : '';
$products = [];
$status = 200;
$message = null;
$incident = null;
$executedSql = null;
$pdoErrorDetails = null;

if ($submitted) {
    try {
        $pdo = labDatabase();
        if ($mode === 'corrected') {
            $cleanName = trim($name);
            if ($cleanName === '' || mb_strlen($cleanName) > 120) {
                $status = 400;
                $message = 'Saisis un nom de produit de 1 à 120 caractères.';
            } else {
                $sql = 'SELECT id, name, price FROM products WHERE name = :name';
                $statement = $pdo->prepare($sql);
                $statement->bindValue(':name', $cleanName, PDO::PARAM_STR);
                $executedSql = $sql;
                $statement->execute();
                $products = $statement->fetchAll();
            }
        } else {
            // Modes 'vulnerable' et 'masked' : concaténation directe volontairement vulnérable
            $sql = "SELECT id, name, price FROM products WHERE name = '$name'";
            $executedSql = $sql;
            $statement = $pdo->query($sql);
            $products = $statement->fetchAll();
        }
    } catch (PDOException $exception) {
        $status = 500;
        $logPrefix = 'Activite 6';
        if ($mode === 'masked') {
            $incident = 'A6-' . bin2hex(random_bytes(6));
            $logPrefix .= ' [' . $incident . ']';
        }
        error_log($logPrefix . ' : ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine());

        if ($mode === 'vulnerable') {
            $pdoErrorDetails = [
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => (string) $exception->getLine(),
            ];
        } else {
            $message = 'La recherche a échoué.';
        }
    }
}

http_response_code($status);
$elapsed = (hrtime(true) - $start) / 1_000_000;
auditStart(6);
?>
<section class="panel" aria-labelledby="tests-title">
    <h2 id="tests-title">Comparer les réponses à la même saisie</h2>
    <p>Teste une apostrophe isolée (<code>'</code>) pour déclencher une erreur de syntaxe SQL, puis <code>' OR '1'='1' -- </code> (avec espace final) pour extraire tout le catalogue malgré le masquage des erreurs.</p>
    <?php auditTestLinks([
        ['Recherche normale', '/activite6.php?mode=vulnerable&name=Clavier+de+d%C3%A9monstration#observation'],
        ['Apostrophe · vulnérable', '/activite6.php?mode=vulnerable&name=%27#observation'],
        ['Apostrophe · erreur masquée', '/activite6.php?mode=masked&name=%27#observation'],
        ['OR 1=1 · erreur masquée', '/activite6.php?mode=masked&name=%27+OR+%271%27%3D%271%27+--+#observation'],
        ['Apostrophe · PDO corrigé', '/activite6.php?mode=corrected&name=%27#observation'],
        ['OR 1=1 · PDO corrigé', '/activite6.php?mode=corrected&name=%27+OR+%271%27%3D%271%27+--+#observation'],
    ]); ?>
</section>

<div class="grid">
    <?php foreach ($modes as $key => [$anchor, $title, $hint]): ?>
        <section class="panel <?= $key === 'corrected' ? 'mode-corrected' : ($key === 'vulnerable' ? 'mode-vulnerable' : 'comparison-mode') ?>" aria-labelledby="<?= auditEscape($anchor) ?>">
            <h2 id="<?= auditEscape($anchor) ?>"><?= auditEscape($title) ?></h2>
            <p><?= auditEscape($hint) ?></p>
            <form class="search-form" method="get" action="/activite6.php#observation">
                <input type="hidden" name="mode" value="<?= auditEscape($key) ?>">
                <label for="<?= auditEscape($key) ?>-name">Nom du produit
                    <input id="<?= auditEscape($key) ?>-name" name="name" type="text" maxlength="120" value="<?= auditEscape($name) ?>" required>
                </label>
                <button type="submit">Tester la saisie</button>
            </form>
        </section>
    <?php endforeach; ?>
</div>

<?php if ($submitted): ?>
    <section class="panel" id="observation" aria-labelledby="observation-title">
        <h2 id="observation-title">Résultat · <?= auditEscape($modes[$mode][1]) ?></h2>
        <?php auditSqlMetrics($status, $elapsed, $executedSql); ?>

        <?php if ($pdoErrorDetails !== null): ?>
            <dl class="observation-list error-specimen">
                <dt>Exception PDO</dt><dd><code><?= auditEscape($pdoErrorDetails['message']) ?></code></dd>
                <dt>Fichier (getFile)</dt><dd><code><?= auditEscape($pdoErrorDetails['file']) ?></code></dd>
                <dt>Ligne (getLine)</dt><dd><code><?= auditEscape($pdoErrorDetails['line']) ?></code></dd>
            </dl>
        <?php elseif ($message !== null): ?>
            <p role="alert"><?= auditEscape($message) ?></p>
        <?php elseif ($products === []): ?>
            <p>Aucun produit correspondant.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <caption>Produits trouvés (<?= count($products) ?>)</caption>
                    <thead><tr><th scope="col">ID</th><th scope="col">Nom</th><th scope="col">Prix</th></tr></thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?= auditEscape((string) $product['id']) ?></td>
                                <td><?= auditEscape($product['name']) ?></td>
                                <td><?= auditEscape((string) $product['price']) ?> €</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($mode === 'corrected' && $executedSql !== null): ?>
            <p>Valeur liée <code>:name = <?= auditEscape(trim($name)) ?></code>.</p>
        <?php endif; ?>

        <?php if ($incident !== null): ?>
            <p>Référence de l’incident <code><?= auditEscape($incident) ?></code>. Retrouve le diagnostic complet avec <code>docker compose logs --tail 30 app</code>.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="panel" aria-labelledby="correction-title">
    <h2 id="correction-title">Ce que la correction change</h2>
    <p>Masquer les messages d’erreur empêche la fuite d’informations techniques (<code>getFile()</code>, <code>getLine()</code>, structure SQL), mais laisse la faille exploitable (comme le prouve <code>' OR '1'='1' -- </code> en mode masqué). Seule la requête préparée PDO neutralise l’injection à la source.</p>
</section>
<?php auditEnd(6); ?>

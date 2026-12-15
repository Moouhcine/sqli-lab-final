<?php
declare(strict_types=1);
require __DIR__ . '/audit.php';
require dirname(__DIR__) . '/src/Database.php';

$start = hrtime(true);
$columns = ['name' => 'name', 'price' => 'price'];
$directions = ['ASC' => 'ASC', 'DESC' => 'DESC'];

$rawMode = $_GET['mode'] ?? 'vulnerable';
$mode = in_array($rawMode, ['vulnerable', 'linked', 'corrected'], true) ? $rawMode : 'vulnerable';
$didSubmit = array_key_exists('sort', $_GET) || array_key_exists('dir', $_GET) || array_key_exists('direction', $_GET);

$rawSort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'name';
$rawDirection = is_string($_GET['dir'] ?? $_GET['direction'] ?? null) ? ($_GET['dir'] ?? $_GET['direction']) : 'ASC';

$columnChoice = strtolower(trim($rawSort));
$directionChoice = strtoupper(trim($rawDirection));
$columnAllowed = isset($columns[$columnChoice]);
$directionAllowed = isset($directions[$directionChoice]);

$column = $columns[$columnChoice] ?? 'name';
$direction = $directions[$directionChoice] ?? 'ASC';

$products = [];
$error = null;
$status = 200;
$executedSql = null;

if ($didSubmit) {
    try {
        $pdo = labDatabase();
        if ($mode === 'vulnerable') {
            // Mode vulnérable : concaténation directe de la colonne et de la direction dans ORDER BY
            $sql = "SELECT id, name, price FROM products ORDER BY $rawSort $rawDirection, id ASC";
            $executedSql = $sql;
            $products = $pdo->query($sql)->fetchAll();
        } elseif ($mode === 'linked') {
            // Paramètre lié : PDO traite :sort comme une valeur littérale constante, pas comme un identifiant SQL
            $linkedSql = 'SELECT id, name, price FROM products ORDER BY :sort, id ASC';
            $statement = $pdo->prepare($linkedSql);
            $statement->bindValue(':sort', $rawSort, PDO::PARAM_STR);
            $executedSql = $linkedSql;
            $statement->execute();
            $products = $statement->fetchAll();
        } else {
            // Mode corrigé : liste blanche stricte sur la colonne et la direction
            $sql = "SELECT id, name, price FROM products ORDER BY $column $direction, id ASC";
            $executedSql = $sql;
            $products = $pdo->query($sql)->fetchAll();
        }
    } catch (PDOException $exception) {
        error_log('Activite 9 : ' . $exception->getMessage());
        $status = 400;
        $error = 'Tri invalide ou impossible.';
    }
}

http_response_code($status);
$elapsed = (hrtime(true) - $start) / 1_000_000;
auditStart(9);
?>
<section class="panel" aria-labelledby="normal-title">
    <h2 id="normal-title">1. Tester un tri normal et comparer les modes</h2>
    <p>Compare le tri dynamique vulnérable (<code>price DESC</code>, colonne inconnue ou expression SQL injectée), le paramètre lié <code>:sort</code> (qui n’a aucun effet sur l’ordre) et la liste blanche stricte.</p>
    <?php auditTestLinks([
        ['Prix décroissant · vulnérable', '/activite9.php?mode=vulnerable&sort=price&dir=DESC#observation'],
        ['Colonne inconnue · vulnérable', '/activite9.php?mode=vulnerable&sort=colonne_inconnue&dir=ASC#observation'],
        ['Injection expression · vulnérable', '/activite9.php?mode=vulnerable&sort=(SELECT+1)&dir=ASC#observation'],
        ['Prix lié comme chaîne (:sort)', '/activite9.php?mode=linked&sort=price#observation'],
        ['Prix décroissant · liste blanche', '/activite9.php?mode=corrected&sort=price&dir=DESC#observation'],
        ['Colonne inconnue · liste blanche', '/activite9.php?mode=corrected&sort=inconnu&dir=DESC#observation'],
    ]); ?>
</section>

<div class="grid">
    <section class="panel mode-vulnerable" aria-labelledby="vulnerable-title">
        <h2 id="vulnerable-title">2. Mode vulnérable · ORDER BY concaténé</h2>
        <p>Les paramètres <code>sort</code> et <code>dir</code> sont insérés directement dans la clause <code>ORDER BY</code>. Une colonne connue (<code>price DESC</code>) fonctionne, mais toute saisie arbitraire modifie la structure SQL.</p>
        <form class="search-form" method="get" action="/activite9.php#observation">
            <input type="hidden" name="mode" value="vulnerable">
            <label for="vuln-sort">Colonne ou expression (<code>sort</code>)
                <input id="vuln-sort" name="sort" type="text" maxlength="120" value="<?= auditEscape($rawSort) ?>">
            </label>
            <label for="vuln-dir">Direction (<code>dir</code>)
                <input id="vuln-dir" name="dir" type="text" maxlength="40" value="<?= auditEscape($rawDirection) ?>">
            </label>
            <button type="submit">Exécuter le tri vulnérable</button>
        </form>
    </section>

    <section class="panel comparison-mode" aria-labelledby="linked-title">
        <h2 id="linked-title">3. Paramètre lié · contrôle PDO</h2>
        <p>Essaie <code>price</code> : PDO lie une chaîne littérale à <code>:sort</code>. MySQL trie donc sur une constante identique pour toutes les lignes, et seul <code>id ASC</code> départage les résultats.</p>
        <form class="search-form" method="get" action="/activite9.php#observation">
            <input type="hidden" name="mode" value="linked">
            <label for="linked-sort">Chaîne liée à <code>:sort</code>
                <input id="linked-sort" name="sort" type="text" maxlength="40" value="<?= auditEscape($rawSort) ?>">
            </label>
            <button type="submit">Tester le paramètre lié</button>
        </form>
    </section>

    <section class="panel mode-corrected" aria-labelledby="allowlist-title">
        <h2 id="allowlist-title">4. Mode corrigé · Liste blanche</h2>
        <p>Le serveur associe les entrées utilisateur à des identifiants et mots-clés autorisés (<code>name</code>/<code>price</code> et <code>ASC</code>/<code>DESC</code>). Toute valeur inconnue bascule sur une valeur par défaut sûre.</p>
        <form class="search-form" method="get" action="/activite9.php#observation">
            <input type="hidden" name="mode" value="corrected">
            <label for="sort-text">Valeur de <code>sort</code>
                <input id="sort-text" name="sort" type="text" maxlength="40" value="<?= auditEscape($rawSort) ?>">
            </label>
            <label for="direction-text">Valeur de <code>dir</code>
                <input id="direction-text" name="dir" type="text" maxlength="40" value="<?= auditEscape($rawDirection) ?>">
            </label>
            <button type="submit">Vérifier avec liste blanche</button>
        </form>
    </section>
</div>

<section class="panel" id="observation" aria-labelledby="result-title">
    <h2 id="result-title">5. Observer le tri effectué</h2>
    <?php if (!$didSubmit): ?>
        <p>Lance un essai dans l’un des trois modes pour observer la requête exécutée et l’ordre des produits.</p>
    <?php elseif ($error !== null): ?>
        <p role="alert"><?= auditEscape($error) ?></p>
    <?php else: ?>
        <?php if ($mode === 'linked'): ?>
            <p>Valeur liée <code>:sort = <?= auditEscape($rawSort) ?></code>. Compare l’ordre (resté par <code>id ASC</code>) avec le tri par prix en liste blanche.</p>
        <?php elseif ($mode === 'corrected'): ?>
            <div class="table-wrap">
                <table class="filter-comparison">
                    <caption>Décisions de la liste blanche</caption>
                    <thead><tr><th scope="col">Option</th><th scope="col">Saisie</th><th scope="col">Valeur retenue</th></tr></thead>
                    <tbody>
                        <tr>
                            <th scope="row">Colonne</th>
                            <td><code><?= auditEscape($rawSort !== '' ? $rawSort : '—') ?></code></td>
                            <td><code><?= auditEscape($column) ?></code> · <?= $columnAllowed ? 'autorisée' : 'par défaut' ?></td>
                        </tr>
                        <tr>
                            <th scope="row">Direction</th>
                            <td><code><?= auditEscape($rawDirection !== '' ? $rawDirection : '—') ?></code></td>
                            <td><code><?= auditEscape($direction) ?></code> · <?= $directionAllowed ? 'autorisée' : 'par défaut' ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($products === []): ?>
            <p>Le catalogue est vide.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="sorted-products">
                    <caption>Produits dans l’ordre renvoyé par MySQL</caption>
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
    <?php endif; ?>
    <?php if ($didSubmit) auditSqlMetrics($status, $elapsed, $executedSql); ?>
</section>
<?php auditEnd(9); ?>

<?php
declare(strict_types=1);
require __DIR__ . '/audit.php';
require dirname(__DIR__) . '/src/Database.php';

header('Content-Type: text/html; charset=UTF-8');

$categoryInput = $_GET['category_id'] ?? '';
$categoryInput = is_string($categoryInput) ? $categoryInput : '';
$modeInput = $_GET['mode'] ?? '';
$mode = is_string($modeInput) ? $modeInput : '';
$modeTitle = match ($mode) {
    'vulnerable' => 'Version vulnérable',
    'corrected' => 'Version corrigée',
    'union' => 'UNION des deux catégories',
    default => null,
};
$isSubmitted = $modeTitle !== null;
$products = [];
$sql = null;
$errorMessage = null;

if ($isSubmitted) {
    $categoryId = $categoryInput;

    if ($mode === 'corrected') {
        $categoryId = filter_var($categoryInput, FILTER_VALIDATE_INT);
        if ($categoryId === false || $categoryId < 1) {
            http_response_code(400);
            $errorMessage = 'Identifiant de catégorie invalide : saisis un entier supérieur ou égal à 1.';
        }
    }

    if ($errorMessage === null) {
        try {
            $pdo = labDatabase();

            if ($mode === 'vulnerable') {
                // Démonstration SQLi volontaire, à utiliser uniquement dans le labo local.
                $sql = "SELECT id, name, price FROM products WHERE category_id = $categoryId";
                $products = $pdo->query($sql)->fetchAll();
            } elseif ($mode === 'union') {
                $sql = 'SELECT id, name, price FROM products WHERE category_id = :category_a
UNION
SELECT id, name, price FROM products WHERE category_id = :category_b
ORDER BY id';
                $statement = $pdo->prepare($sql);
                $statement->bindValue(':category_a', 1, PDO::PARAM_INT);
                $statement->bindValue(':category_b', 2, PDO::PARAM_INT);
                $statement->execute();
                $products = $statement->fetchAll();
            } else {
                $sql = 'SELECT id, name, price FROM products WHERE category_id = :category_id';
                $statement = $pdo->prepare($sql);
                $statement->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
                $statement->execute();
                $products = $statement->fetchAll();
            }
        } catch (PDOException $exception) {
            error_log('Erreur PDO activité 5 : ' . $exception->getMessage());
            http_response_code(500);
            $errorMessage = 'La recherche a échoué. Consulte le journal du serveur pour les détails.';
        }
    }
}
auditStart(5);
?>
<section class="panel" aria-labelledby="union-title">
    <h2 id="union-title">Observer les colonnes et les lignes de UNION</h2>
    <p>Ouvre chaque catégorie séparément, puis combine-les. Compare le nombre de lignes obtenues et l’ordre des trois colonnes de chaque <code>SELECT</code>.</p>
    <ul class="test-links">
        <li><a href="?mode=corrected&amp;category_id=1#result-title">Catégorie 1 · Informatique</a></li>
        <li><a href="?mode=corrected&amp;category_id=2#result-title">Catégorie 2 · Accessoires</a></li>
        <li><a href="?mode=union#result-title">Combiner les deux catégories</a></li>
    </ul>
</section>

<p>Catégories du campus : <code>1</code> pour Informatique et <code>2</code> pour Accessoires.</p>
<div class="grid">
    <section class="panel mode-vulnerable" aria-labelledby="vulnerable-title">
        <h2 id="vulnerable-title">Version vulnérable</h2>
        <p>La saisie de catégorie est intégrée au texte SQL.</p>
        <form class="search-form" method="get" action="/activite5.php">
            <input type="hidden" name="mode" value="vulnerable">
            <label for="category-vulnerable">Identifiant de catégorie
                <input id="category-vulnerable" name="category_id" type="text" value="<?= auditEscape($categoryInput) ?>" required>
            </label>
            <button type="submit">Chercher (vulnérable)</button>
        </form>
    </section>
    <section class="panel mode-corrected" aria-labelledby="corrected-title">
        <h2 id="corrected-title">Version corrigée</h2>
        <p>La catégorie est validée puis transmise comme valeur liée à PDO.</p>
        <form class="search-form" method="get" action="/activite5.php">
            <input type="hidden" name="mode" value="corrected">
            <label for="category-corrected">Identifiant de catégorie
                <input id="category-corrected" name="category_id" type="text" value="<?= auditEscape($categoryInput) ?>" required>
            </label>
            <button type="submit">Chercher (corrigé)</button>
        </form>
    </section>
</div>

<?php if ($isSubmitted): ?>
    <section class="panel" aria-labelledby="result-title">
        <h2 id="result-title"><?= auditEscape($modeTitle) ?> · résultat</h2>
        <?php if ($sql !== null): ?>
            <pre><?= auditEscape($sql) ?></pre>
            <?php if ($mode === 'union' && $errorMessage === null): ?>
                <p>Paramètres liés <code>:category_a = 1</code> et <code>:category_b = 2</code>. Les deux résultats ont les mêmes colonnes dans le même ordre.</p>
            <?php elseif ($mode === 'corrected' && $errorMessage === null): ?>
                <p>Paramètre lié <code>:category_id = <?= $categoryId ?></code>.</p>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($errorMessage !== null): ?>
            <p role="alert"><?= auditEscape($errorMessage) ?></p>
        <?php elseif ($products === []): ?>
            <p>Aucun produit retourné.</p>
        <?php else: ?>
            <p><?= count($products) ?> produit(s) retourné(s).</p>
            <div class="table-wrap">
                <table>
                    <caption>Colonnes renvoyées par MySQL</caption>
                    <thead><tr><th scope="col">id</th><th scope="col">name</th><th scope="col">price</th></tr></thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?= auditEscape((string) $product['id']) ?></td>
                                <td><?= auditEscape((string) $product['name']) ?></td>
                                <td><?= auditEscape((string) $product['price']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php auditEnd(5); ?>

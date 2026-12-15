<?php
declare(strict_types=1);
require __DIR__ . '/audit.php';
require dirname(__DIR__) . '/src/Database.php';

$start = hrtime(true);
$modes = [
    'vulnerable' => ['1. Mode vulnérable · Blind SQLi booléenne', 'L’identifiant est concaténé directement dans la requête. Quand la recherche aboutit, la page répond « Produit trouvé » ou « Produit introuvable » avec le même statut HTTP.'],
    'corrected' => ['2. Mode corrigé · Validation et requête préparée', 'L’identifiant est validé comme entier positif (FILTER_VALIDATE_INT) puis lié via PDO::PARAM_INT.'],
];
$rawMode = $_GET['mode'] ?? 'vulnerable';
$mode = is_string($rawMode) && isset($modes[$rawMode]) ? $rawMode : 'vulnerable';
$submitted = array_key_exists('id', $_GET);
$rawId = $_GET['id'] ?? '';
$idText = is_string($rawId) ? $rawId : '';
$status = 200;
$found = false;
$error = null;
$executedSql = null;
$boundId = null;

if ($submitted) {
    try {
        $pdo = labDatabase();
        if ($mode === 'corrected') {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!is_int($id)) {
                $status = 400;
                $error = 'Identifiant invalide : saisis un entier supérieur ou égal à 1.';
            } else {
                $sql = 'SELECT id FROM products WHERE id = :id';
                $statement = $pdo->prepare($sql);
                $statement->bindValue(':id', $id, PDO::PARAM_INT);
                $executedSql = $sql;
                $boundId = $id;
                $statement->execute();
                $found = $statement->fetchColumn() !== false;
            }
        } else {
            // Mode vulnérable : concaténation directe de $_GET['id']
            $sql = "SELECT id FROM products WHERE id = $idText";
            $executedSql = $sql;
            $statement = $pdo->query($sql);
            $found = $statement->fetchColumn() !== false;
        }
    } catch (PDOException $exception) {
        error_log('Activite 7 : ' . $exception->getMessage());
        $status = 500;
        $error = 'La recherche a échoué.';
    }
}

http_response_code($status);
$elapsed = (hrtime(true) - $start) / 1_000_000;
auditStart(7);
?>
<section class="panel" aria-labelledby="tests-title">
    <h2 id="tests-title">Comparer les réponses booléennes</h2>
    <p>Observe comment deux conditions SQL injectées (<code>1 AND 1=1</code> vs <code>1 AND 1=2</code>) produisent deux réponses différentes sans afficher de données ni d’erreur SQL.</p>
    <?php auditTestLinks([
        ['Produit 1 · vulnérable', '/activite7.php?mode=vulnerable&id=1#observation'],
        ['Produit 999 · vulnérable', '/activite7.php?mode=vulnerable&id=999#observation'],
        ['Condition vraie (1 AND 1=1)', '/activite7.php?mode=vulnerable&id=1+AND+1%3D1#observation'],
        ['Condition fausse (1 AND 1=2)', '/activite7.php?mode=vulnerable&id=1+AND+1%3D2#observation'],
        ['1 AND 1=1 · corrigé', '/activite7.php?mode=corrected&id=1+AND+1%3D1#observation'],
        ['Produit 1 · corrigé', '/activite7.php?mode=corrected&id=1#observation'],
    ]); ?>
</section>

<div class="grid">
    <?php foreach ($modes as $key => [$title, $hint]): ?>
        <section class="panel <?= $key === 'corrected' ? 'mode-corrected' : 'mode-vulnerable' ?>" aria-labelledby="<?= auditEscape($key) ?>-title">
            <h2 id="<?= auditEscape($key) ?>-title"><?= auditEscape($title) ?></h2>
            <p><?= auditEscape($hint) ?></p>
            <form class="search-form" method="get" action="/activite7.php#observation">
                <input type="hidden" name="mode" value="<?= auditEscape($key) ?>">
                <label for="<?= auditEscape($key) ?>-id">Identifiant du produit
                    <input id="<?= auditEscape($key) ?>-id" name="id" type="text" maxlength="120" value="<?= auditEscape($idText) ?>" placeholder="1 ou 1 AND 1=1" required>
                </label>
                <button type="submit">Tester la recherche</button>
            </form>
        </section>
    <?php endforeach; ?>
</div>

<?php if ($submitted): ?>
    <section class="panel" id="observation" aria-labelledby="result-title">
        <h2 id="result-title">Observation · <?= auditEscape($modes[$mode][0]) ?></h2>
        <?php if ($error !== null): ?>
            <p role="alert"><?= auditEscape($error) ?></p>
        <?php else: ?>
            <p class="boolean-reply"><strong><?= $found ? 'Produit trouvé' : 'Produit introuvable' ?></strong></p>
            <?php if ($boundId !== null): ?>
                <p>Paramètre entier lié <code>:id = <?= auditEscape((string) $boundId) ?></code>.</p>
            <?php endif; ?>
        <?php endif; ?>
        <?php auditSqlMetrics($status, $elapsed, $executedSql, true); ?>
    </section>
<?php endif; ?>

<section class="panel" aria-labelledby="interpretation-title">
    <h2 id="interpretation-title">Pourquoi cette page reste vulnérable sans message d’erreur</h2>
    <p>Quand la requête aboutit, les deux résultats utilisent <code>HTTP 200</code>. Une erreur de requête reçoit <code>HTTP 500</code> et le message « La recherche a échoué. ».</p>
</section>
<?php auditEnd(7); ?>

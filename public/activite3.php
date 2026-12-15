<?php
declare(strict_types=1);
require __DIR__ . '/audit.php';
require dirname(__DIR__) . '/src/Database.php';

$rawIdInput = $_GET['id'] ?? '';
$rawId = is_string($rawIdInput) ? $rawIdInput : '';
$isSubmitted = array_key_exists('id', $_GET);
$id = null;
$students = [];
$errorMessage = null;
$valueBound = false;
$sql = 'SELECT id, name, email, department FROM students WHERE id = :id';

if ($isSubmitted) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if ($id === false || $id === null || $id < 1) {
        http_response_code(400);
        $errorMessage = 'Identifiant invalide : saisis un entier supérieur ou égal à 1.';
    } else {
        try {
            $pdo = labDatabase();

            $statement = $pdo->prepare($sql);
            $statement->bindValue(':id', $id, PDO::PARAM_INT);
            $valueBound = true;
            $statement->execute();
            $students = $statement->fetchAll();
        } catch (PDOException $exception) {
            error_log('Erreur PDO activité 3 : ' . $exception->getMessage());
            http_response_code(503);
            $errorMessage = 'La base de données est momentanément indisponible.';
        }
    }
}

$validId = is_int($id) && $id >= 1;
$queryCompleted = $isSubmitted && $errorMessage === null;
auditStart(3);
?>
<section class="panel" aria-labelledby="search-title">
    <h2 id="search-title">Vérifier la validation et la liaison PDO</h2>
    <p>Compare une recherche qui trouve une fiche, une recherche sans résultat et une saisie rejetée avant l’accès à MySQL.</p>
    <ul class="test-links">
        <li><a href="?id=1#trace-title"><code>1</code> · identifiant existant</a></li>
        <li><a href="?id=999#trace-title"><code>999</code> · identifiant absent</a></li>
        <li><a href="?id=abc#trace-title"><code>abc</code> · format invalide</a></li>
    </ul>
    <form class="search-form" method="get" action="/activite3.php">
        <label for="id">Identifiant étudiant
            <input id="id" name="id" type="text" value="<?= auditEscape($rawId) ?>" required>
        </label>
        <button type="submit">Rechercher</button>
    </form>
</section>

<section class="panel" aria-labelledby="trace-title">
    <h2 id="trace-title">Le trajet de la valeur</h2>
    <p>Modèle de requête</p>
    <pre><?= auditEscape($sql) ?></pre>
    <?php
    auditTrace([
        ['Validation PHP', $validId ? 'Entier positif accepté' : ($isSubmitted ? 'Saisie rejetée · HTTP 400' : 'En attente du formulaire'), $validId ? 'ok' : ($isSubmitted ? 'stop' : 'idle')],
        ['Paramètre PDO', $valueBound ? ':id reçoit l’entier ' . $id : 'Aucune valeur liée', $valueBound ? 'ok' : 'idle'],
        ['Résultat MySQL', $queryCompleted ? ($students === [] ? 'Recherche exécutée · aucune fiche' : 'Recherche exécutée · fiche trouvée') : 'Aucun résultat SQL disponible', $queryCompleted ? 'ok' : ($validId && $errorMessage !== null ? 'stop' : 'idle')],
    ]);
    ?>
</section>

<?php if ($isSubmitted): ?>
    <section class="panel" aria-labelledby="result-title">
        <h2 id="result-title">Résultat de la recherche</h2>
        <?php if ($errorMessage !== null): ?>
            <p role="alert"><?= auditEscape($errorMessage) ?></p>
        <?php elseif ($students === []): ?>
            <p>Aucun étudiant trouvé pour cet identifiant.</p>
        <?php else: ?>
            <div class="results">
                <?php foreach ($students as $student): ?>
                    <article class="record">
                        <h3><?= auditEscape($student['name']) ?></h3>
                        <p>ID <?= auditEscape((string) $student['id']) ?> · <?= auditEscape($student['department']) ?></p>
                        <p><?= auditEscape($student['email']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php auditEnd(3); ?>

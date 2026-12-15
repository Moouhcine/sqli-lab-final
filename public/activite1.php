<?php
declare(strict_types=1);
require __DIR__ . '/audit.php';
require dirname(__DIR__) . '/src/Database.php';

$id = $_GET['id'] ?? null;
$isSubmitted = $id !== null && $id !== '';
$students = [];
$errorMessage = null;
$sql = 'SELECT id, name, email, department FROM students WHERE id = :id';

if ($isSubmitted) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!is_int($id)) {
        http_response_code(400);
        $errorMessage = 'Saisis un identifiant entier supérieur ou égal à 1.';
    } else {
        try {
            $pdo = labDatabase();
            $statement = $pdo->prepare($sql);
            $statement->bindValue(':id', $id, PDO::PARAM_INT);
            $statement->execute();
            $students = $statement->fetchAll();
        } catch (PDOException $exception) {
            error_log('Erreur PDO activité 1 : ' . $exception->getMessage());
            http_response_code(503);
            $errorMessage = 'La base de données est momentanément indisponible.';
        }
    }
}

$validId = is_int($id);
$queryCompleted = $isSubmitted && $errorMessage === null;
$rowCount = count($students);
auditStart(1);
?>
<section class="panel" aria-labelledby="annuaire-title">
    <h2 id="annuaire-title">Annuaire du campus</h2>
    <p>Dans les outils de développement, ouvre l’onglet Réseau. Lance une recherche avec <code>1</code>, puis repère la méthode, le paramètre <code>id</code> et le statut de la réponse.</p>
    <form class="search-form" method="get" action="/activite1.php">
        <label for="id">Identifiant étudiant
            <input id="id" name="id" type="number" min="1" step="1" value="<?= $validId ? $id : '' ?>" required>
        </label>
        <button type="submit">Rechercher</button>
    </form>
</section>

<section class="panel" aria-labelledby="trace-title">
    <h2 id="trace-title">Du clic au résultat</h2>
    <?php
    auditTrace([
        ['Navigateur', $validId ? 'GET avec id=' . $id : ($isSubmitted ? 'Formulaire reçu' : 'En attente du formulaire'), $isSubmitted ? 'ok' : 'idle'],
        ['PHP', $validId ? 'Identifiant lu dans $_GET' : ($isSubmitted ? 'Identifiant rejeté' : 'Lecture du paramètre id'), $validId ? 'ok' : ($isSubmitted ? 'stop' : 'idle')],
        ['MySQL via PDO', $queryCompleted ? 'Recherche dans students par identifiant' : ($validId ? 'Recherche interrompue' : 'En attente d’un identifiant valide'), $queryCompleted ? 'ok' : ($validId ? 'stop' : 'idle')],
        ['Page HTML', $queryCompleted ? $rowCount . ' fiche(s) trouvée(s)' : 'Résultat en attente', $queryCompleted ? 'ok' : 'idle'],
    ]);
    ?>
</section>

<?php if ($isSubmitted): ?>
    <section class="panel" aria-labelledby="result-title">
        <h2 id="result-title">Résultat de la recherche</h2>
        <p>Statut de la réponse <code>HTTP <?= http_response_code() ?: 200 ?></code></p>
        <?php if ($queryCompleted): ?>
            <p>Modèle SQL transmis à PDO et valeur liée <code>:id = <?= $id ?></code></p>
            <pre><?= auditEscape($sql) ?></pre>
        <?php endif; ?>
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
<?php auditEnd(1); ?>

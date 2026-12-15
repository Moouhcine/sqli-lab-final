<?php
declare(strict_types=1);
require __DIR__ . '/audit.php';
require dirname(__DIR__) . '/src/Database.php';

// Démonstration volontairement vulnérable, réservée au labo local.
$idInput = $_GET['id'] ?? '';
$id = is_string($idInput) ? $idInput : '';
$students = [];
$errorMessage = null;
$sql = null;

try {
    $pdo = labDatabase();

    if ($id !== '') {
        // Activité pédagogique : l'entrée est concaténée, donc interprétée comme SQL.
        $sql = "SELECT id, name, email, department FROM students WHERE id = $id";
        $students = $pdo->query($sql)->fetchAll();
    }
} catch (PDOException $exception) {
    error_log('Erreur PDO activité 2 : ' . $exception->getMessage());
    $errorMessage = 'La requête a échoué. Consulte le journal du serveur pour les détails.';
}

auditStart(2);
?>
<section class="panel mode-vulnerable" aria-labelledby="search-title">
    <h2 id="search-title">Recherche d’un étudiant · version vulnérable</h2>
    <p>Saisis <code>1</code> pour voir la requête et la fiche renvoyée. Compare ensuite cette recherche au filtre élargi présenté ci-dessous.</p>
    <form class="search-form" method="get" action="/activite2.php">
        <label for="id">Identifiant étudiant
            <input id="id" name="id" type="text" value="<?= auditEscape($id) ?>" required>
        </label>
        <button type="submit">Envoyer</button>
    </form>
</section>

<?php if ($id !== '' || $errorMessage !== null): ?>
    <section class="panel" aria-labelledby="result-title">
        <h2 id="result-title">Observation</h2>
        <?php if ($sql !== null): ?>
            <p>Valeur reçue <code><?= auditEscape($id) ?></code>. Le surlignage indique où PHP l’a insérée dans le texte SQL.</p>
            <pre class="syntax"><?= auditEscape(substr($sql, 0, -strlen($id))) ?><mark class="value"><?= auditEscape($id) ?></mark></pre>
        <?php endif; ?>
        <p><a href="/activite3.php?id=1#trace-title">Comparer la liaison du paramètre avec l’identifiant 1</a></p>
        <?php if ($errorMessage !== null): ?>
            <p role="alert"><?= auditEscape($errorMessage) ?></p>
        <?php elseif ($students === []): ?>
            <p>Aucun étudiant retourné.</p>
        <?php else: ?>
            <p><?= count($students) ?> étudiant(s) retourné(s).</p>
            <div class="results">
                <?php foreach ($students as $student): ?>
                    <article class="record">
                        <h3><?= auditEscape((string) $student['name']) ?></h3>
                        <p>ID <?= auditEscape((string) $student['id']) ?> · <?= auditEscape((string) $student['department']) ?></p>
                        <p><?= auditEscape((string) $student['email']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<section class="panel" id="comparaison" aria-labelledby="comparison-title">
    <h2 id="comparison-title">Un identifiant, deux filtres</h2>
    <p>Dans la première colonne, on garde seulement la fiche d’identifiant <code>1</code>. Dans la seconde, un filtre simulé accepte chaque fiche. Les lignes de départ sont les mêmes.</p>
    <div class="table-wrap">
        <table class="filter-comparison">
            <caption>Comparaison sur trois fiches fictives</caption>
            <thead>
                <tr><th scope="col">Fiche</th><th scope="col">Filtre <code>id = 1</code></th><th scope="col">Filtre élargi · simulation</th></tr>
            </thead>
            <tbody>
                <tr><th scope="row">ID 1</th><td>Retenue</td><td>Retenue</td></tr>
                <tr><th scope="row">ID 2</th><td>Écartée</td><td>Retenue</td></tr>
                <tr><th scope="row">ID 3</th><td>Écartée</td><td>Retenue</td></tr>
            </tbody>
            <tfoot>
                <tr><th scope="row">Total</th><td>1 fiche</td><td>3 fiches simulées</td></tr>
            </tfoot>
        </table>
    </div>
    <p>Repère dans la requête affichée la frontière entre la condition écrite dans le code et la valeur fournie par le formulaire.</p>
</section>
<?php auditEnd(2); ?>

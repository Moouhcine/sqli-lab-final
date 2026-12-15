<?php
declare(strict_types=1);
require __DIR__ . '/audit.php';
require dirname(__DIR__) . '/src/Database.php';

$startAt = hrtime(true);
$modes = ['vulnerable' => 'Vulnérable', 'corrected' => 'Corrigé'];
$rawMode = $_GET['mode'] ?? 'vulnerable';
$mode = is_string($rawMode) ? $rawMode : 'vulnerable';
$isProbe = $mode === 'mesure';
$probeTargetMode = ($_GET['target_mode'] ?? 'vulnerable') === 'corrected' ? 'corrected' : 'vulnerable';
$activeMode = $isProbe ? $probeTargetMode : (isset($modes[$mode]) ? $mode : 'vulnerable');

$submitted = $isProbe || array_key_exists('id', $_GET);
$rawId = $_GET['id'] ?? '';
$idText = is_string($rawId) ? $rawId : '';
$positiveId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$repetitions = $isProbe ? 1 : filter_input(INPUT_GET, 'repetitions', FILTER_VALIDATE_INT);
if (!$isProbe && !in_array($repetitions, [3, 5, 7], true)) {
    $repetitions = 5;
}

$sampleCounts = [3, 5, 7];
$measurements = [];
$status = 200;
$error = null;
$executedSql = null;
$boundId = null;

if ((($isProbe && $probeTargetMode === 'corrected') || ($submitted && $activeMode === 'corrected')) && !is_int($positiveId)) {
    $status = 400;
    $error = 'Identifiant invalide : saisis un entier supérieur ou égal à 1.';
} elseif ($submitted) {
    try {
        $pdo = labDatabase();
        if ($activeMode === 'corrected') {
            $sql = 'SELECT id FROM products WHERE id = :id';
            $statement = $pdo->prepare($sql);
            $statement->bindValue(':id', $positiveId, PDO::PARAM_INT);
            $boundId = $positiveId;
            for ($trial = 0; $trial < $repetitions; $trial++) {
                $trialStart = hrtime(true);
                $executedSql = $sql;
                $statement->execute();
                $statement->fetchColumn();
                $statement->closeCursor();
                $measurements[] = (hrtime(true) - $trialStart) / 1_000_000;
            }
        } else {
            // Mode vulnérable : concaténation directe permettant l'exécution réelle de SLEEP()
            $sqlId = $idText;
            $sql = "SELECT id FROM products WHERE id = $sqlId";
            for ($trial = 0; $trial < $repetitions; $trial++) {
                $trialStart = hrtime(true);
                $executedSql = $sql;
                $statement = $pdo->query($sql);
                $statement->fetchColumn();
                $statement->closeCursor();
                $measurements[] = (hrtime(true) - $trialStart) / 1_000_000;
            }
        }
    } catch (PDOException $exception) {
        error_log('Activite 8 : ' . $exception->getMessage());
        $status = 500;
        $error = 'La mesure est momentanément indisponible.';
    }
}

http_response_code($status);
if ($isProbe) {
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-store');
    echo auditEscape($error ?? 'Recherche terminée.');
    return;
}

$elapsed = (hrtime(true) - $startAt) / 1_000_000;
$hasResults = $submitted && $error === null;
$stats = [];
if ($hasResults) {
    $sorted = $measurements;
    sort($sorted, SORT_NUMERIC);
    $sampleCount = count($sorted);
    $stats = [
        'Minimum' => $sorted[0],
        'Médiane' => ($sorted[intdiv($sampleCount - 1, 2)] + $sorted[intdiv($sampleCount, 2)]) / 2,
        'Moyenne' => array_sum($sorted) / $sampleCount,
    ];
}
auditStart(8);
?>
<div class="timing-workbench">
    <section class="timing-controls" aria-labelledby="controls-title">
        <h2 class="timing-section-label" id="controls-title">Mesures MySQL</h2>
        <details class="timing-presets">
            <summary id="tests-title">Essais de référence</summary>
            <p>Compare <code>1 AND IF(1=1, SLEEP(1), 0)</code> (délai réel d’environ 1 000 ms par essai) et <code>1 AND IF(1=2, SLEEP(1), 0)</code> (exécution immédiate), puis vérifie le rejet en mode corrigé.</p>
            <?php auditTestLinks([
                ['Témoin normal (id=1)', '/activite8.php?mode=vulnerable&id=1&repetitions=3#observation'],
                ['Condition vraie · SLEEP(1)', '/activite8.php?mode=vulnerable&id=1+AND+IF%281%3D1%2C+SLEEP%281%29%2C+0%29&repetitions=3#observation'],
                ['Condition fausse · sans délai', '/activite8.php?mode=vulnerable&id=1+AND+IF%281%3D2%2C+SLEEP%281%29%2C+0%29&repetitions=3#observation'],
                ['SLEEP(1) · mode corrigé', '/activite8.php?mode=corrected&id=1+AND+IF%281%3D1%2C+SLEEP%281%29%2C+0%29&repetitions=3#observation'],
                ['Témoin normal · corrigé', '/activite8.php?mode=corrected&id=1&repetitions=3#observation'],
            ]); ?>
        </details>

        <?php foreach ($modes as $key => $label): ?>
            <section class="panel timing-control <?= $key === 'corrected' ? 'mode-corrected' : 'mode-vulnerable' ?>" aria-labelledby="<?= auditEscape($key) ?>-title">
                <h3 id="<?= auditEscape($key) ?>-title">Mode <?= auditEscape(strtolower($label)) ?></h3>
                <p><?= $key === 'corrected' ? 'Requête préparée · identifiant entier' : 'Requête construite à partir de la saisie' ?></p>
                <form class="search-form" method="get" action="/activite8.php#observation">
                    <input type="hidden" name="mode" value="<?= auditEscape($key) ?>">
                    <label for="<?= auditEscape($key) ?>-id">Identifiant du produit
                        <input id="<?= auditEscape($key) ?>-id" name="id" type="text" maxlength="120" value="<?= auditEscape($submitted ? $idText : '1') ?>" required>
                    </label>
                    <label for="<?= auditEscape($key) ?>-repetitions">Essais
                        <select id="<?= auditEscape($key) ?>-repetitions" name="repetitions">
                            <?php foreach ($sampleCounts as $count): ?>
                                <option value="<?= $count ?>"<?= $repetitions === $count ? ' selected' : '' ?>><?= $count ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button type="submit">Mesurer <span aria-hidden="true">↗</span></button>
                </form>
            </section>
        <?php endforeach; ?>
    </section>

    <section class="panel timing-instrument" id="observation" aria-labelledby="result-title">
        <header class="timing-instrument-head">
            <h2 id="result-title">Durée de la requête MySQL</h2>
            <?php if ($submitted): ?>
                <span class="timing-state <?= $error === null ? 'timing-ok' : 'timing-error' ?>">HTTP <?= $status ?></span>
            <?php else: ?>
                <span class="timing-state">En attente</span>
            <?php endif; ?>
        </header>
        <?php if ($submitted): ?>
            <p class="timing-context">Mode <?= auditEscape(strtolower($modes[$activeMode])) ?><?= $hasResults ? ' · ' . count($measurements) . ' essais' : '' ?></p>
        <?php endif; ?>
        <?php if ($error !== null): ?>
            <p class="timing-alert" role="alert"><?= auditEscape($error) ?></p>
        <?php endif; ?>
        <dl class="timing-stats">
            <?php foreach (['Minimum', 'Médiane', 'Moyenne'] as $label): ?>
                <div>
                    <dt><?= $label ?></dt>
                    <dd><?php if ($hasResults): ?><?= number_format($stats[$label], 2, ',', ' ') ?> <span>ms</span><?php else: ?>—<?php endif; ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
        <div class="timing-plot" data-timing-plot="server" data-trials="<?= $repetitions ?>" aria-hidden="true"<?= $hasResults ? ' hidden' : '' ?>>
            <?php if (!$hasResults): ?>
                <p class="timing-plot-empty"><?= $error === null ? 'Lance une série pour afficher les durées.' : 'Aucune série à tracer.' ?></p>
            <?php endif; ?>
        </div>
        <?php if ($hasResults): ?>
            <details class="timing-details" open>
                <summary>Durée de chaque essai</summary>
                <div class="table-wrap">
                    <table class="timing-table">
                        <thead>
                            <tr><th scope="col">Essai</th><th scope="col">Durée (ms)</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($measurements as $index => $ms): ?>
                                <tr data-timing-ms="<?= $ms ?>">
                                    <th scope="row"><?= $index + 1 ?></th>
                                    <td><?= number_format($ms, 2, ',', ' ') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php endif; ?>
        <?php if ($executedSql !== null): ?>
            <details class="timing-details timing-query">
                <summary>Requête SQL</summary>
                <pre><?= auditEscape($executedSql) ?></pre>
                <?php if ($boundId !== null): ?>
                    <p>Entier lié <code>:id = <?= $boundId ?></code></p>
                <?php endif; ?>
            </details>
        <?php endif; ?>
        <?php if ($submitted): ?>
            <p class="timing-context timing-php">Traitement PHP complet <code><?= number_format($elapsed, 2, ',', ' ') ?> ms</code></p>
        <?php endif; ?>
    </section>
</div>

<section class="panel timing-browser" data-timing-browser aria-labelledby="browser-timing-title" hidden>
    <header class="timing-instrument-head">
        <h2 id="browser-timing-title">Aller-retour HTTP depuis le navigateur</h2>
    </header>
    <p>5 requêtes successives, avec un délai maximal de 5 secondes chacune. La durée inclut le trajet réseau.</p>
    <form class="search-form" id="browser-timing-form">
        <label for="browser-mode">Mode ciblé
            <select id="browser-mode" name="target_mode">
                <option value="vulnerable"<?= $activeMode === 'vulnerable' ? ' selected' : '' ?>>Vulnérable</option>
                <option value="corrected"<?= $activeMode === 'corrected' ? ' selected' : '' ?>>Corrigé</option>
            </select>
        </label>
        <label for="browser-product-id">Identifiant du produit
            <input id="browser-product-id" name="id" type="text" maxlength="120" value="<?= is_int($positiveId) ? $positiveId : 1 ?>" required>
        </label>
        <button type="submit">Mesurer <span aria-hidden="true">↗</span></button>
    </form>
    <p data-timing-summary role="status">En attente d’une mesure.</p>
    <div class="timing-plot" data-timing-plot="browser" data-trials="5" aria-hidden="true" hidden></div>
    <ol data-timing-samples aria-label="Mesures depuis le navigateur" hidden></ol>
</section>

<?php auditEnd(8); ?>

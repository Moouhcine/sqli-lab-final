<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/Project.php';

projectGuard();
projectStart('Accueil');
$witnessQuery = http_build_query([
    'mode' => 'vulnerable',
    'category_id' => ScenarioRunner::UNION_INJECTION,
]);
$comparisonQuery = http_build_query([
    'compare' => '1',
    'mode' => 'vulnerable',
    'category_id' => ScenarioRunner::UNION_INJECTION,
]);
?>
<header class="project-hero">
    <h1><span>Où la donnée</span> <span>devient du SQL.</span></h1>
    <p class="data">9 activités · 11 scénarios · local uniquement</p>
</header>
<section class="investigation-dashboard" aria-labelledby="incident-title" data-investigation-dashboard>
    <div class="investigation-heading">
        <p class="scenario-card-eyebrow">DOSSIER · 01 / CATALOGUE FICTIF</p>
        <h2 id="incident-title">Incident : la requête a exposé le catalogue</h2>
        <p>Enquête sur un catalogue fictif. Observe un témoin local, rejoue exactement le même cas contre la correction, puis rédige ton rapport.</p>
        <p class="investigation-summary" role="status" data-investigation-summary>Progression enregistrée dans ce navigateur.</p>
    </div>
    <ol class="investigation-timeline">
        <li data-investigation-step="union-observation">
            <span class="timeline-number" aria-hidden="true">01</span>
            <div>
                <h3>Observer le témoin</h3>
                <p>Compare le résultat de la requête vulnérable au filtre de catégorie attendu, sur des données fictives.</p>
                <a class="investigation-action" href="<?= projectUrl('union') . '?' . auditEscape($witnessQuery) ?>#observation">Lancer le témoin prédéfini <span aria-hidden="true">→</span></a>
            </div>
            <span class="progress-label" data-progress-label>À faire</span>
        </li>
        <li data-investigation-step="union-defense">
            <span class="timeline-number" aria-hidden="true">02</span>
            <div>
                <h3>Vérifier la défense</h3>
                <p>La même entrée passe dans les deux modes : compare la requête et la réponse corrigées.</p>
                <a class="investigation-action" href="<?= projectUrl('union') . '?' . auditEscape($comparisonQuery) ?>#observation">Comparer vulnérable / corrigé <span aria-hidden="true">→</span></a>
            </div>
            <span class="progress-label" data-progress-label>À faire</span>
        </li>
        <li data-investigation-step="report">
            <span class="timeline-number" aria-hidden="true">03</span>
            <div>
                <h3>Rendre compte</h3>
                <p>Consigne l’impact, la cause, la correction et la preuve de non-régression.</p>
                <a class="investigation-action" href="/incident-report.php">Ouvrir le rapport d’incident <span aria-hidden="true">→</span></a>
            </div>
            <span class="progress-label" data-progress-label>À faire</span>
        </li>
    </ol>
    <p class="investigation-privacy">Les essais utilisent des données fictives. La progression ne conserve que des étapes terminées, jamais les saisies, requêtes ou mots de passe.</p>
</section>
<section class="section-line" id="scenarios" aria-labelledby="scenario-index-title">
    <h2 id="scenario-index-title">Scénarios du projet final</h2>
    <p class="catalog-intro">Explore les scénarios SQL et les failles applicatives, de la saisie à la correction. Les témoins proposés sont bornés au labo local.</p>
    <ol class="project-catalog scenario-catalog">
        <?php $number = 0; ?>
        <?php foreach (projectCatalog() as $slug => $scenario): ?>
            <?php $number++; ?>
            <li data-scenario-card="<?= auditEscape($slug) ?>">
                <a href="<?= projectUrl($slug) ?>">
                    <span class="scenario-card-visual" aria-hidden="true">
                        <span class="scenario-card-label"><?= auditEscape($scenario['eyebrow'] ?? ('SQL LAB · ' . sprintf('%02d', $number))) ?></span>
                        <span class="scenario-card-number"><?= sprintf('%02d', $number) ?></span>
                        <span class="scenario-card-orbit"></span>
                        <span class="scenario-card-arrow">↗</span>
                    </span>
                    <span class="scenario-card-copy">
                        <span class="scenario-card-eyebrow">Scénario <?= sprintf('%02d', $number) ?></span>
                        <strong><?= auditEscape($scenario['title']) ?></strong>
                        <span class="quiet"><?= auditEscape($scenario['description']) ?></span>
                        <span class="scenario-progress" data-scenario-progress>À explorer</span>
                        <span class="scenario-card-action">Découvrir le scénario <span aria-hidden="true">→</span></span>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
<section class="section-line" id="activites" aria-labelledby="parcours-title">
    <h2 id="parcours-title">Activités du TP</h2>
    <ol class="project-catalog">
        <?php foreach (auditActivities() as $number => [$name, $description]): ?>
            <li>
                <a href="/activite<?= $number ?>.php">
                    <span class="data list-number" aria-hidden="true"><?= sprintf('%02d', $number) ?></span>
                    <strong><?= auditEscape($name) ?></strong>
                    <span class="quiet"><?= auditEscape($description) ?></span>
                    <span aria-hidden="true">→</span>
                </a>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
<?php projectEnd(); ?>

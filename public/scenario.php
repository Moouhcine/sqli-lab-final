<?php
declare(strict_types=1);
require __DIR__ . '/audit.php';

$scenarios = auditScenarios();
$key = $_GET['scenario'] ?? '';
$scenario = is_string($key) ? ($scenarios[$key] ?? null) : null;
if ($scenario === null) {
    http_response_code(404);
    auditStart(null, ['title' => 'Scénario introuvable', 'description' => 'Choisis un scénario dans le parcours.']);
    auditEnd();
    return;
}

auditStart(null, $scenario);
?>
<div class="scenario-layout">
    <aside class="panel scenario-sidebar">
        <nav aria-label="Scénarios de la partie IV">
            <h2>Scénarios</h2>
            <ul class="navigation">
                <?php foreach ($scenarios as $slug => $item): ?>
                    <li>
                        <a href="<?= auditScenarioUrl($slug) ?>"<?= $key === $slug ? ' aria-current="page"' : '' ?>>
                            <span><?= auditEscape($item['title']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </aside>
    <div>
        <section class="panel">
            <h2>Protocole d’observation</h2>
            <dl class="observation-list">
                <dt>Saisie</dt><dd><?= auditEscape($scenario['input']) ?></dd>
                <dt>Requête et résultat à relever</dt><dd><?= auditEscape($scenario['observation']) ?></dd>
                <dt>Correction</dt><dd><?= auditEscape($scenario['correction']) ?></dd>
            </dl>
        </section>
        <?php if ($scenario['entries'] !== []): ?>
            <div class="grid">
                <section class="panel mode-vulnerable">
                    <h2><?= auditEscape($scenario['demonstration_title'] ?? 'Version vulnérable') ?></h2>
                    <a href="<?= auditEscape($scenario['entries'][0]) ?>"><?= auditEscape($scenario['demonstration_link'] ?? 'Ouvrir le formulaire et observer le résultat') ?></a>
                </section>
                <section class="panel mode-corrected">
                    <h2>Version corrigée</h2>
                    <a href="<?= auditEscape($scenario['entries'][1]) ?>">Ouvrir le formulaire et vérifier la correction</a>
                </section>
            </div>
        <?php else: ?>
            <p class="panel"><strong>À développer.</strong> Cette fiche présente le protocole prévu. Les deux modes et leurs zones de résultats seront accessibles ici une fois implémentés.</p>
        <?php endif; ?>
    </div>
</div>
<?php auditEnd(); ?>

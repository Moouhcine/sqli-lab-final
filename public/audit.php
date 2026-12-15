<?php
declare(strict_types=1);

function auditActivities(): array
{
    return [
        1 => ['Le trajet d’une recherche', 'Suis un identifiant du formulaire à la fiche étudiante, via PHP et MySQL.'],
        2 => ['L’origine de la requête', 'Repère où commence une injection SQL en suivant la construction de la requête.'],
        3 => ['Le contrôle à l’entrée', 'Distingue une saisie rejetée d’une recherche sans résultat avec PDO.'],
        4 => ['Les deux décisions de connexion', 'Sépare la recherche du compte de la vérification du mot de passe.'],
        5 => ['Les résultats de UNION', 'Observe les colonnes et les lignes avant et après UNION.'],
        6 => ['Les erreurs SQL', 'Compare le message affiché au visiteur et le détail conservé dans le journal du serveur.'],
        7 => ['Injection aveugle booléenne', 'Observe l’information que peut transmettre un simple résultat trouvé ou introuvable.'],
        8 => ['Injection aveugle temporelle', 'Compare les durées mesurées côté serveur et depuis le navigateur.'],
        9 => ['Injection dans ORDER BY', 'Trie le catalogue et observe comment le serveur résout les choix reçus.'],
    ];
}

function auditEscape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function auditScenarios(): array
{
    return require __DIR__ . '/scenario-plan.php';
}

function auditScenarioUrl(string $key): string
{
    return '/scenario.php?scenario=' . rawurlencode($key);
}

function auditAssetUrl(string $file): string
{
    $version = substr(hash_file('sha256', __DIR__ . '/assets/' . $file), 0, 12);
    return '/assets/' . $file . '?v=' . $version;
}

function auditStart(?int $activity = null, ?array $scenario = null): void
{
    header('Cache-Control: no-cache');
    $activities = auditActivities();
    $activityScenario = [
        2 => 'numerique', 3 => 'numerique', 4 => 'authentification', 5 => 'union',
        6 => 'erreurs', 7 => 'aveugle-booleenne', 8 => 'aveugle-temporelle', 9 => 'tri',
    ][$activity ?? 0] ?? null;
    $isHome = $activity === null && $scenario === null;
    $title = $scenario['title'] ?? ($isHome ? 'Comprendre les injections SQL' : $activities[$activity][0]);
    $description = $scenario['description'] ?? ($isHome
        ? 'Fais un essai, lis la requête et le résultat, puis vérifie ce que change la correction.'
        : $activities[$activity][1]);
    ?>
<!doctype html>
<html lang="fr"<?= $activity === 8 ? ' class="timing-console"' : '' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= auditEscape($title) ?> · SQLi Lab</title>
    <link rel="icon" type="image/png" sizes="32x32" href="<?= auditEscape(auditAssetUrl('favicon-32.png')) ?>">
    <link rel="stylesheet" href="<?= auditEscape(auditAssetUrl('audit.css')) ?>">
    <script defer src="<?= auditEscape(auditAssetUrl('audit.js')) ?>"></script>
    <script defer src="<?= auditEscape(auditAssetUrl('ascii-background.js')) ?>"></script>
    <?php if ($activity === 8): ?>
        <link rel="stylesheet" href="<?= auditEscape(auditAssetUrl('timing.css')) ?>">
        <script defer src="<?= auditEscape(auditAssetUrl('timing.js')) ?>"></script>
    <?php endif; ?>
</head>
<body>
    <canvas class="ascii-background" aria-hidden="true"></canvas>
    <a class="skip-link" href="#contenu">Aller au contenu</a>
    <div class="shell">
        <header class="topbar">
            <a class="brand" href="/"<?= $isHome ? ' aria-current="page"' : '' ?>>
                <span class="brand-icon" aria-hidden="true">⌘</span>
                <span>SQLi Lab</span>
            </a>
            <a class="menu-trigger" href="/#activites" data-menu-fallback>Le parcours <span aria-hidden="true">↗</span></a>
            <button class="menu-trigger" type="button" data-menu-open aria-haspopup="dialog" aria-controls="navigation-drawer" hidden>
                Le parcours <span class="menu-icon" aria-hidden="true"></span>
            </button>
        </header>
        <dialog class="navigation-drawer" id="navigation-drawer" aria-labelledby="drawer-title">
            <div class="drawer-header">
                <h2 id="drawer-title">Le parcours</h2>
                <form method="dialog"><button class="drawer-close" type="submit" autofocus>Fermer <span aria-hidden="true">×</span></button></form>
            </div>
            <nav aria-label="Activités du labo">
                <p><a class="section-link" href="/#scenarios">Les 7 scénarios SQLi et 4 scénarios applicatifs</a></p>
                <ul class="navigation">
                    <?php foreach ($activities as $number => [$name]): ?>
                        <li><a href="/activite<?= $number ?>.php"<?= $activity === $number ? ' aria-current="page"' : '' ?>>
                            <span class="nav-number"><?= sprintf('%02d', $number) ?></span><span><?= auditEscape($name) ?></span>
                            <span aria-hidden="true">↗</span>
                        </a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </dialog>
        <main id="contenu">
            <?php if ($isHome): ?>
                <header class="page-heading page-heading--home">
                    <div class="hero-copy">
                        <p class="eyebrow">Laboratoire de sécurité web</p>
                        <h1 class="hero-title">Comprendre les <em>injections SQL</em></h1>
                        <p><?= auditEscape($description) ?></p>
                        <div class="hero-actions">
                            <a class="hero-action" href="/activite1.php">Commencer l’audit <span aria-hidden="true">↗</span></a>
                            <a class="section-link" href="#scenarios">Voir les scénarios <span aria-hidden="true">↓</span></a>
                        </div>
                    </div>
                    <figure class="request-comparison">
                        <figcaption>Une saisie, deux façons d’interroger MySQL</figcaption>
                        <p>Exemple du TP avec <code>id=1</code></p>
                        <div class="comparison-code">
                            <div>
                                <h2>Activité 2 · SQL construit</h2>
                                <pre>WHERE id = <mark>1</mark></pre>
                                <p>La valeur entre dans le texte SQL.</p>
                                <a href="/activite2.php?id=1#result-title">Voir le résultat de l’activité 2</a>
                            </div>
                            <div>
                                <h2>Activité 3 · Valeur liée</h2>
                                <pre>WHERE id = <mark>:id</mark></pre>
                                <p>PDO lie <code>:id</code> à l’entier <code>1</code>.</p>
                                <a href="/activite3.php?id=1#trace-title">Voir le résultat de l’activité 3</a>
                            </div>
                        </div>
                        <p>Les deux essais renvoient la même fiche. Pour comprendre la différence, regarde comment chaque version transmet l’identifiant.</p>
                    </figure>
                </header>
            <?php else: ?>
                <header class="page-heading">
                    <?php if ($scenario === null): ?>
                        <span class="eyebrow">Activité <?= sprintf('%02d', $activity) ?> / <?= count($activities) ?></span>
                    <?php else: ?>
                        <span class="eyebrow">Partie IV · Projet final</span>
                    <?php endif; ?>
                    <h1><?= auditEscape($title) ?></h1>
                    <p><?= auditEscape($description) ?></p>
                    <?php if ($scenario === null): ?>
                        <?php if ($activity === 8): ?>
                            <a class="section-link" href="#browser-timing-title">Mesurer depuis le navigateur</a>
                        <?php endif; ?>
                        <a class="section-link<?= $activity === 8 ? ' activity-scenario-link' : '' ?>" href="#reponses">Voir les réponses</a>
                        <?php if ($activityScenario !== null): ?>
                            <a class="section-link activity-scenario-link" href="<?= auditScenarioUrl($activityScenario) ?>">Fiche du scénario</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a class="section-link" href="/#scenarios">Retour aux scénarios</a>
                    <?php endif; ?>
                </header>
            <?php endif; ?>
    <?php
}

function auditTrace(array $steps): void
{
    ?>
    <ol class="trace" data-trace>
        <?php foreach ($steps as [$name, $value, $state]): ?>
            <li data-state="<?= auditEscape($state) ?>">
                <strong><?= auditEscape($name) ?></strong>
                <span><?= auditEscape($value) ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
    <?php
}

function auditTestLinks(array $links): void
{
    ?>
    <ul class="test-links" aria-label="Liens de test">
        <?php foreach ($links as [$label, $url]): ?>
            <li><a href="<?= auditEscape($url) ?>"><?= auditEscape($label) ?></a></li>
        <?php endforeach; ?>
    </ul>
    <?php
}

function auditSqlMetrics(int $status, float $elapsed, ?string $sql, bool $blind = false): void
{
    ?>
    <dl class="run-metrics">
        <div><dt>Statut HTTP</dt><dd><code><?= auditEscape((string) $status) ?></code></dd></div>
        <div><dt>Temps de traitement PHP</dt><dd><code><?= auditEscape(number_format($elapsed, 2, ',', ' ')) ?> ms</code></dd></div>
    </dl>
    <?php if ($sql !== null): ?>
        <details class="query-notes">
            <summary>Voir la requête SQL exécutée</summary>
            <?php if ($blind): ?><p>La requête n’est visible que pour la pédagogie.</p><?php endif; ?>
            <pre><?= auditEscape($sql) ?></pre>
        </details>
    <?php endif; ?>
    <?php
}

function auditInlineMarkdown(string $text): string
{
    return preg_replace('/`([^`]+)`/u', '<code>$1</code>', auditEscape($text)) ?? '';
}

function auditAnswers(int $activity): array
{
    $path = dirname(__DIR__) . '/REPONSES_TP.md';
    $markdown = is_readable($path) ? file_get_contents($path) : false;
    if ($markdown === false) {
        return [];
    }

    $sections = preg_split('/^##[ \t]+/m', $markdown) ?: [];
    foreach ($sections as $section) {
        if (!preg_match('/^Activité[ \t]+' . $activity . '\b/u', $section)) {
            continue;
        }

        preg_match_all('/^\*\*(Q(\d+)\.[^\r\n]+?)\*\*[ \t]*\R(.*?)(?=^\*\*Q\d+\.|\z)/msu', $section, $questions, PREG_SET_ORDER);
        $answers = [];
        foreach ($questions as [, $question, $number, $body]) {
            if (preg_match('/^\*\*Ta réponse(?: corrigée)?\s*:\*\*\s*(.+)\z/su', trim($body), $answer)) {
                $answers[] = [$number, $question, $answer[1]];
            }
        }

        return $answers;
    }

    return [];
}

function auditEnd(?int $activity = null): void
{
    if ($activity !== null) {
        $answers = auditAnswers($activity);
        $examples = require __DIR__ . '/audit-examples.php';
        $nextActivity = $activity + 1;
        $nextTitle = auditActivities()[$nextActivity][0] ?? null;
        ?>
        <section class="panel answers" id="reponses" aria-labelledby="answers-title">
            <h2 id="answers-title">Réponses de l’activité <?= $activity ?></h2>
            <?php if ($answers === []): ?>
                <p>Aucune réponse disponible pour cette activité.</p>
            <?php endif; ?>
            <?php foreach ($answers as [$number, $question, $answer]): ?>
                <article class="answer-card">
                    <h3><?= auditInlineMarkdown($question) ?></h3>
                    <?php foreach (preg_split('/\R[ \t]*\R/u', $answer) ?: [] as $block): ?>
                        <?php if (str_starts_with($block, '- ')): ?>
                            <ul>
                                <?php foreach (preg_split('/\R/u', $block) ?: [] as $line): ?>
                                    <li><?= auditInlineMarkdown(substr($line, 2)) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p><?= auditInlineMarkdown($block) ?></p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if (isset($examples[$number])): ?>
                        <?php [$kind, $caption, $steps] = $examples[$number]; ?>
                        <figure class="answer-example">
                            <figcaption><strong><?= auditEscape($kind) ?></strong> · <?= auditEscape($caption) ?></figcaption>
                            <dl>
                                <?php foreach ($steps as [$label, $value]): ?>
                                    <div><dt><?= auditEscape($label) ?></dt><dd><?= auditEscape($value) ?></dd></div>
                                <?php endforeach; ?>
                            </dl>
                        </figure>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
        <nav class="activity-next" aria-label="Suite du parcours">
            <?php if ($nextTitle !== null): ?>
                <a class="hero-action pixel-dissolve" href="/activite<?= $nextActivity ?>.php" rel="next">
                    <span>Activité suivante · <?= auditEscape($nextTitle) ?></span>
                    <span aria-hidden="true">→</span>
                </a>
            <?php else: ?>
                <a class="hero-action pixel-dissolve" href="/#activites">
                    <span>Retour au parcours</span>
                    <span aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
        </nav>
        <?php
    }
    ?>
            <footer class="page-footer">
                <?php if ($activity !== null): ?><a href="/">Retour à l’accueil</a><?php endif; ?>
                <span>SQLi Lab · TP de sécurité web</span>
            </footer>
        </main>
    </div>
</body>
</html>
    <?php
}

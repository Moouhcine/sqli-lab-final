<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/public/audit.php';
require_once __DIR__ . '/ScenarioRunner.php';
require_once __DIR__ . '/LabMode.php';

function projectIsLocal(string $address): bool
{
    $ip = inet_pton($address);
    if ($ip === false) {
        return false;
    }
    if (str_starts_with($ip, str_repeat("\0", 10) . "\xff\xff")) {
        $ip = substr($ip, 12);
    }
    $first = ord($ip[0]);
    $second = ord($ip[1]);
    if (strlen($ip) === 4) {
        return $first === 127 || $first === 10 || ($first === 172 && $second >= 16 && $second <= 31)
            || ($first === 192 && $second === 168);
    }
    return $ip === inet_pton('::1') || ($first & 0xfe) === 0xfc || ($first === 0xfe && ($second & 0xc0) === 0x80);
}

function projectGuard(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'use_strict_mode' => true]);
    }
    $_SESSION['scenario_csrf'] ??= bin2hex(random_bytes(32));
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    if (!projectIsLocal($_SERVER['REMOTE_ADDR'] ?? '')) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Accès réservé au réseau local.');
    }
}

function projectCatalog(): array
{
    $original = auditScenarios();
    $sources = [
        'auth' => ['authentification', [4], 'Q12 à Q15', ['username' => 'Nom d’utilisateur', 'password' => 'Mot de passe']],
        'numeric' => ['numerique', [1, 2, 3], 'Q1 à Q11', ['id' => 'Identifiant étudiant']],
        'union' => ['union', [5], 'Q16 à Q18', ['category_id' => 'Identifiant de catégorie']],
        'errors' => ['erreurs', [6], 'Q19 à Q21', ['name' => 'Nom du produit']],
        'blind_boolean' => ['aveugle-booleenne', [7], 'Q22 à Q24', ['id' => 'Identifiant produit']],
        'blind_time' => ['aveugle-temporelle', [8], 'Q25 à Q27', ['id' => 'Identifiant produit', 'repetitions' => 'Nombre d’essais SQL']],
        'order_by' => ['tri', [9], 'Q28 à Q30', ['sort' => 'Colonne', 'dir' => 'Direction']],
    ];
    $presets = [
        'auth' => [],
        'numeric' => [
            'Étudiant existant' => ['id' => '1'],
            'Étudiant absent' => ['id' => '999'],
            'Condition vraie' => ['id' => ScenarioRunner::NUMERIC_WITNESS],
        ],
        'union' => [
            'Catégorie 1' => ['category_id' => '1'],
            'Catégorie 2' => ['category_id' => '2'],
            'Injection UNION' => ['category_id' => ScenarioRunner::UNION_INJECTION],
            'UNION fixe · référence' => ['variant' => 'reference'],
        ],
        'errors' => [
            'Recherche normale' => ['name' => 'Clavier de démonstration'],
            'Apostrophe isolée' => ['name' => "'"],
            'Injection OR 1=1' => ['name' => "' OR '1'='1' -- "],
        ],
        'blind_boolean' => [
            'Produit présent' => ['id' => '1'],
            'Produit absent' => ['id' => '999'],
            'Condition vraie' => ['id' => '1 AND 1=1'],
            'Condition fausse' => ['id' => '1 AND 1=2'],
        ],
        'blind_time' => [
            'Témoin normal' => ['id' => '1', 'repetitions' => '3'],
            'Condition vraie · SLEEP(1)' => ['id' => '1 AND IF(1=1, SLEEP(1), 0)', 'repetitions' => '3'],
            'Condition fausse · sans délai' => ['id' => '1 AND IF(1=2, SLEEP(1), 0)', 'repetitions' => '3'],
        ],
        'order_by' => [
            'Prix décroissant' => ['sort' => 'price', 'dir' => 'DESC'],
            'Prix lié comme chaîne' => ['sort' => 'price', 'variant' => 'linked'],
            'Colonne inconnue' => ['sort' => 'colonne_inconnue', 'dir' => 'ASC'],
            'Injection expression' => ['sort' => '(SELECT 1)', 'dir' => 'ASC'],
        ],
    ];

    $catalog = [];
    foreach ($sources as $slug => [$legacy, $activities, $questions, $fields]) {
        $catalog[$slug] = $original[$legacy] + [
            'activities' => $activities,
            'questions' => $questions,
            'fields' => $fields,
            'method' => $slug === 'auth' ? 'POST' : 'GET',
            'presets' => $presets[$slug] ?? [],
        ];
    }

    $catalog['cwe_639'] = [
        'title' => 'IDOR horizontal — document d’un autre compte',
        'description' => 'Une session Alice demande des documents fictifs appartenant à Alice ou Yacine.',
        'observation' => 'Compare une lecture basée sur l’identifiant seul au contrôle de propriété côté serveur.',
        'questions' => 'Démonstration applicative · CWE-639',
        'input' => 'Identifiant du document demandé par la session Alice.',
        'correction' => 'Associer chaque lecture au propriétaire déterminé par la session authentifiée et refuser l’accès si le document lui appartient à un autre compte.',
        'activities' => [],
        'fields' => ['document_id' => 'Identifiant du document'],
        'field_attributes' => ['document_id' => ['inputmode' => 'numeric', 'maxlength' => '9', 'placeholder' => '101 ou 202']],
        'method' => 'GET',
        'presets' => [
            'Document d’Alice' => ['document_id' => '101'],
            'Document de Yassine' => ['document_id' => '202'],
        ],
        'kind' => 'application',
        'eyebrow' => 'SCÉNARIO 08 · IDOR HORIZONTAL',
        'control_label' => 'Contrôle de propriété',
        'vulnerable_control' => 'Le serveur ne vérifie pas si le document appartient à la session Alice.',
        'corrected_control' => 'Le serveur compare le propriétaire du document au compte de la session.',
        'action_label' => 'Lecture du document',
        'vulnerable_flow' => 'Recherche par identifiant sans vérifier le propriétaire.',
        'corrected_flow' => 'Vérification du propriétaire à partir de la session avant de renvoyer le document.',
        'reference' => 'https://cwe.mitre.org/data/definitions/639.html',
    ];
    $catalog['cwe_22'] = [
        'title' => 'Sortie du dossier de documents',
        'description' => 'Le serveur résout un chemin fourni par l’utilisateur dans un bac à sable de fichiers fictifs.',
        'observation' => 'Essaie un chemin relatif qui remonte au dossier parent, puis compare la liste d’autorisations.',
        'questions' => 'Démonstration applicative · CWE-22',
        'input' => 'Nom ou chemin de fichier demandé au serveur.',
        'correction' => 'Accepter uniquement les noms de fichiers prévus, puis résoudre le chemin sous le répertoire autorisé et vérifier qu’il reste dans ses limites.',
        'activities' => [],
        'fields' => ['requested_path' => 'Fichier demandé'],
        'field_attributes' => ['requested_path' => ['maxlength' => '200', 'placeholder' => 'guide.txt ou ../private/secret.txt']],
        'method' => 'GET',
        'presets' => [
            'Fichier public' => ['requested_path' => 'guide.txt'],
            'Lire le secret privé (flag)' => ['requested_path' => '../private/secret.txt'],
        ],
        'kind' => 'application',
        'eyebrow' => 'CWE-22 · CHEMINS DE FICHIERS',
        'control_label' => 'Contrôle du chemin',
        'vulnerable_control' => 'Le chemin sélectionné est résolu sans limiter le nom au dossier public fictif.',
        'corrected_control' => 'Le serveur accepte seulement le nom guide.txt et vérifie la limite du dossier.',
        'action_label' => 'Résolution du chemin',
        'vulnerable_flow' => 'Résolution du chemin relatif sans liste d’autorisations de noms.',
        'corrected_flow' => 'Vérification du nom autorisé et confinement au répertoire des fixtures.',
        'reference' => 'https://cwe.mitre.org/data/definitions/22.html',
    ];
    $catalog['cwe_918'] = [
        'title' => 'Appel d’un service interne par le serveur',
        'description' => 'Le serveur utilise une URL fournie pour effectuer une vraie requête HTTP vers son propre conteneur.',
        'observation' => 'Compare un endpoint interne de métadonnées à l’endpoint de statut autorisé.',
        'questions' => 'Démonstration applicative · CWE-918',
        'input' => 'URL saisie par l’utilisateur; le bac à sable relaie seulement vers l’API locale.',
        'correction' => 'Définir côté serveur les destinations et chemins autorisés, refuser les autres, désactiver les redirections et appliquer des règles réseau de sortie.',
        'activities' => [],
        'fields' => ['target_url' => 'URL de l’API via l’application (port 8080)'],
        'field_attributes' => ['target_url' => ['maxlength' => '2048', 'placeholder' => 'http://127.0.0.1:8080/api/metadata.php']],
        'field_help' => ['target_url' => 'Ouvre directement les endpoints via http://127.0.0.1:8080/api/status.php ou /api/metadata.php. Le mode global contrôle aussi cette lecture.'],
        'method' => 'GET',
        'presets' => [
            'Statut autorisé' => ['target_url' => 'http://127.0.0.1:8080/api/status.php'],
            'Lire le flag de l’API interne' => ['target_url' => 'http://127.0.0.1:8080/api/metadata.php'],
        ],
        'kind' => 'application',
        'eyebrow' => 'CWE-918 · REQUÊTE CÔTÉ SERVEUR',
        'control_label' => 'Contrôle de destination',
        'vulnerable_control' => 'L’URL peut viser l’API interne du réseau Docker.',
        'corrected_control' => 'Le serveur n’autorise que /status.php et bloque les autres chemins.',
        'action_label' => 'Requête HTTP du serveur',
        'vulnerable_flow' => 'Le serveur contacte l’API interne à l’URL saisie, sans liste blanche de chemin.',
        'corrected_flow' => 'La destination est vérifiée contre une liste autorisée avant l’appel réseau.',
        'reference' => 'https://cwe.mitre.org/data/definitions/918.html',
    ];
    $catalog['cwe_307'] = [
        'title' => 'Essais répétés de mot de passe',
        'description' => 'Une simulation locale teste une séquence fixe de quatre candidats contre le compte fictif Alice.',
        'observation' => 'Compare le nombre de vérifications effectuées sans limite et l’arrêt défensif après trois échecs.',
        'questions' => 'Démonstration applicative · CWE-307',
        'input' => 'Sélection d’une séquence prédéfinie; compte et candidats sont fixés côté serveur.',
        'correction' => 'Limiter les tentatives côté serveur, appliquer un délai progressif ou un verrouillage temporaire et surveiller les échecs. En production, la limite doit s’appliquer entre les requêtes et être partagée entre instances; cette démonstration borne seulement un lot local.',
        'activities' => [],
        'fields' => ['sequence' => 'Séquence de démonstration'],
        'field_options' => [
            'sequence' => [
                'match_last' => 'Quatre candidats · correspondance au dernier',
                'no_match' => 'Quatre candidats · aucune correspondance',
            ],
        ],
        'field_help' => [
            'sequence' => 'Aucun mot de passe ni compte libre n’est accepté. Un seul lot de quatre candidats fictifs est traité par requête.',
        ],
        'method' => 'GET',
        'presets' => [
            'Correspondance au dernier candidat' => ['sequence' => 'match_last'],
            'Aucune correspondance' => ['sequence' => 'no_match'],
        ],
        'kind' => 'application',
        'eyebrow' => 'CWE-307 · AUTHENTIFICATION',
        'control_label' => 'Limite de tentatives',
        'vulnerable_control' => 'Le lot fixe complet est vérifié sans limite pédagogique.',
        'corrected_control' => 'La simulation s’arrête après trois échecs consécutifs.',
        'action_label' => 'Vérification de mot de passe',
        'vulnerable_flow' => 'Quatre candidats prédéfinis sont comparés au hachage du compte fictif.',
        'corrected_flow' => 'Le lot est interrompu avant le quatrième candidat après trois échecs.',
        'reference' => 'https://cwe.mitre.org/data/definitions/307.html',
    ];
    return $catalog;
}

function projectUrl(string $slug): string
{
    return '/scenarios/' . rawurlencode($slug) . '.php';
}

function projectStart(string $title, string $active = 'home'): void
{
    ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="SUEgRG9uZQ==">
    <meta name="robots" content="noindex">
    <title><?= auditEscape($title) ?> · SQLi Lab</title>
    <link rel="icon" type="image/png" sizes="32x32" href="<?= auditEscape(auditAssetUrl('favicon-32.png')) ?>">
    <link rel="stylesheet" href="<?= auditEscape(auditAssetUrl('style.css')) ?>">
    <script defer src="<?= auditEscape(auditAssetUrl('app.js')) ?>"></script>
    <script defer src="<?= auditEscape(auditAssetUrl('ascii-background.js')) ?>"></script>
</head>
<body>
    <canvas class="ascii-background" aria-hidden="true"></canvas>
    <a class="project-skip" href="#contenu">Aller au contenu</a>
    <header class="mobile-bar">
        <a class="project-brand" href="/"><span class="brand-mark" aria-hidden="true">⌘</span> SQLi Lab</a>
        <button type="button" aria-expanded="false" aria-controls="project-nav" data-project-menu hidden>Menu</button>
    </header>
    <aside class="project-sidebar" id="project-nav">
        <nav aria-label="Navigation du laboratoire">
            <a class="project-brand sidebar-brand" href="/"><span class="brand-mark" aria-hidden="true">⌘</span> SQLi Lab</a>
            <a class="nav-item" href="/"<?= $active === 'home' ? ' aria-current="page"' : '' ?>>Accueil</a>
            <a class="nav-item" href="/validation.php"<?= $active === 'validation' ? ' aria-current="page"' : '' ?>>Validation</a>
            <a class="nav-item" href="/incident-report.php"<?= $active === 'report' ? ' aria-current="page"' : '' ?>>Rapport d’incident</a>
            <form class="project-form" method="post" action="/lab-mode.php">
                <label for="global-scenario-mode">Mode serveur · tous les scénarios</label>
                <select id="global-scenario-mode" name="mode">
                    <option value="corrected"<?= labCurrentMode() === 'corrected' ? ' selected' : '' ?>>Corrigé</option>
                    <option value="vulnerable"<?= labCurrentMode() === 'vulnerable' ? ' selected' : '' ?>>Vulnérable</option>
                </select>
                <input type="hidden" name="csrf" value="<?= auditEscape($_SESSION['scenario_csrf']) ?>">
                <input type="hidden" name="return_to" value="<?= auditEscape($_SERVER['REQUEST_URI'] ?? '/') ?>">
                <button type="submit">Appliquer à tous les navigateurs</button>
            </form>
            <h2>Scénarios</h2>
            <ol class="sidebar-list">
                <?php $number = 0; ?>
                <?php foreach (projectCatalog() as $key => $scenario): ?>
                    <li><a class="nav-item scenario-nav" href="<?= projectUrl($key) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>>
                        <span class="data" aria-hidden="true"><?= sprintf('%02d', ++$number) ?></span>
                        <span><?= auditEscape($scenario['title']) ?></span>
                    </a></li>
                <?php endforeach; ?>
            </ol>
            <details class="activity-nav">
                <summary>Les neuf activités du TP</summary>
                <ol class="sidebar-list">
                    <?php foreach (auditActivities() as $number => [$label]): ?>
                        <li><a class="nav-item scenario-nav" href="/activite<?= $number ?>.php"><span class="data" aria-hidden="true"><?= sprintf('%02d', $number) ?></span><span><?= auditEscape($label) ?></span></a></li>
                    <?php endforeach; ?>
                </ol>
            </details>
        </nav>
    </aside>
    <main class="project-main" id="contenu">
        <p class="progress-storage-status" data-progress-storage-status role="status" hidden></p>
    <?php
}

function projectEnd(): void
{
    ?>
    </main>
</body>
</html>
    <?php
}

function projectScenario(string $slug): void
{
    projectGuard();
    $scenario = projectCatalog()[$slug];
    $path = projectUrl($slug);
    $json = ($_GET['format'] ?? '') === 'json';
    $method = $_SERVER['REQUEST_METHOD'];
    $credentialsInUrl = $slug === 'auth' && array_intersect_key($_GET, $scenario['fields']) !== [];
    $authPageOnly = $slug === 'auth' && $method === 'GET' && !$json && !$credentialsInUrl;
    if ($credentialsInUrl || ($method !== $scenario['method'] && !$authPageOnly)) {
        header('Allow: ' . $scenario['method']);
        http_response_code(405);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Méthode HTTP non autorisée.');
    }

    $input = $method === 'POST' ? $_POST : ($authPageOnly ? [] : $_GET);
    if ($slug === 'auth' && $method === 'POST' && !$json) {
        $demo = match ($input['auth_demo'] ?? null) {
            'accepted' => ['username' => 'alice', 'password' => 'alice-demo-42'],
            'refused' => ['username' => 'alice', 'password' => 'incorrect'],
            'injection' => ['username' => ScenarioRunner::AUTH_BYPASS, 'password' => 'incorrect'],
            default => null,
        };
        if ($demo !== null) {
            $compareDemo = ($input['demo_view'] ?? 'comparison') === 'comparison';
            $input = $demo + ['mode' => $input['mode'] ?? 'corrected', 'compare' => $compareDemo ? '1' : '0'];
        }
    }
    $allowedModes = $slug === 'errors' ? ['vulnerable', 'masked', 'corrected'] : ['vulnerable', 'corrected'];
    $requestedMode = labCurrentMode();
    $knownMode = in_array($requestedMode, $allowedModes, true);
    $activeMode = $knownMode ? $requestedMode : 'corrected';
    $compare = !$authPageOnly && $knownMode && ($input['compare'] ?? '') === '1';

    $submit = $compare || !$knownMode || $json || $method === 'POST'
        || (isset($input['run']) || isset($input['variant']) || array_intersect_key($input, $scenario['fields']) !== []);

    $result = null;
    $comparison = [];
    if ($submit) {
        $runner = new ScenarioRunner();
        if ($compare) {
            $referenceMode = $activeMode === 'masked' ? 'masked' : 'vulnerable';
            $comparison[$referenceMode] = $runner->run($slug, $referenceMode, $input);
            $comparison['corrected'] = $runner->run($slug, 'corrected', $input);
            $statuses = array_column($comparison, 'http_status');
            http_response_code(in_array(200, $statuses, true) && max($statuses) < 500 ? 200 : max($statuses));
        } else {
            $result = $runner->run($slug, $requestedMode, $input);
            http_response_code($result['http_status']);
        }
    }
    $observationResult = $result;
    if ($compare) {
        foreach ($comparison as $observed) {
            if ($observed['mode'] !== 'corrected') {
                $observationResult = $observed;
                break;
            }
        }
    }
    $witnessObserved = $observationResult !== null
        && $observationResult['executed']
        && $observationResult['http_status'] < 500;
    $correctedResult = $comparison['corrected'] ?? null;
    $defenseVerified = $compare
        && $witnessObserved
        && $correctedResult !== null
        && $correctedResult['http_status'] < 500
        && ($correctedResult['executed'] || $correctedResult['http_status'] === 400);
    if ($json) {
        header('Content-Type: application/json; charset=UTF-8');
        $payload = $compare
            ? [
                'scenario' => $slug,
                'mode' => 'comparison',
                'http_status' => http_response_code(),
                'comparison' => $comparison,
            ]
            : $result;
        echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        return;
    }

    $modeLabels = [
        'vulnerable' => 'Vulnérable',
        'masked' => 'Masqué (vulnérable)',
        'corrected' => 'Corrigé',
    ];
    $panelClass = $activeMode === 'corrected' ? 'mode-corrected' : ($activeMode === 'masked' ? 'comparison-mode' : 'mode-vulnerable');

    projectStart($scenario['title'], $slug);
    ?>
    <header class="scenario-title">
        <h1><?= auditEscape($scenario['title']) ?></h1>
        <p><?= auditEscape($scenario['description']) ?> <?= auditEscape($scenario['observation']) ?></p>
        <p class="questions"><?= ($scenario['kind'] ?? 'sql') === 'application' ? 'Classification' : 'Questions de la fiche' ?> <strong><?= auditEscape($scenario['questions']) ?></strong></p>
        <?php if ($slug === 'cwe_639'): ?><p>Fichier public : <a href="/files/public/guide.txt"><code>/files/public/guide.txt</code></a>. Essaie ensuite <code>/files/private/secret.txt</code> dans la barre d’adresse : le mode global corrigé doit refuser l’accès.</p><?php endif; ?>
        <?php if ($slug === 'cwe_22'): ?>
            <section class="endpoint" aria-label="Tester les URL directes dans un autre navigateur">
                <h2>Test externe · URL directes des fichiers</h2>
                <p>Ouvre ou copie ces URL dans un autre navigateur. Le mode serveur global s’applique aussi à ces requêtes directes :</p>
                <ul>
                    <li><a href="/files/public/guide.txt" target="_blank" rel="noopener noreferrer"><code>/files/public/guide.txt</code></a> · fichier public, accessible dans les deux modes.</li>
                    <li><a href="/files/private/secret.txt" target="_blank" rel="noopener noreferrer"><code>/files/private/secret.txt</code></a> · mode vulnérable : flag renvoyé; mode corrigé : accès refusé.</li>
                </ul>
            </section>
        <?php endif; ?>
    </header>
    <section class="section-line data-path" aria-labelledby="data-path-title">
        <h2 id="data-path-title">Trajet de la donnée</h2>
        <ol>
            <li><span class="data-path-number">01</span><strong>Saisie</strong><span><?= auditEscape($scenario['input']) ?></span></li>
            <li><span class="data-path-number">02</span><strong><?= auditEscape($scenario['control_label'] ?? 'Contrôle PHP') ?></strong><span><?php if (($scenario['kind'] ?? 'sql') === 'application'): ?><?= auditEscape($activeMode === 'corrected' ? $scenario['corrected_control'] : $scenario['vulnerable_control']) ?><?php else: ?><?= $activeMode === 'corrected' ? 'Validation avant la requête.' : 'Témoin pédagogique borné au laboratoire.' ?><?php endif; ?></span></li>
            <li><span class="data-path-number">03</span><strong><?= auditEscape($scenario['action_label'] ?? 'Requête SQL') ?></strong><span><?php if (($scenario['kind'] ?? 'sql') === 'application'): ?><?= auditEscape($activeMode === 'corrected' ? $scenario['corrected_flow'] : $scenario['vulnerable_flow']) ?><?php else: ?><?= $activeMode === 'corrected' ? 'Valeurs liées ou structure choisie par liste d’autorisation.' : 'Mode vulnérable limité aux entrées de démonstration.' ?><?php endif; ?></span></li>
            <li><span class="data-path-number">04</span><strong>Observation</strong><span><?= $compare ? 'Même témoin comparé dans les deux modes.' : 'Résultat et état d’exécution affichés ci-dessous.' ?></span></li>
        </ol>
    </section>
    <section class="endpoint" aria-labelledby="endpoint-heading">
        <h2 id="endpoint-heading">Point d’entrée</h2>
        <p class="data"><strong><?= $scenario['method'] ?></strong> <code><?= auditEscape($path) ?></code> · <strong><?= $compare ? 'Comparaison des modes' : auditEscape($modeLabels[$activeMode]) ?></strong></p>
        <dl class="endpoint-fields">
            <div><dt><code>mode</code></dt><dd><?= $slug === 'errors' ? 'vulnerable, masked ou corrected' : 'vulnerable ou corrected' ?></dd></div>
            <?php foreach ($scenario['fields'] as $field => $label): ?>
                <div><dt><code><?= auditEscape($field) ?></code></dt><dd><?= auditEscape(projectFieldType($field, $scenario)) ?></dd></div>
            <?php endforeach; ?>
            <?php if ($slug === 'union'): ?>
                <div><dt><code>variant</code></dt><dd>catégorie seule ou UNION fixe</dd></div>
            <?php endif; ?>
        </dl>
    </section>
    <div class="scenario-workspace" data-mode="<?= auditEscape($activeMode) ?>"
         data-project-scenario="<?= auditEscape($slug) ?>"
         data-project-observed="<?= $witnessObserved ? 'true' : 'false' ?>"
         data-project-defended="<?= $defenseVerified ? 'true' : 'false' ?>"<?= $compare ? ' data-comparing' : '' ?>>
        <section class="workspace-controls <?= auditEscape($panelClass) ?>" aria-labelledby="inputs-heading">
            <h2 id="inputs-heading">Saisie · <?= auditEscape($modeLabels[$activeMode]) ?></h2>
            <p>Mode global choisi côté serveur : <strong><?= auditEscape($modeLabels[$activeMode]) ?></strong>. Il s’applique à tous les navigateurs et scénarios.</p>
            <p class="exercise-boundary">Exercice local : les modes vulnérables sont limités aux témoins pédagogiques de ce scénario. N’utilise pas ces démonstrations contre un autre système.</p>
            <form class="project-form" method="<?= strtolower($scenario['method']) ?>" action="<?= auditEscape($path . ($scenario['method'] === 'POST' ? '?mode=' . rawurlencode($activeMode) : '')) ?>#observation">
                <input type="hidden" name="run" value="1">
                <input type="hidden" name="mode" value="<?= auditEscape($activeMode) ?>">
                <?php if ($slug === 'order_by'): ?>
                    <input type="hidden" name="variant" value="">
                <?php endif; ?>
                <?php if ($slug === 'union'): ?>
                    <label for="union-query">Requête à tester</label>
                    <select id="union-query" name="variant">
                        <option value="">Une catégorie</option>
                        <option value="reference"<?= ($input['variant'] ?? '') === 'reference' ? ' selected' : '' ?>>UNION · catégories 1 et 2</option>
                    </select>
                <?php endif; ?>
                <?php foreach ($scenario['fields'] as $field => $label):
                    $raw = $input[$field] ?? '';
                    $value = is_string($raw) && $field !== 'password' ? $raw : '';
                        $attributes = $scenario['field_attributes'][$field] ?? [];
                    ?>
                    <label for="field-<?= $field ?>"><?= auditEscape($label) ?></label>
                    <?php if ($field === 'repetitions'): ?>
                        <select id="field-repetitions" name="repetitions" class="data" data-preset-default="5">
                            <?php foreach (['3', '5', '7'] as $count): ?>
                                <option<?= ($value === $count || ($value === '' && $count === '5')) ? ' selected' : '' ?>><?= $count ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php elseif (isset($scenario['field_options'][$field])): ?>
                        <select id="field-<?= $field ?>" name="<?= auditEscape($field) ?>" class="data">
                            <?php foreach ($scenario['field_options'][$field] as $optionValue => $optionLabel): ?>
                                <option value="<?= auditEscape((string) $optionValue) ?>"<?= $value === (string) $optionValue ? ' selected' : '' ?>><?= auditEscape($optionLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input id="field-<?= $field ?>" name="<?= $field ?>" class="data"
                            type="<?= $field === 'password' ? 'password' : 'text' ?>" value="<?= auditEscape($value) ?>"
                            <?php if (isset($attributes['inputmode'])): ?>inputmode="<?= auditEscape($attributes['inputmode']) ?>" <?php endif; ?>
                            <?php if (isset($attributes['maxlength'])): ?>maxlength="<?= auditEscape($attributes['maxlength']) ?>" <?php endif; ?>
                            <?php if (isset($attributes['placeholder'])): ?>placeholder="<?= auditEscape($attributes['placeholder']) ?>"<?php endif; ?>>
                    <?php endif; ?>
                    <?php if (isset($scenario['field_help'][$field])): ?><small class="quiet"><?= auditEscape($scenario['field_help'][$field]) ?></small><?php endif; ?>
                <?php endforeach; ?>
                <div class="scenario-actions">
                    <button type="submit">Exécuter en mode <?= auditEscape(mb_strtolower($modeLabels[$activeMode])) ?></button>
                    <button type="submit" class="compare-button" name="compare" value="1">Comparer les deux modes</button>
                </div>
            </form>
            <?php if ($scenario['presets'] !== []): ?>
                <h3 class="demo-heading">Exercices locaux · témoins prédéfinis</h3>
                <p class="quiet">Choisis un exemple borné pour observer le comportement du scénario actif.</p>
                <?php projectPresetLinks($path, $activeMode, $scenario['presets']); ?>
                <h3 class="demo-heading">Comparer le même témoin dans les deux modes</h3>
                <ul class="presets comparison-presets" aria-label="Démonstrations dans cette fiche">
                    <?php foreach (projectComparisonPresets($slug, $scenario['presets']) as $label => $params): ?>
                        <li><a class="preset-button compare-button" data-scenario-preset href="<?= auditEscape($path . '?' . http_build_query(['compare' => '1', 'mode' => $activeMode] + $params) . '#observation') ?>"><?= auditEscape($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php elseif ($slug === 'auth'): ?>
                <h3 class="demo-heading">Exercices locaux · comptes fictifs</h3>
                <p class="quiet">Ces boutons utilisent des identifiants de démonstration prédéfinis. Aucun mot de passe n’est conservé dans le journal d’observation.</p>
                <form class="project-form" method="post" action="<?= auditEscape($path) ?>#observation" aria-label="Démonstrations d’authentification">
                    <input type="hidden" name="mode" value="<?= auditEscape($activeMode) ?>">
                    <label for="auth-demo-view">Afficher les résultats</label>
                    <select id="auth-demo-view" name="demo_view">
                        <option value="single">Mode actif</option>
                        <option value="comparison"<?= $compare ? ' selected' : '' ?>>Comparer les deux modes</option>
                    </select>
                    <div class="scenario-actions">
                        <button type="submit" name="auth_demo" value="accepted">Accès autorisé</button>
                        <button type="submit" name="auth_demo" value="refused">Mot de passe incorrect</button>
                        <button type="submit" name="auth_demo" value="injection">Tester le contournement SQL</button>
                    </div>
                </form>
            <?php endif; ?>
        </section>
        <div class="workspace-result" id="observation">
            <?php if ($compare): ?>
                <h2>Comparaison sur la même saisie</h2>
                <p class="quiet"><?= auditEscape(projectComparisonNote($slug)) ?></p>
                <div class="scenario-comparison" aria-live="polite">
                    <?php foreach ($comparison as $key => $observed): ?>
                        <section class="comparison-result" data-result-mode="<?= auditEscape($key) ?>" aria-labelledby="compare-<?= auditEscape($key) ?>">
                            <h3 id="compare-<?= auditEscape($key) ?>"><?= auditEscape($modeLabels[$key]) ?></h3>
                            <?php projectAnatomy($observed, $slug); ?>
                            <?php projectResult($observed); ?>
                        </section>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
            <section class="<?= auditEscape($panelClass) ?>" aria-labelledby="anatomy-heading">
                <h2 id="anatomy-heading"><?= ($scenario['kind'] ?? 'sql') === 'application' ? 'Anatomie de l’action' : 'Anatomie de la requête' ?></h2>
                <?php if ($result === null): ?>
                    <p class="quiet"><?= ($scenario['kind'] ?? 'sql') === 'application' ? 'Lance une démonstration pour observer l’action et les données renvoyées.' : 'Exécute une recherche pour afficher la requête SQL générée ou préparée.' ?></p>
                <?php else: ?>
                    <?php projectAnatomy($result, $slug); ?>
                <?php endif; ?>
            </section>
            <?php endif; ?>
            <section aria-labelledby="results-heading" aria-live="polite">
                <h2 id="results-heading">Résultat</h2>
                <?php if ($result !== null) { projectResult($result); } else { ?>
                    <p class="quiet">En attente d’un essai.</p>
                <?php } ?>
            </section>
            <?php projectSecurityJournal($compare ? array_values($comparison) : ($result === null ? [] : [$result])); ?>
        </div>
    </div>
    <?php if ($slug === 'blind_time'): ?>
        <section class="section-line" data-project-timing hidden>
            <h2>Allers-retours HTTP en mode corrigé</h2>
            <p>Les répétitions réduisent l’influence d’un essai atypique. La médiane décrit une durée centrale. Chaque appel HTTP dispose d’un délai d’expiration de 5 secondes.</p>
            <form class="timing-form" action="<?= auditEscape($path) ?>">
                <label for="browser-id">Identifiant produit</label>
                <input class="data" id="browser-id" name="id" inputmode="numeric" required pattern="[1-9][0-9]{0,18}" maxlength="19" value="1">
                <button type="submit">Répéter 5 fois</button>
            </form>
            <ol class="data" data-project-samples></ol>
            <p role="status" data-project-timing-status></p>
        </section>
    <?php endif; ?>
    <section class="section-line">
        <h2>La correction</h2>
        <p><?= auditEscape($scenario['correction']) ?></p>
        <?php if (($scenario['kind'] ?? 'sql') === 'application'): ?>
            <p>Référence : <a href="<?= auditEscape($scenario['reference']) ?>" rel="noopener noreferrer" target="_blank"><?= auditEscape($scenario['questions']) ?></a></p>
        <?php else: ?>
            <?php if ($slug === 'order_by'): ?>
                <p>Dans le témoin « Prix lié comme chaîne », toutes les lignes reçoivent la même valeur de tri. Le critère suivant, <code>id ASC</code>, détermine leur ordre. Le tri corrigé sélectionne la colonne et la direction dans deux listes d’autorisation.</p>
            <?php endif; ?>
            <p>Une liste de chaînes interdites dépend de la manière dont une entrée est écrite. Une requête préparée sépare les valeurs de la syntaxe. Pour les identifiants SQL, une liste d’autorisation limite la structure aux éléments choisis par le serveur.</p>
        <?php endif; ?>
    </section>
    <?php if ($scenario['activities'] !== []): ?>
    <section class="section-line">
        <h2>Réponses du cahier</h2>
        <?php foreach ($scenario['activities'] as $activity): ?>
            <?php foreach (auditAnswers($activity) as [, $question, $answer]): ?>
                <details class="response-note">
                    <summary><?= auditInlineMarkdown($question) ?></summary>
                    <p><?= nl2br(auditInlineMarkdown($answer)) ?></p>
                </details>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>
    <?php
    projectEnd();
}

function projectPresetLinks(string $path, string $mode, array $presets): void
{
    ?>
    <ul class="presets" aria-label="Essais à lancer dans le mode actif">
        <?php foreach ($presets as $label => $params): ?>
            <li><a class="preset-button" data-scenario-preset href="<?= auditEscape($path . '?' . http_build_query(['mode' => $mode] + $params) . '#observation') ?>"><?= auditEscape($label) ?></a></li>
        <?php endforeach; ?>
    </ul>
    <?php
}

function projectFieldType(string $field, array $scenario = []): string
{
    if (isset($scenario['field_options'][$field])) {
        return 'choix limité à une liste de démonstration';
    }
    return match ($field) {
        'id', 'category_id' => 'entier positif (en mode corrigé)',
        'repetitions' => '3, 5 ou 7 en formulaire',
        'password' => 'texte, masqué dans les résultats',
        'sort' => 'name ou price (en mode corrigé)',
        'dir' => 'ASC ou DESC (en mode corrigé)',
        default => 'texte',
    };
}

function projectComparisonPresets(string $slug, array $presets): array
{
    $first = array_key_first($presets);
    $examples = $first === null ? [] : ['Comparer · ' . $first => $presets[$first]];
    return $examples + match ($slug) {
        'numeric' => [
            'Comparer la condition témoin' => ['id' => ScenarioRunner::NUMERIC_WITNESS],
            'Comparer un étudiant absent' => ['id' => '999'],
        ],
        'union' => [
            'Comparer la catégorie 2' => ['category_id' => '2'],
            'Comparer l’injection UNION' => ['category_id' => ScenarioRunner::UNION_INJECTION],
            'Observer l’UNION fixe de deux catégories' => ['variant' => 'reference'],
        ],
        'auth' => [
            'Comparer le contournement par injection' => [
                'username' => ScenarioRunner::AUTH_BYPASS,
                'password' => 'incorrect',
            ],
        ],
        'errors' => [
            'Comparer avec un nom contenant une apostrophe' => ['name' => "L'atelier"],
            'Comparer une injection OR 1=1' => ['name' => "' OR '1'='1' -- "],
        ],
        'blind_boolean' => [
            'Comparer un produit absent' => ['id' => '999'],
            'Comparer la condition vraie' => ['id' => '1 AND 1=1'],
            'Comparer la condition fausse' => ['id' => '1 AND 1=2'],
        ],
        'blind_time' => [
            'Comparer la condition vraie' => ['id' => '1 AND IF(1=1, SLEEP(1), 0)', 'repetitions' => '3'],
            'Comparer la condition fausse' => ['id' => '1 AND IF(1=2, SLEEP(1), 0)', 'repetitions' => '3'],
        ],
        'order_by' => [
            'Comparer avec une colonne inconnue' => ['sort' => 'inconnu', 'dir' => 'DESC'],
            'Observer le tri avec une valeur liée' => ['sort' => 'price', 'variant' => 'linked'],
        ],
        default => [],
    };
}

function projectComparisonNote(string $slug): string
{
    return match ($slug) {
        'cwe_639' => 'La session reste Alice dans les deux essais. Compare la lecture par identifiant seul à la vérification du propriétaire.',
        'cwe_22' => 'La même sélection de chemin est résolue dans les deux modes. Le secret montré est une fixture factice du dépôt.',
        'cwe_918' => 'Le serveur utilise l’URL saisie sur le réseau Compose. Compare l’endpoint metadata de l’API interne au endpoint status autorisé.',
        'auth' => 'Compare le contrôle du mot de passe dans la requête et sa vérification en PHP après la recherche du compte.',
        'numeric' => 'La condition témoin conserve le filtre sur l’identifiant 1. La recherche corrigée attend un entier seul.',
        'union' => 'Le résultat d’une catégorie connue est identique. Compare la construction du filtre et la valeur liée.',
        'errors' => 'Compare une apostrophe ou une injection OR 1=1 : les modes vulnérable/masqué concatènent la saisie, tandis que la requête préparée la transmet comme donnée.',
        'blind_boolean' => 'Pour le même identifiant, compare la réponse d’existence et la façon de transmettre la valeur.',
        'blind_time' => 'Les deux séries chronomètrent de vraies recherches. Les durées varient entre les essais.',
        'order_by' => 'Avec une colonne inconnue, compare le rejet du formulaire borné et le tri de repli utilisé par la liste d’autorisation.',
        default => 'Compare le SQL, son état d’exécution et le résultat de chaque mode.',
    };
}

function projectAnatomy(array $result, string $slug): void
{
    ?>
    <p class="query-state" role="status"><?php if (($result['operation_type'] ?? 'sql') === 'application'): ?><?php if ($result['executed']): ?>Action applicative exécutée côté serveur<?php elseif ($result['http_status'] === 400): ?>Entrée refusée avant l’action<?php else: ?>L’action applicative n’a pas pu aboutir.<?php endif; ?><?php elseif ($result['executed']): ?>Requête envoyée à MySQL
        <?php elseif ($result['http_status'] === 400): ?>Rejetée avant exécution — aucune requête envoyée à MySQL
        <?php else: ?>La recherche n’a pas pu être exécutée.
        <?php endif; ?></p>
    <?php if (($result['operation_type'] ?? 'sql') === 'application' && $result['sql_template'] !== null): ?>
        <p class="quiet">Requête SQL réellement exécutée</p>
        <pre><code><?= projectSql($result['sql_template']) ?></code></pre>
    <?php elseif (($result['operation_type'] ?? 'sql') === 'application' && $result['operation'] !== null): ?>
        <p class="quiet">Action observée</p>
        <pre><code><?= auditEscape($result['operation']) ?></code></pre>
    <?php elseif ($result['sql_parts'] !== []): ?>
        <p class="quiet">Partie saisie en surbrillance</p>
        <pre><code><?= projectSqlParts($result['sql_parts']) ?></code></pre>
    <?php elseif ($result['sql_template'] !== null): ?>
        <pre><code><?= projectSql($result['sql_template']) ?></code></pre>
    <?php endif; ?>
    <?php if ($result['bound'] !== []): ?>
        <div class="bound-values">
            <strong>Valeurs liées</strong>
            <dl class="data">
                <?php foreach ($result['bound'] as $placeholder => $binding): ?>
                    <div><dt><code><?= auditEscape($placeholder) ?></code></dt>
                        <dd><?= auditEscape((string) $binding['value']) ?></dd>
                        <dd><?= auditEscape($binding['type']) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </div>
    <?php endif; ?>
    <?php if (str_starts_with($slug, 'blind_')): ?>
        <p class="quiet">Le SQL est visible ici pour la pédagogie : un attaquant ne verrait que la réponse.</p>
    <?php endif; ?>
    <?php
}

function projectSql(string $sql): string
{
    return preg_replace('/(:[a-z_]+)/', '<span class="sql-parameter">$1</span>', auditEscape($sql)) ?? auditEscape($sql);
}

function projectSqlParts(array $parts): string
{
    $html = '';
    foreach ($parts as $part) {
        $escaped = auditEscape((string) ($part['text'] ?? ''));
        if ($part['type'] === 'user') {
            $html .= '<mark class="sql-user-part">' . $escaped . '</mark>';
        } else {
            $html .= $escaped;
        }
    }
    return $html;
}

function projectSecurityJournal(array $results): void
{
    ?>
    <section class="security-journal" aria-labelledby="security-journal-title">
        <h2 id="security-journal-title">Journal d’observation expurgé</h2>
        <p>Résumé de cette page uniquement : aucune saisie, requête SQL ou information d’authentification n’est conservée ici.</p>
        <?php if ($results === []): ?>
            <p class="quiet">Aucun essai à résumer.</p>
        <?php else: ?>
            <ol>
                <?php foreach ($results as $entry):
                    $mode = match ($entry['mode']) {
                        'corrected' => 'Corrigé',
                        'masked' => 'Masqué (vulnérable)',
                        default => 'Vulnérable',
                    };
                    $observation = ($entry['operation_type'] ?? 'sql') === 'application'
                        ? (string) ($entry['public_message'] ?? 'action exécutée')
                        : (isset($entry['blind']['found'])
                        ? ($entry['blind']['found'] ? 'produit trouvé' : 'produit introuvable')
                        : (isset($entry['blind']['samples_ms'])
                            ? count($entry['blind']['samples_ms']) . ' mesure(s)'
                            : count($entry['rows']) . ' ligne(s) retournée(s)'));
                    ?>
                    <li>
                        <code>HTTP <?= (int) $entry['http_status'] ?></code>
                        <strong><?= auditEscape($mode) ?></strong>
                        <span><?= ($entry['operation_type'] ?? 'sql') === 'application'
                            ? ($entry['executed'] ? 'action exécutée' : 'rejet avant action')
                            : ($entry['executed'] ? 'requête exécutée' : 'rejet avant exécution') ?></span>
                        <span><?= auditEscape($observation) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
    <?php
}

function projectResult(array $result): void
{
    $ms = static fn (float $time): string => number_format($time, 2, ',', ' ');
    $modeLabel = match ($result['mode']) {
        'corrected' => 'Corrigé',
        'masked' => 'Masqué (vulnérable)',
        'vulnerable' => 'Vulnérable',
        default => 'Mode inconnu',
    };
    ?>
    <p class="result-line data">HTTP <?= $result['http_status'] ?> · <?= $ms($result['duration_ms']) ?> ms · <?= auditEscape($modeLabel) ?><?php if (($result['operation_type'] ?? 'sql') === 'sql'): ?> · <?= count($result['rows']) ?> ligne(s)<?php endif; ?></p>
    <?php if ($result['public_message'] !== null): ?>
        <p<?= $result['http_status'] >= 400 ? ' role="alert"' : '' ?>><?= auditEscape($result['public_message']) ?></p>
    <?php endif; ?>
    <?php if ($result['diagnostic'] !== null): ?>
        <dl class="observation-list error-specimen">
            <dt>Message PDO</dt><dd><code><?= auditEscape((string) $result['diagnostic']['message']) ?></code></dd>
            <dt>Fichier</dt><dd><code><?= auditEscape((string) $result['diagnostic']['file']) ?></code></dd>
            <dt>Ligne</dt><dd><code><?= auditEscape((string) $result['diagnostic']['line']) ?></code></dd>
        </dl>
    <?php endif; ?>
    <?php if ($result['incident'] !== null): ?>
        <p class="data">Référence d’incident journalisée : <code><?= auditEscape((string) $result['incident']) ?></code></p>
    <?php endif; ?>
    <?php if (($result['output'] ?? null) !== null): ?>
        <pre><code><?= auditEscape((string) $result['output']) ?></code></pre>
    <?php endif; ?>
    <?php if (($result['application_log'] ?? []) !== []): ?>
        <section class="application-execution-log" aria-labelledby="execution-log-<?= auditEscape($result['mode']) ?>">
            <h4 id="execution-log-<?= auditEscape($result['mode']) ?>">Trace d’exécution réelle · serveur</h4>
            <p>Les candidats fictifs testés (et celui bloqué, le cas échéant) sont affichés. Le hachage stocké reste masqué. La trace concerne cette requête uniquement et est générée par l’application elle-même: c’est une observation d’exécution, pas une preuve indépendante ni un journal d’audit inviolable.</p>
            <table>
                <thead><tr><th scope="col">Étape</th><th scope="col">Opération</th><th scope="col">Candidat</th><th scope="col">Résultat</th><th scope="col">Durée</th></tr></thead>
                <tbody>
                    <?php foreach ($result['application_log'] as $event): ?>
                        <tr>
                            <th scope="row"><?= auditEscape((string) $event['step']) ?></th>
                            <td><code><?= auditEscape((string) $event['operation']) ?></code></td>
                            <td><?= isset($event['candidate']) ? '<code>' . auditEscape((string) $event['candidate']) . '</code>' : '—' ?></td>
                            <td><?= auditEscape((string) $event['result']) ?></td>
                            <td class="data"><?= isset($event['duration_ms']) ? $ms((float) $event['duration_ms']) . ' ms' : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    <?php endif; ?>
    <?php if ($result['rows'] !== []): ?>
        <table>
            <thead><tr>
                <?php foreach ($result['columns'] as $column): ?><th scope="col"><code><?= auditEscape($column) ?></code></th><?php endforeach; ?>
            </tr></thead>
            <tbody>
                <?php foreach ($result['rows'] as $row): ?>
                    <tr><?php foreach ($result['columns'] as $column): ?>
                        <td<?= is_numeric($row[$column]) ? ' class="data"' : '' ?>><?= auditEscape((string) $row[$column]) ?></td>
                    <?php endforeach; ?></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <?php if (isset($result['blind']['samples_ms'])): ?>
        <ol class="data">
            <?php foreach ($result['blind']['samples_ms'] as $sample): ?><li><?= $ms($sample) ?> ms</li><?php endforeach; ?>
        </ol>
        <dl class="measure-stats">
            <div><dt>Minimum</dt><dd class="data"><?= $ms($result['blind']['min_ms']) ?> ms</dd></div>
            <div><dt>Médiane</dt><dd class="data"><?= $ms($result['blind']['median_ms']) ?> ms</dd></div>
            <div><dt>Moyenne</dt><dd class="data"><?= $ms($result['blind']['mean_ms']) ?> ms</dd></div>
        </dl>
    <?php endif; ?>
    <?php
}

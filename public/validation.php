<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/Project.php';

projectGuard();
$witnesses = [
    ['Étudiant existant', 'numeric', ['id' => '1'], ['ids' => [1]], 'Une fiche avec l’identifiant 1.'],
    ['Compte absent', 'auth', ['username' => 'absent'], ['ids' => []], 'Authentification refusée.'],
    ['Catégorie connue', 'union', ['category_id' => '1'], ['ids' => [2]], 'Un produit de la catégorie 1.'],
    ['Nom exact', 'errors', ['name' => 'Clavier de démonstration'], ['ids' => [1]], 'Une ligne sans erreur SQL.'],
    ['Produit présent', 'blind_boolean', ['id' => '1'], ['found' => true], 'Produit trouvé.'],
    ['Témoin temporel', 'blind_time', ['id' => '1', 'repetitions' => '3'], ['samples' => 3], 'Trois mesures et des statistiques cohérentes.'],
    ['Prix décroissant', 'order_by', ['sort' => 'price', 'dir' => 'DESC'], ['ids' => [2, 3, 1]], 'Les trois produits triés par prix décroissant.'],
];
$cases = [];
foreach ($witnesses as [$title, $slug, $fields, $expected, $description]) {
    $checks = ['status' => 200, 'executed' => true] + $expected;
    $cases[] = [$title, $slug, 'vulnerable', $fields, $checks, $description];
    $cases[] = [$title, $slug, 'corrected', $fields, $checks, $description];
}
$cases = array_merge($cases, [
    ['Condition vraie', 'numeric', 'vulnerable', ['id' => ScenarioRunner::NUMERIC_WITNESS], ['status' => 200, 'executed' => true, 'ids' => [1]], 'La condition SQL conserve l’étudiant 1.'],
    ['Condition vraie', 'numeric', 'corrected', ['id' => ScenarioRunner::NUMERIC_WITNESS], ['status' => 400, 'executed' => false], 'La version corrigée refuse une expression SQL.'],
    ['Contournement SQL', 'auth', 'vulnerable', ['username' => ScenarioRunner::AUTH_BYPASS, 'password' => 'incorrect'], ['status' => 200, 'executed' => true, 'ids' => [1]], 'La concaténation vulnérable contourne le contrôle du mot de passe.'],
    ['Contournement SQL', 'auth', 'corrected', ['username' => ScenarioRunner::AUTH_BYPASS, 'password' => 'incorrect'], ['status' => 200, 'executed' => true, 'ids' => []], 'La requête préparée traite le témoin comme un nom littéral.'],
    ['Injection UNION', 'union', 'vulnerable', ['category_id' => ScenarioRunner::UNION_INJECTION], ['status' => 200, 'executed' => true, 'ids' => [1, 2, 3]], 'La requête concaténée retourne le catalogue via UNION.'],
    ['Injection UNION', 'union', 'corrected', ['category_id' => ScenarioRunner::UNION_INJECTION], ['status' => 400, 'executed' => false], 'La version corrigée refuse une valeur non entière.'],
    ['Identifiant invalide', 'numeric', 'corrected', ['id' => 'abc'], ['status' => 400, 'executed' => false], 'Saisie rejetée avant exécution.'],
    ['Nom vide', 'errors', 'corrected', ['name' => ''], ['status' => 400, 'executed' => false], 'Nom rejeté sans diagnostic technique.'],
    ['Produit absent', 'blind_boolean', 'corrected', ['id' => '999'], ['status' => 200, 'executed' => true, 'found' => false], 'Produit introuvable après la recherche.'],
    ['Tri inconnu', 'order_by', 'corrected', ['sort' => 'inconnu', 'dir' => 'autre'], ['status' => 200, 'executed' => true, 'ids' => [1, 2, 3]], 'Repli sur le nom croissant.'],
    ['CWE-307 · succès au dernier candidat', 'cwe_307', 'vulnerable', ['sequence' => 'match_last'], ['status' => 200, 'executed' => true, 'outputIncludes' => '4 tentative(s)', 'logEvents' => 5, 'logVerifications' => 4, 'logCandidates' => ['guess-demo-1', 'guess-demo-2', 'guess-demo-3', 'alice-demo-42'], 'logLastResult' => 'Correspondance'], 'La trace montre les quatre candidats fictifs et la correspondance au dernier.'],
    ['CWE-307 · limite après trois échecs', 'cwe_307', 'corrected', ['sequence' => 'match_last'], ['status' => 429, 'executed' => true, 'outputIncludes' => '3 tentative(s)', 'logEvents' => 5, 'logVerifications' => 3, 'logCandidates' => ['guess-demo-1', 'guess-demo-2', 'guess-demo-3'], 'logBlockedCandidate' => 'alice-demo-42', 'logLastResult' => 'Candidat 4 non vérifié.'], 'Le mode corrigé montre les trois candidats vérifiés et celui bloqué.'],
    ['CWE-307 · aucun succès', 'cwe_307', 'vulnerable', ['sequence' => 'no_match'], ['status' => 401, 'executed' => true, 'outputIncludes' => '4 tentative(s)', 'logEvents' => 5, 'logVerifications' => 4, 'logCandidates' => ['guess-demo-1', 'guess-demo-2', 'guess-demo-3', 'guess-demo-4'], 'logLastResult' => 'Pas de correspondance'], 'La trace montre les quatre candidats fictifs sans correspondance.'],
    ['CWE-307 · séquence inconnue', 'cwe_307', 'corrected', ['sequence' => 'custom-list'], ['status' => 400, 'executed' => false], 'Une séquence libre est refusée avant la vérification.'],
]);

projectStart('Validation', 'validation');
?>
<header class="scenario-title">
    <h1>Validation</h1>
    <p>Les scénarios SQLi et applicatifs sont vérifiés avec des témoins prédéfinis et bornés, puis comparés à leurs contrôles défensifs. La simulation CWE-307 n’accepte que des lots locaux fixes; sa comparaison peut prendre jusqu’à 15 secondes à cause du coût des vérifications de hachage. Les autres appels HTTP sont limités à 5 secondes.</p>
</header>
<section class="section-line" data-validation>
    <h2>Matrice des résultats (<?= count($cases) ?> cas)</h2>
    <div class="validation-actions">
        <button type="button" data-validation-run hidden>Relancer les contrôles</button>
        <button type="button" data-validation-export hidden disabled>Exporter en Markdown</button>
    </div>
    <p role="status" data-validation-status>Active JavaScript pour exécuter les contrôles.</p>
    <table class="validation-table">
        <thead>
            <tr>
                <th scope="col">Scénario &amp; mode</th>
                <th scope="col">Entrée</th>
                <th scope="col">Attendu</th>
                <th scope="col">Observé</th>
                <th scope="col">Verdict</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($cases as [$title, $slug, $mode, $fields, $expected, $description]):
                $entry = [
                    'url' => projectUrl($slug),
                    'scenario' => $slug,
                    'mode' => $mode,
                    'fields' => $fields,
                    'expected' => $expected,
                    'method' => $slug === 'auth' ? 'POST' : 'GET',
                ];
                ?>
                <tr class="<?= $mode === 'corrected' ? 'mode-corrected' : 'mode-vulnerable' ?>"
                    data-validation-case="<?= auditEscape(json_encode($entry, JSON_THROW_ON_ERROR)) ?>">
                    <th scope="row">
                        <a href="<?= auditEscape(projectUrl($slug) . '?mode=' . rawurlencode($mode)) ?>"><?= auditEscape($title) ?></a>
                        <div><?= $mode === 'corrected' ? 'Corrigé' : 'Vulnérable' ?></div>
                    </th>
                    <td class="data" data-label="Entrée">
                        <?php foreach ($fields as $name => $value): ?>
                            <div><?= auditEscape($name . ' = ' . ($value === '' ? '(vide)' : $value)) ?></div>
                        <?php endforeach; ?>
                    </td>
                    <td data-label="Attendu"><?= auditEscape($description) ?></td>
                    <td data-label="Observé" data-observed>—</td>
                    <td data-label="Verdict" data-outcome>—</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php projectEnd(); ?>

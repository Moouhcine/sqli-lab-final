<?php
declare(strict_types=1);
require __DIR__ . '/audit.php';
require dirname(__DIR__) . '/src/Database.php';

$demoAccounts = [
    ['username' => 'alice', 'password' => 'alice-demo-42'],
    ['username' => 'yassine', 'password' => 'yassine-demo-42'],
];
$modeInput = $_POST['mode'] ?? '';
$mode = is_string($modeInput) ? $modeInput : '';
$usernameInput = $_POST['username'] ?? '';
$username = is_string($usernameInput) ? $usernameInput : '';
$passwordInput = $_POST['password'] ?? '';
$password = is_string($passwordInput) ? $passwordInput : '';
$resultMessage = null;
$generatedSql = null;
$databaseError = null;
$accountFound = null;
$passwordVerified = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($mode, ['vulnerable', 'corrected'], true)) {
    try {
        $pdo = labDatabase();
        if ($mode === 'vulnerable') {
            // Démonstration SQLi volontaire : ne jamais réutiliser ce modèle en production.
            $generatedSql = "SELECT id, username, display_name FROM users_vulnerable WHERE username = '$username' AND password = '$password'";
            $statement = $pdo->query($generatedSql);
            $user = $statement->fetch();
            $resultMessage = $user
                ? 'Authentification vulnérable acceptée pour le compte « ' . $user['display_name'] . ' ».'
                : 'Identifiants refusés par la version vulnérable.';
        } else {
            $generatedSql = 'SELECT id, username, password_hash, display_name FROM users WHERE username = :username LIMIT 1';
            $statement = $pdo->prepare($generatedSql);
            $statement->bindValue(':username', $username, PDO::PARAM_STR);
            $statement->execute();
            $user = $statement->fetch();

            $accountFound = $user !== false;
            if ($accountFound) {
                $passwordVerified = password_verify($password, $user['password_hash']);
            }

            if ($passwordVerified === true) {
                $resultMessage = 'Authentification corrigée acceptée pour le compte « ' . $user['display_name'] . ' ».';
            } else {
                $resultMessage = 'Identifiants refusés par la version corrigée.';
            }
        }
    } catch (PDOException $exception) {
        error_log('Erreur PDO activité 4 : ' . $exception->getMessage());
        http_response_code(500);
        $databaseError = 'La recherche du compte a échoué.';
    }
}
auditStart(4);
?>
<section class="panel" aria-labelledby="accounts-title">
    <h2 id="accounts-title">Comptes fictifs du campus</h2>
    <p>Essaie le même compte fictif avec son mot de passe dans les deux modes. Dans le mode corrigé, recommence avec un mot de passe incorrect et observe à quelle étape la connexion est refusée.</p>
    <ul>
        <?php foreach ($demoAccounts as $account): ?>
            <li><code><?= auditEscape($account['username']) ?></code> / <code><?= auditEscape($account['password']) ?></code></li>
        <?php endforeach; ?>
    </ul>
</section>

<div class="grid">
    <section class="panel mode-vulnerable" aria-labelledby="vulnerable-title">
        <h2 id="vulnerable-title">Version vulnérable</h2>
        <p>Cette démonstration utilise des mots de passe fictifs stockés en clair.</p>
        <form class="search-form" method="post" action="/activite4.php">
            <input type="hidden" name="mode" value="vulnerable">
            <label for="username-vulnerable">Nom d’utilisateur
                <input id="username-vulnerable" name="username" type="text" autocomplete="off" required>
            </label>
            <label for="password-vulnerable">Mot de passe
                <input id="password-vulnerable" name="password" type="password" autocomplete="off" required>
            </label>
            <button type="submit">Tester la version vulnérable</button>
        </form>
    </section>
    <section class="panel mode-corrected" aria-labelledby="corrected-title">
        <h2 id="corrected-title">Version corrigée</h2>
        <p>PHP recherche le compte avec PDO, puis vérifie le mot de passe.</p>
        <form class="search-form" method="post" action="/activite4.php">
            <input type="hidden" name="mode" value="corrected">
            <label for="username-corrected">Nom d’utilisateur
                <input id="username-corrected" name="username" type="text" autocomplete="off" required>
            </label>
            <label for="password-corrected">Mot de passe
                <input id="password-corrected" name="password" type="password" autocomplete="off" required>
            </label>
            <button type="submit">Tester la version corrigée</button>
        </form>
    </section>
</div>

<?php if ($databaseError !== null || $resultMessage !== null): ?>
<section class="panel" aria-labelledby="result-title">
    <h2 id="result-title">Résultat de la connexion</h2>
    <?php if ($databaseError !== null): ?>
        <p role="alert"><?= auditEscape($databaseError) ?></p>
    <?php else: ?>
        <p role="status"><?= auditEscape($resultMessage) ?></p>
        <?php if ($mode === 'corrected'): ?>
            <?php auditTrace([
                ['Recherche du compte', $accountFound ? 'Compte trouvé' : 'Compte introuvable', $accountFound ? 'ok' : 'stop'],
                ['Vérification du mot de passe', $passwordVerified === null ? 'Étape non exécutée' : ($passwordVerified ? 'Mot de passe vérifié' : 'Mot de passe refusé'), $passwordVerified === null ? 'idle' : ($passwordVerified ? 'ok' : 'stop')],
            ]); ?>
            <pre><?= auditEscape($generatedSql) ?></pre>
        <?php else: ?>
            <p>La requête de démonstration compare les deux champs renseignés dans la table des comptes fictifs. Les valeurs saisies sont masquées dans cette représentation.</p>
            <pre>SELECT … FROM users_vulnerable WHERE username = [saisie] AND password = [masqué]</pre>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="panel" aria-labelledby="correction-title">
    <h2 id="correction-title">Relier le résultat à la correction</h2>
    <dl class="observation-list">
        <dt>Recherche du compte</dt>
        <dd>La requête préparée utilise le nom d’utilisateur comme paramètre lié.</dd>
        <dt>Vérification du mot de passe</dt>
        <dd>Le hachage bcrypt est chargé par <code>init.sql</code>. <code>password_verify()</code> le vérifie à partir du mot de passe saisi. Un compte peut donc être trouvé alors que la connexion est refusée.</dd>
    </dl>
</section>
<?php auditEnd(4); ?>

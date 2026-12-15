<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/Project.php';

projectGuard();
projectStart('Rapport d’incident', 'report');
?>
<header class="scenario-title">
    <p class="scenario-card-eyebrow">DOSSIER · 01 / SYNTHÈSE</p>
    <h1>Rapport d’incident</h1>
    <p>Résume l’impact observé, la cause, la correction et la preuve obtenue en rejouant le même témoin dans les deux modes.</p>
</header>
<section class="section-line report-panel" aria-labelledby="report-details-title" data-incident-report>
    <h2 id="report-details-title">Rédiger la synthèse</h2>
    <p>Le texte est assemblé dans ton navigateur pour l’export. Il n’est ni envoyé au serveur ni enregistré dans la progression.</p>
    <div class="report-fields">
        <div>
            <label for="report-impact">Impact observé</label>
            <textarea id="report-impact" data-report-field="impact" required rows="3" placeholder="Quelles données fictives la version vulnérable a-t-elle renvoyées ?"></textarea>
        </div>
        <div>
            <label for="report-cause">Cause probable</label>
            <textarea id="report-cause" data-report-field="cause" required rows="3" placeholder="À quel moment l’entrée a-t-elle été interprétée comme du SQL ?"></textarea>
        </div>
        <div>
            <label for="report-fix">Correction appliquée</label>
            <textarea id="report-fix" data-report-field="fix" required rows="3" placeholder="Quelle validation, requête préparée ou liste d’autorisation protège ce chemin ?"></textarea>
        </div>
        <div>
            <label for="report-proof">Preuve de vérification</label>
            <textarea id="report-proof" data-report-field="proof" required rows="3" placeholder="Que montre la comparaison du même témoin avant et après correction ?"></textarea>
        </div>
    </div>
    <div class="report-actions">
        <button type="button" data-report-export hidden>Exporter le rapport en Markdown</button>
        <a class="section-link" href="/#scenarios">Retour aux scénarios <span aria-hidden="true">↗</span></a>
    </div>
    <p class="report-status" role="status" data-report-status>Active JavaScript pour générer ton rapport.</p>
</section>
<section class="section-line" aria-labelledby="report-progress-title">
    <h2 id="report-progress-title">État de l’enquête</h2>
    <p data-report-progress>La progression de ce navigateur sera résumée ici.</p>
    <p class="quiet">La progression locale ne contient que les scénarios observés ou comparés et l’état d’export. Elle n’enregistre aucune entrée de test.</p>
</section>
<?php projectEnd(); ?>

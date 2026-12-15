'use strict';

const projectMenu = document.querySelector('[data-project-menu]');
const projectNav = document.getElementById('project-nav');
if (projectMenu && projectNav) {
    const narrow = matchMedia('(max-width: 899px)');
    const setMenu = (open) => {
        projectMenu.setAttribute('aria-expanded', String(open));
        projectNav.toggleAttribute('data-menu-collapsed', !open);
    };
    projectMenu.hidden = false;
    setMenu(false);
    projectMenu.addEventListener('click', () => {
        const open = projectMenu.getAttribute('aria-expanded') === 'false';
        setMenu(open);
        if (open) {
            const target = projectNav.querySelector('[aria-current="page"]') ?? projectNav.querySelector('.nav-item');
            target.focus();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && narrow.matches && projectMenu.getAttribute('aria-expanded') === 'true') {
            setMenu(false);
            projectMenu.focus();
        }
    });
    narrow.addEventListener('change', () => {
        if (narrow.matches && projectNav.contains(document.activeElement)) projectMenu.focus();
        setMenu(false);
    });
}

const progressKey = 'sqli-lab-investigation-v1';
const scenarioSlugs = ['auth', 'numeric', 'union', 'errors', 'blind_boolean', 'blind_time', 'order_by', 'cwe_639', 'cwe_22', 'cwe_918', 'cwe_307'];
const progressNotices = document.querySelectorAll('[data-progress-storage-status]');

function showProgressNotice(message) {
    for (const notice of progressNotices) {
        notice.hidden = false;
        notice.textContent = message;
    }
}

function emptyProgress() {
    return { scenarios: {}, reportExported: false };
}

function loadProgress() {
    let raw;
    try {
        raw = localStorage.getItem(progressKey);
    } catch {
        showProgressNotice('Le stockage local est indisponible : la progression ne pourra pas être mémorisée.');
        return emptyProgress();
    }
    if (raw === null) return emptyProgress();

    let stored;
    try {
        stored = JSON.parse(raw);
    } catch {
        showProgressNotice('La progression locale est illisible. Elle sera réinitialisée si tu termines une étape.');
        return emptyProgress();
    }
    if (!stored || typeof stored !== 'object' || Array.isArray(stored)) {
        showProgressNotice('La progression locale a un format inattendu.');
        return emptyProgress();
    }

    const savedScenarios = stored.scenarios && typeof stored.scenarios === 'object' && !Array.isArray(stored.scenarios)
        ? stored.scenarios
        : {};
    const scenarios = {};
    for (const slug of scenarioSlugs) {
        const saved = savedScenarios[slug];
        scenarios[slug] = {
            observed: saved?.observed === true,
            defended: saved?.defended === true,
        };
    }
    return { scenarios, reportExported: stored.reportExported === true };
}

function saveProgress(progress) {
    try {
        localStorage.setItem(progressKey, JSON.stringify(progress));
        return true;
    } catch {
        showProgressNotice('La progression n’a pas pu être enregistrée dans ce navigateur.');
        return false;
    }
}

function updateProgressViews(progress) {
    const observed = scenarioSlugs.filter((slug) => progress.scenarios[slug]?.observed).length;
    const defended = scenarioSlugs.filter((slug) => progress.scenarios[slug]?.defended).length;
    const summary = document.querySelector('[data-investigation-summary]');
    if (summary) {
        summary.textContent = defended + '/' + scenarioSlugs.length + ' scénarios comparés · '
            + observed + ' témoin(s) observé(s) · progression locale uniquement.';
    }

    const steps = {
        'union-observation': progress.scenarios.union?.observed === true,
        'union-defense': progress.scenarios.union?.defended === true,
        report: progress.reportExported,
    };
    for (const step of document.querySelectorAll('[data-investigation-step]')) {
        const complete = steps[step.dataset.investigationStep] === true;
        step.dataset.complete = String(complete);
        const label = step.querySelector('[data-progress-label]');
        if (label) label.textContent = complete ? 'Terminé' : 'À faire';
    }

    for (const card of document.querySelectorAll('[data-scenario-card]')) {
        const state = progress.scenarios[card.dataset.scenarioCard];
        const label = card.querySelector('[data-scenario-progress]');
        if (!state || !label) continue;
        label.dataset.state = state.defended ? 'verified' : (state.observed ? 'observed' : 'new');
        label.textContent = state.defended ? 'Correction vérifiée' : (state.observed ? 'Témoin observé' : 'À explorer');
    }

    const reportSummary = document.querySelector('[data-report-progress]');
    if (reportSummary) {
        reportSummary.textContent = observed + '/' + scenarioSlugs.length + ' témoin(s) observé(s), '
            + defended + '/' + scenarioSlugs.length + ' comparaison(s) de défense terminée(s).';
    }
}

const labProgress = loadProgress();
const labScenario = document.querySelector('[data-project-scenario]');
if (labScenario && scenarioSlugs.includes(labScenario.dataset.projectScenario)) {
    const scenarioProgress = labProgress.scenarios[labScenario.dataset.projectScenario] ?? { observed: false, defended: false };
    if (labScenario.dataset.projectObserved === 'true') scenarioProgress.observed = true;
    if (labScenario.dataset.projectDefended === 'true') {
        scenarioProgress.observed = true;
        scenarioProgress.defended = true;
    }
    labProgress.scenarios[labScenario.dataset.projectScenario] = scenarioProgress;
    if (labScenario.dataset.projectObserved === 'true' || labScenario.dataset.projectDefended === 'true') {
        saveProgress(labProgress);
    }
}
updateProgressViews(labProgress);

const incidentReport = document.querySelector('[data-incident-report]');
if (incidentReport) {
    const exportButton = incidentReport.querySelector('[data-report-export]');
    const status = incidentReport.querySelector('[data-report-status]');
    const fields = Array.from(incidentReport.querySelectorAll('[data-report-field]'));

    exportButton.hidden = false;
    status.textContent = 'Complète les quatre rubriques puis exporte le rapport localement.';
    exportButton.addEventListener('click', () => {
        const missing = fields.find((field) => field.value.trim() === '');
        if (missing) {
            status.textContent = 'Complète les quatre rubriques avant l’export.';
            missing.focus();
            return;
        }

        const answers = Object.fromEntries(fields.map((field) => [field.dataset.reportField, field.value.trim()]));
        const observed = scenarioSlugs.filter((slug) => labProgress.scenarios[slug]?.observed).length;
        const defended = scenarioSlugs.filter((slug) => labProgress.scenarios[slug]?.defended).length;
        const lines = [
            '# Rapport d’incident — SQLi Lab',
            '',
            'Date : ' + new Date().toLocaleString('fr-FR'),
            'Environnement : laboratoire local · données fictives',
            '',
            '## Impact observé',
            answers.impact,
            '',
            '## Cause probable',
            answers.cause,
            '',
            '## Correction appliquée',
            answers.fix,
            '',
            '## Preuve de vérification',
            answers.proof,
            '',
            '## Progression',
            observed + '/' + scenarioSlugs.length + ' témoins observés · '
                + defended + '/' + scenarioSlugs.length + ' comparaisons de défense.',
            '',
            'Ce rapport a été assemblé dans le navigateur. Les entrées de test ne sont pas incluses.',
            '',
        ];
        const link = document.createElement('a');
        const url = URL.createObjectURL(new Blob([lines.join('\n')], { type: 'text/markdown;charset=utf-8' }));
        link.href = url;
        link.download = 'rapport-incident-sqli-lab.md';
        link.click();
        setTimeout(() => URL.revokeObjectURL(url), 1000);

        labProgress.reportExported = true;
        const saved = saveProgress(labProgress);
        updateProgressViews(labProgress);
        status.textContent = saved
            ? 'Rapport téléchargé. Seul l’état « rapport exporté » est mémorisé localement.'
            : 'Rapport téléchargé, mais l’état d’export n’a pas pu être mémorisé.';
    });
}

const scenarioForm = document.querySelector('.project-form[method="get"]');
if (scenarioForm) {
    const action = new URL(scenarioForm.action);
    const compareButton = scenarioForm.querySelector('button[name="compare"]');
    const fields = scenarioForm.querySelectorAll('input[name]:not([name="run"]), select[name]');

    for (const preset of document.querySelectorAll('[data-scenario-preset]')) {
        preset.addEventListener('click', (event) => {
            if (event.button !== 0 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
            const url = new URL(preset.href);
            if (url.origin !== action.origin || url.pathname !== action.pathname) return;

            event.preventDefault();
            for (const field of fields) {
                const value = url.searchParams.get(field.name);
                field.value = value ?? field.dataset.presetDefault ?? '';
            }
            if (url.searchParams.get('compare') === '1') {
                scenarioForm.requestSubmit(compareButton);
            } else {
                scenarioForm.requestSubmit();
            }
        });
    }
}

for (const button of document.querySelectorAll('.project-sidebar .nav-item, .scenario-actions button, .preset-button, .timing-form button, .validation-actions button')) {
    const tiles = document.createElement('span');
    tiles.className = 'pixel-dissolve-tiles';
    tiles.setAttribute('aria-hidden', 'true');
    for (let index = 0; index < 64; index++) {
        tiles.append(document.createElement('span'));
    }
    button.classList.add('pixel-dissolve');
    button.prepend(tiles);
}

const durationFormat = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function summarizeTimes(samples) {
    const sorted = [...samples].sort((left, right) => left - right);
    const middle = (sorted.length - 1) / 2;
    return {
        min: sorted[0],
        median: (sorted[Math.floor(middle)] + sorted[Math.ceil(middle)]) / 2,
        mean: sorted.reduce((sum, time) => sum + time, 0) / sorted.length,
    };
}

async function projectJson(path, fields, method = 'GET', timeoutMs = 5000) {
    const url = new URL(path, location.origin);
    if (url.origin !== location.origin) throw new Error('Adresse hors du laboratoire.');
    url.searchParams.set('format', 'json');
    const options = { method, cache: 'no-store', signal: AbortSignal.timeout(timeoutMs) };
    const values = new URLSearchParams(fields);
    if (method === 'POST') {
        options.body = values;
    } else {
        for (const [name, value] of values) url.searchParams.set(name, value);
    }
    const response = await fetch(url, options);
    const result = await response.json();
    if (result.http_status !== response.status) throw new Error('Statut HTTP incohérent.');
    return result;
}

const projectTiming = document.querySelector('[data-project-timing]');
if (projectTiming) {
    const form = projectTiming.querySelector('form');
    const button = form.querySelector('button');
    const list = projectTiming.querySelector('[data-project-samples]');
    const status = projectTiming.querySelector('[data-project-timing-status]');
    projectTiming.hidden = false;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (button.disabled) return;
        const id = form.elements.namedItem('id').value;
        if (!/^[1-9][0-9]{0,18}$/.test(id)) {
            status.textContent = 'Saisis un identifiant entier positif.';
            return;
        }

        button.disabled = true;
        list.replaceChildren();
        status.textContent = 'Mesures en cours…';
        const samples = [];
        try {
            for (let index = 0; index < 5; index++) {
                const start = performance.now();
                const item = document.createElement('li');
                try {
                    const result = await projectJson(form.action, { mode: 'corrected', id, repetitions: '1' });
                    if (result.mode === 'corrected' && result.http_status === 200 && result.executed) {
                        const time = performance.now() - start;
                        samples.push(time);
                        item.textContent = durationFormat.format(time) + ' ms';
                    } else {
                        item.textContent = 'Essai en échec (HTTP ' + result.http_status + ').';
                    }
                } catch (error) {
                    item.textContent = error.name === 'TimeoutError' ? 'Délai de 5 secondes dépassé.' : 'Mesure indisponible.';
                }
                list.append(item);
            }
            if (samples.length === 0) {
                status.textContent = 'Aucune mesure valide.';
                return;
            }
            const { min, median, mean } = summarizeTimes(samples);
            status.textContent = samples.length + '/5 mesures réussies · Minimum ' + durationFormat.format(min)
                + ' ms · Médiane ' + durationFormat.format(median) + ' ms · Moyenne ' + durationFormat.format(mean) + ' ms.';
        } finally {
            button.disabled = false;
        }
    });
}

const validation = document.querySelector('[data-validation]');
if (validation) {
    const run = validation.querySelector('[data-validation-run]');
    const exportReport = validation.querySelector('[data-validation-export]');
    const status = validation.querySelector('[data-validation-status]');
    const rows = Array.from(validation.querySelectorAll('[data-validation-case]'), (row) => ({
        entry: JSON.parse(row.dataset.validationCase),
        observed: row.querySelector('[data-observed]'),
        outcome: row.querySelector('[data-outcome]'),
        label: row.querySelector('th').textContent.trim(),
        input: [...row.querySelectorAll('td:first-of-type div')].map(field => field.textContent.trim()).join(', '),
    }));
    let checkedAt = '';

    function verdict(result, { scenario, mode, expected }) {
        if (result.scenario !== scenario || result.mode !== mode || result.http_status !== expected.status
            || result.executed !== expected.executed || result.diagnostic !== null || result.incident !== null) {
            return 'Mode, statut, exécution ou diagnostic différent.';
        }
        if (!Number.isFinite(result.duration_ms) || result.duration_ms < 0) return 'Durée invalide.';
        if (expected.ids && JSON.stringify(result.rows.map(row => row.id)) !== JSON.stringify(expected.ids)) {
            return 'Lignes différentes de celles attendues.';
        }
        if ('found' in expected && result.blind?.found !== expected.found) return 'Résultat booléen différent.';
        if (expected.outputIncludes && !String(result.output ?? '').includes(expected.outputIncludes)) {
            return 'Résumé applicatif différent.';
        }
        if (expected.logEvents !== undefined) {
            const events = result.application_log;
            if (!Array.isArray(events) || events.length !== expected.logEvents
                || events.some((event) => typeof event.step !== 'string'
                    || typeof event.operation !== 'string' || typeof event.result !== 'string'
                    || (event.candidate !== undefined && typeof event.candidate !== 'string'))) {
                return 'Trace d’exécution incomplète.';
            }
            const trace = JSON.stringify(events);
            if (trace.includes('$2y$')) {
                return 'La trace expose le hachage stocké.';
            }
            if (expected.logLastResult && events[events.length - 1].result !== expected.logLastResult) {
                return 'Dernière étape de la trace différente.';
            }
            const verifications = events.filter((event) => event.operation.startsWith('password_verify()'));
            if (JSON.stringify(verifications.map((event) => event.candidate)) !== JSON.stringify(expected.logCandidates)
                || (expected.logBlockedCandidate
                    && events.find((event) => event.step === 'Limiteur')?.candidate !== expected.logBlockedCandidate)) {
                return 'Les candidats visibles ne correspondent pas à la séquence fixe.';
            }
            const timedEvents = events.filter((event) => event.duration_ms !== undefined);
            if (events[0].operation !== 'SELECT password_hash avec paramètre lié :username'
                || verifications.length !== expected.logVerifications
                || timedEvents.length !== verifications.length + 1
                || timedEvents.some((event) => !Number.isFinite(event.duration_ms) || event.duration_ms < 0)) {
                return 'Durée ou nombre de vérifications invalide.';
            }
        }
        if (expected.samples) {
            const samples = result.blind?.samples_ms;
            if (samples?.length !== expected.samples || !samples.every(time => Number.isFinite(time) && time >= 0)) {
                return 'Série incomplète ou mesure invalide.';
            }
            const { min, median, mean } = summarizeTimes(samples);
            const actual = [result.blind.min_ms, result.blind.median_ms, result.blind.mean_ms];
            if (actual.some((time, index) => !Number.isFinite(time) || Math.abs(time - [min, median, mean][index]) > 1e-6)) {
                return 'Statistiques incohérentes.';
            }
        }
        return '';
    }

    async function runChecks() {
        run.disabled = true;
        exportReport.disabled = true;
        status.textContent = 'Contrôles en cours…';
        let passed = 0;
        for (const row of rows) {
            row.observed.textContent = '—';
            row.outcome.textContent = '—';
            delete row.outcome.dataset.verdict;
        }
        for (const row of rows) {
            let failure;
            try {
                const { url, fields, method, mode } = row.entry;
                const timeoutMs = row.entry.scenario === 'cwe_307' ? 15000 : 5000;
                const response = await projectJson(url, { ...fields, compare: '1' }, method, timeoutMs);
                const result = response.comparison?.[mode];
                if (!result) throw new Error('Résultat du mode demandé absent.');
                const ids = result.rows.map(item => item.id).join(', ');
                const median = result.blind?.median_ms;
                const observation = [
                    'HTTP ' + result.http_status,
                    durationFormat.format(result.duration_ms) + ' ms',
                    result.rows.length + ' ligne(s)' + (ids ? ' [' + ids + ']' : ''),
                ];
                if (Number.isFinite(median)) observation.push('Médiane ' + durationFormat.format(median) + ' ms');
                if (result.public_message) observation.push(result.public_message);
                row.observed.textContent = observation.join(' · ');
                failure = verdict(result, row.entry);
            } catch (error) {
                const timeoutSeconds = row.entry.scenario === 'cwe_307' ? 15 : 5;
                row.observed.textContent = error.name === 'TimeoutError'
                    ? 'Délai de ' + timeoutSeconds + ' secondes dépassé.'
                    : 'Réponse JSON indisponible.';
                failure = 'Contrôle en échec.';
            }
            row.outcome.dataset.verdict = failure ? 'fail' : 'pass';
            row.outcome.textContent = failure ? '❌ ' + failure : '✅ Conforme';
            if (!failure) passed++;
        }
        checkedAt = new Date().toISOString();
        status.textContent = passed + '/' + rows.length + ' contrôles conformes.';
        run.disabled = false;
        exportReport.disabled = false;
    }

    function markdownCell(value) {
        return value.replace(/\|/g, '\\|').replace(/\r?\n/g, ' ');
    }

    exportReport.addEventListener('click', () => {
        const lines = [
            '# Validation du labo',
            '',
            'Date UTC ' + checkedAt,
            '',
            '| Test | Mode | Entrée | Observé | Verdict |',
            '| --- | --- | --- | --- | --- |',
        ];
        for (const row of rows) {
            const mode = row.entry.mode === 'corrected' ? 'corrigé' : 'vulnérable';
            lines.push('| ' + [row.label, mode, row.input, row.observed.textContent, row.outcome.textContent].map(markdownCell).join(' | ') + ' |');
        }
        const link = document.createElement('a');
        const url = URL.createObjectURL(new Blob([lines.join('\n') + '\n'], { type: 'text/markdown;charset=utf-8' }));
        link.href = url;
        link.download = 'validation-sqli-lab.md';
        link.click();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    });
    run.hidden = false;
    exportReport.hidden = false;
    run.addEventListener('click', runChecks);
    runChecks();
}

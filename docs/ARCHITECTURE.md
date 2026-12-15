# Architecture du projet final

## Trajet d’une requête

```mermaid
flowchart LR
    Browser["Navigateur · 127.0.0.1"] -->|Formulaire ou JSON| Apache["Apache · public/"]
    Apache --> Guard["Garde local et gabarit PHP"]
    Guard --> Runner["ScenarioRunner"]
    Runner --> PDO["Connexion PDO · compte sqli_app"]
    PDO -->|Lecture sur sqli_lab| MySQL["MySQL · réseau Compose"]
    MySQL --> PDO --> Runner
    Runner -->|Résultat structuré| Guard
    Guard -->|HTML ou JSON| Browser
```

## Fichiers

| Fichier | Rôle |
| --- | --- |
| `docker-compose.yml`, `Dockerfile` | Démarrage et réseau local. Le DocumentRoot Apache est `public/`, ce qui sert directement `public/scenarios/`. L’application est publiée sur `127.0.0.1:8080`; les endpoints `/api/status.php` et `/api/metadata.php` y relaient les requêtes vers l’API privée du réseau Docker. Aucun port hôte n’est publié pour le conteneur API. |
| `database/init.sql` | Six tables, documents fictifs, autres données et hachages bcrypt prédéfinis, plus les droits applicatifs. |
| `database/migrations/001-scenario-documents.sql` | Ajoute de façon répétable la table et les documents fictifs CWE-639 aux volumes de base déjà créés. |
| `database/migrations/002-reconcile-existing-lab.sql` | Répare les deux noms de produits historiques et remplace les droits SQL excédentaires par `SELECT` uniquement sur `sqli_lab`. |
| `public/index.php` | Accueil et liens vers la partie IV et les activités. |
| `public/scenarios/*.php` | Onze points d’entrée indépendants, reliés au même gabarit. Les sept scénarios SQLi et les quatre démonstrations applicatives sont chacun une fiche. |
| `public/validation.php` | Cas ordinaires et défensifs affichés sous forme de matrice. |
| `src/CweScenarios.php` | Logique des trois scénarios applicatifs : requête PDO de document avec ou sans autorisation, lecture de chemins dans un bac à sable et requête HTTP issue d’une URL locale fournie. |
| `fixtures/cwe-22/` | Fichier privé hors du DocumentRoot contenant le flag fictif CWE-22. |
| `internal-api/` | API PHP distincte avec endpoints status et metadata; joignable uniquement depuis le réseau Compose. L’hôte y accède par le proxy de l’application sur `127.0.0.1:8080/api/`. Metadata retourne 403 en mode corrigé et le flag fictif en mode vulnérable; le mode est partagé via le volume `lab_control`. |
| `public/scenarios/cwe_639.php`, `cwe_22.php`, `cwe_918.php` | Pages individuelles des scénarios CWE-639, CWE-22 et CWE-918. |
| `src/Project.php` | Garde local, catalogue des onze scénarios, saisie, présentation de SQL ou d’actions applicatives, réponses du cahier et négociation HTML/JSON. |
| `src/ScenarioRunner.php` | Validation et résultats uniformes; exécute les scénarios SQL via PDO et délègue les CWE à `CweScenarios`. |
| `src/Database.php` | Connexion unique par requête PHP et traitement centralisé de l’indisponibilité. |
| `public/assets/style.css`, `app.js` | Design de la partie IV, navigation, mesure navigateur, validation et export Markdown. |
| `public/activite*.php`, `public/audit*.php`, `REPONSES_TP.md` | Activités existantes, explications du TP et cahier. |
| `public/scenario.php`, `public/scenario-plan.php` | Anciennes fiches encore accessibles et catalogue de descriptions et liens source. |
| `scripts/reset.sh`, `reset.ps1` | Opération Docker avec confirmation du nom du projet. |

## Contrat de résultat

`scenario`, `mode` et `input` identifient l’essai. `input.password` contient un libellé masqué. `sql_template` et `bound` séparent le modèle de chaque valeur et son type. Pour le tri corrigé, le modèle contient seulement les identifiants retenus par les listes d’autorisation. Dans les modes de comparaison, `sql_parts` distingue les fragments fixes et les valeurs usuelles saisies. Le mot de passe est masqué dans les fragments et le SQL affiché.

`executed` devient vrai lorsque le moteur lance l’action. Une entrée invalide sort avec HTTP 400 et `executed=false`. Les résultats SQL contiennent `columns`, `rows`, `public_message`, `http_status` et `duration_ms`. Les résultats applicatifs ajoutent `operation_type`, `operation` et `output`; CWE-639 expose aussi le vrai modèle SQL et les paramètres liés. Sur une erreur SQL du scénario Erreurs, `diagnostic` est réservé au mode vulnérable et `incident` au mode masqué. Le serveur écrit les détails techniques dans son journal. Une panne de connexion renvoie HTTP 503 avec le message commun.

`blind` est nul hors des observations dédiées. En booléen, il contient `found`. En temporel, il contient `samples_ms`, `min_ms`, `median_ms` et `mean_ms`. Un échec SQL n’est jamais assimilé à un résultat booléen faux.

| Scénario | Source | Entrées | Traitements proposés dans la partie IV ou démonstration |
| --- | --- | --- | --- |
| Authentification | A4 | `username`, `password` | Recherche préparée et vérification bcrypt. |
| Numérique | A1 à A3 | `id` | Entier positif lié avec `PDO::PARAM_INT`. |
| UNION | A5 | `category_id` | Catégorie liée et témoin UNION fixe. |
| Erreurs | A6 | `name` | Texte lié et message générique en cas d’erreur. |
| Booléen | A7 | `id` | Entier lié et résultat d’existence. |
| Temporel | A8 | `id`, `repetitions` | Mesures SQL réussies et série HTTP corrigée. |
| Tri | A9 | `sort`, `dir` | Deux listes d’autorisation et témoin avec valeur liée. |
| IDOR horizontal · CWE-639 | Projet final | `document_id` | Requête PDO réelle; le mode corrigé lie aussi l’identité de session au propriétaire. |
| Traversal de chemin · CWE-22 | Projet final | `requested_path` | Résolution et lecture réelles, confinées aux fixtures; le mode corrigé impose une liste de noms. |
| SSRF · CWE-918 | Projet final | `target_url` | Requête HTTP réelle issue du serveur, contrainte au loopback du conteneur et corrigée par liste de chemins. |

Sur un volume neuf, le mode initial est corrigé. Le réglage global côté serveur s’applique ensuite aux sept scénarios SQLi, aux quatre scénarios applicatifs, aux endpoints de fichiers et aux métadonnées de l’API. Une comparaison explicite exécute les deux variantes sans changer ce réglage. Les scénarios applicatifs utilisent des données fictives et des limites côté serveur. CWE-307 est une simulation finie d’un lot de quatre candidats prédéfinis; la variante corrigée s’arrête après trois échecs et ne constitue pas un limiteur persistant de production. Une trace par requête affiche la lecture SQL, chaque candidat fixe vérifié (et celui bloqué), le résultat et la durée de chaque appel effectif à `password_verify()`; le hachage stocké reste masqué. Cette trace est une observation générée par l’application, pas une attestation indépendante.

## Droits et validation

Le compte MySQL applicatif reçoit uniquement `SELECT` sur la base du labo. Le port MySQL n’est pas publié et Apache est lié à `127.0.0.1`. Le garde vérifie `REMOTE_ADDR` sans lire les en-têtes de transfert de proxy. Il accepte le bouclage, les plages IPv4 privées, IPv6 ULA et les adresses IPv6 de lien local.

La matrice contient 28 cas : sept témoins ordinaires comparés dans les deux modes, puis quatorze contrôles complémentaires (témoins d’injection, entrées invalides et CWE-307). Elle vérifie le mode, le statut, le drapeau d’exécution, les lignes, leur ordre ou le résultat booléen selon le scénario. Les cas CWE-307 valident également le nombre et le résultat des événements, les candidats fixes visibles, des durées finies et l’absence de hachage dans la trace. Le témoin temporel vérifie trois mesures finies et leur minimum, leur médiane et leur moyenne, à une tolérance de `0,000001 ms`. La série navigateur mesure cinq allers-retours vers le mode corrigé. Le délai maximal est de 5 secondes par requête, sauf 15 secondes pour les comparaisons CWE-307, qui exécutent plusieurs vérifications de hachage. Le plafond des instructions `SELECT` côté MySQL est de 3 secondes.

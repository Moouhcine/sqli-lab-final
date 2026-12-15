# SQLi Lab

Projet final de la partie IV du TP « Injections SQL ». Le site interroge un jeu de données fictif avec PHP, PDO et MySQL dans Docker Compose.

**Usage pédagogique local uniquement. Jamais en production ni exposé sur Internet.**

## Démarrer

Le labo nécessite Docker avec Compose v2, un navigateur et les images locales `php:8.4.28-apache` et `mysql:8.4.13`.

```powershell
Copy-Item .env.example .env
# Remplacer les mots de passe d’exemple par des secrets locaux
docker compose up --build --pull never -d --wait
docker compose ps
```

Sur un volume créé avant l’ajout des scénarios CWE, applique les deux migrations idempotentes ci-dessous. La seconde répare aussi les noms produits d’un ancien seed mal encodé et remet le compte applicatif au moindre privilège. Un volume Docker déjà initialisé ne relance pas `database/init.sql` automatiquement.

```powershell
docker compose cp database/migrations/001-scenario-documents.sql db:/tmp/001-scenario-documents.sql
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot sqli_lab < /tmp/001-scenario-documents.sql'
docker compose cp database/migrations/002-reconcile-existing-lab.sql db:/tmp/002-reconcile-existing-lab.sql
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot sqli_lab < /tmp/002-reconcile-existing-lab.sql'
docker compose exec -T db rm -f /tmp/001-scenario-documents.sql /tmp/002-reconcile-existing-lab.sql
```

Ouvrir [le projet](http://127.0.0.1:8080/), [les neuf activités du TP](http://127.0.0.1:8080/#activites), [la validation](http://127.0.0.1:8080/validation.php) ou le [rapport d’incident](http://127.0.0.1:8080/incident-report.php). Les onze scénarios sont listés sur l’accueil. Après une modification PHP ou CSS, reconstruire l’application avec `docker compose up --build --pull never -d app`.

## Scénarios

Le mode initial est corrigé. Le réglage serveur global permet ensuite de choisir le mode vulnérable pour le laboratoire. Les modes vulnérables acceptent des témoins pédagogiques pour comparer le comportement avec le mode corrigé. Selon le scénario, la saisie est limitée à des témoins précis ou bornée en longueur. La page de validation couvre les cas ordinaires et les témoins de démonstration.

| Page | Méthode du formulaire | Paramètres |
| --- | --- | --- |
| `/scenarios/auth.php` | POST | `username`, `password`; le mode vulnérable accepte aussi un témoin fixe de contournement |
| `/scenarios/numeric.php` | GET | `id` entier positif ou `1 AND 1=1` en mode vulnérable |
| `/scenarios/union.php` | GET | `category_id` entier positif ou un témoin UNION fixe en mode vulnérable; `variant=reference` exécute l’UNION préparée |
| `/scenarios/errors.php` | GET | `name` de 1 à 120 caractères |
| `/scenarios/blind_boolean.php` | GET | `id` entier positif |
| `/scenarios/blind_time.php` | GET | `id` entier positif, `repetitions` de 3, 5 ou 7. L’API accepte aussi 1 pour les essais navigateur. |
| `/scenarios/order_by.php` | GET | `sort` et `dir`, ou `variant=linked` pour le témoin avec valeur liée |
| `/scenarios/cwe_639.php` | GET | `document_id`; exécute une vraie lecture préparée sur `scenario_documents`, avec ou sans contrôle du propriétaire |
| `/scenarios/cwe_22.php` | GET | `requested_path`; résout et lit un chemin dans le bac à sable; un flag fictif est hors du dossier public |
| `/scenarios/cwe_918.php` | GET | `target_url`; le serveur fait une requête HTTP réelle à l’API `internal-api` |
| `/scenarios/cwe_307.php` | GET | `sequence=match_last` ou `no_match`; lot de quatre mots de passe fictifs codé côté serveur, sans liste libre ni boucle de requêtes navigateur |

Les fichiers du scénario IDOR ont des URL de chemin directes : `/files/public/guide.txt` et `/files/private/secret.txt`. Apache réécrit ces chemins en interne; l’URL du navigateur reste un chemin de fichier. Le mode global corrigé vérifie le propriétaire avant de renvoyer le contenu.

Ajouter `format=json` à l’URL pour le même résultat structuré. L’authentification reçoit toujours les identifiants par POST. Les mots de passe fournis par l’utilisateur et les hachages sont exclus des sorties. Exception pédagogique : la trace CWE-307 affiche les candidats fictifs fixes testés (ainsi que le candidat bloqué), jamais le hachage stocké.

## Enquête pédagogique

L’accueil propose une enquête en trois étapes : exécuter un témoin fixe dans le laboratoire, comparer exactement la même saisie dans les modes vulnérable et corrigé, puis rédiger un rapport exportable en Markdown. Chaque scénario présente aussi le trajet de la donnée et un journal d’observation limité au statut, au mode et à l’état d’exécution; les saisies, requêtes et mots de passe n’y sont pas conservés.

La progression est stockée localement dans le navigateur sous forme de simples états par scénario. Le texte du rapport est assemblé et exporté dans le navigateur; il n’est ni envoyé au serveur ni ajouté à cette progression. Les modes vulnérables restent réservés aux témoins pédagogiques de cette application locale.

Les scénarios applicatifs sont des fiches individuelles dans `public/scenarios/`, comme les scénarios SQLi. Ils montrent l’IDOR horizontal (CWE-639), la traversée de chemin (CWE-22), le SSRF vers une API locale (CWE-918) et une simulation de tentatives de mot de passe répétées (CWE-307). Ce dernier cas traite seulement un lot fixe de quatre candidats pour le compte fictif Alice; le mode corrigé interrompt le lot après trois échecs. Il ne lance pas de tentatives HTTP répétées et ne reçoit ni mot de passe ni liste libre. Chaque page compare le même témoin vulnérable/corrigé. Les endpoints API de démonstration sont consultables sur le port de l’application : `http://127.0.0.1:8080/api/status.php` et `http://127.0.0.1:8080/api/metadata.php`. Le conteneur API reste privé sur le réseau Docker; le mode global Corrigé/Vulnérable protège aussi l’endpoint metadata.

Le mode actif est réglé par le formulaire « Mode serveur · tous les scénarios » dans la navigation. Le choix est conservé dans un volume partagé en lecture seule par l’API interne; il s’applique à tous les navigateurs. Les routes ignorent un `?mode=` fourni directement. La comparaison explicite continue de lancer les deux implémentations.

## Réinitialiser

```powershell
.\scripts\reset.ps1
# Exemple volontairement isolé
.\scripts\reset.ps1 -ProjectName sqli-projet-check -Port 18086
```

Sous Linux ou macOS, utiliser `sh scripts/reset.sh` ou `sh scripts/reset.sh sqli-projet-check 18086`. Le script affiche le nom du projet Compose et demande de le retaper. Après confirmation, il supprime ses volumes Docker et attend le démarrage de l’application. Le schéma et les comptes fictifs sont recréés par `database/init.sql`.

Le moindre privilège s’applique aussi à la réinitialisation. L’application utilise un compte en lecture seule. La réinitialisation nécessite une décision explicite de la personne qui administre Docker.

## Sécurité et distribution

- Compose publie Apache sur `127.0.0.1` uniquement. Cette liaison est la protection principale. MySQL est accessible seulement sur le réseau Compose. Les pages de la partie IV refusent aussi les adresses sources hors bouclage et réseaux privés.
- `sqli_app` a uniquement `SELECT` sur `sqli_lab.*`. Le compte administrateur initialise le volume. PDO utilise des préparations natives, des requêtes unitaires et un plafond MySQL de 3 secondes.
- CWE-307 est une simulation finie : elle vérifie au plus quatre candidats de démonstration pour un seul compte fictif. Le mode corrigé interrompt cette séquence après trois échecs. La page affiche chaque candidat fixe testé (et celui bloqué), ainsi que le résultat et la durée de l’appel `password_verify()`; le hachage stocké reste masqué. Cette observation est produite par l’application elle-même; elle n’est ni une attestation indépendante ni un journal inviolable. Ce garde-fou pédagogique par lot n’est pas un limiteur de tentatives de production; un vrai limiteur doit aussi suivre les échecs entre les requêtes et instances.
- `.env` est ignoré par Git et exclu du contexte Docker. Partager uniquement `.env.example` et les données fictives. Une activation sur un autre hôte doit conserver la liaison locale et utiliser de nouveaux secrets locaux.
- Distribuer l’archive seulement dans le cadre du TP. Ne jamais publier le service, les conteneurs en cours d’exécution ou les fichiers de configuration réels.

## Structure et remise

- `public/` contient l’accueil, les scénarios, le rapport d’incident, la validation et les activités. Les styles et scripts sont locaux.
- `src/` contient la connexion PDO, le moteur de scénarios et le gabarit partagé.
- `database/` et `scripts/` contiennent l’initialisation et les commandes de réinitialisation.
- `docs/` contient [l’architecture](docs/ARCHITECTURE.md) et [le rapport à compléter](docs/RAPPORT_EXPERIMENTATION.md). Voir aussi le [cahier du TP](REPONSES_TP.md) et la [recette du projet](PROJET_RAPPORT.md).

Depuis la racine, créer l’archive source avec `tar.exe` sous Windows ou `bsdtar` sous Linux/macOS.

```text
tar.exe -a -cf sqli-lab.zip Dockerfile docker-compose.yml .env.example .dockerignore .gitignore README.md GUIDE_PROJET.md REPONSES_TP.md PROJET_RAPPORT.md database public src scripts docs
```

Cette liste inclut le code, les ressources et la configuration d’exemple. Les volumes Docker, `.git` et `.env` restent sur la machine.

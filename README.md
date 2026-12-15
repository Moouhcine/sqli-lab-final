# SQLi Lab

<p>
  <strong>Laboratoire pédagogique local sur les injections SQL et les vulnérabilités applicatives.</strong><br>
  PHP · PDO · MySQL · Docker Compose
</p>

![PHP](https://img.shields.io/badge/PHP-8.4-E879A9?style=flat-square&labelColor=111111)
![MySQL](https://img.shields.io/badge/MySQL-8.4-E879A9?style=flat-square&labelColor=111111)
![Docker Compose](https://img.shields.io/badge/Docker-Compose-E879A9?style=flat-square&labelColor=111111)
![Usage](https://img.shields.io/badge/usage-local%20training-FFD84D?style=flat-square&labelColor=111111)

SQLi Lab permet d’observer, dans un environnement isolé, comment des entrées contrôlées par l’utilisateur peuvent modifier une requête ou un traitement applicatif. Chaque exercice compare un cas vulnérable borné à une correction et fournit des résultats observables.

> **Périmètre :** ce projet est conçu pour le TP et une exécution locale. Les vulnérabilités sont intentionnelles. N’expose pas le service sur Internet et ne réutilise pas ces exemples en production.

## Démarrage rapide

### Prérequis

- Docker Desktop (ou Docker Engine) avec Docker Compose v2
- Un navigateur web
- Accès au registre Docker pour télécharger les images au premier démarrage

### Lancer le laboratoire

Depuis la racine du dépôt, dans PowerShell :

```powershell
Copy-Item .env.example .env
```

Remplace ensuite les deux mots de passe d’exemple dans `.env` par des valeurs locales, puis lance les services :

```powershell
docker compose up --build -d --wait
docker compose ps
```

Ouvre [http://127.0.0.1:8080](http://127.0.0.1:8080). L’application est publiée uniquement sur l’interface de bouclage. MySQL et l’API interne ne publient aucun port sur l’hôte.

Pour arrêter les services sans supprimer les données :

```powershell
docker compose down
```

Les tables et les données fictives sont créées automatiquement au premier démarrage du volume MySQL par `database/init.sql`. Les volumes existants ne sont pas réinitialisés automatiquement. Pour repartir de zéro, utilise le script de réinitialisation décrit plus bas.

## Parcours du laboratoire

L’accueil regroupe les neuf activités du TP, les scénarios comparatifs, la matrice de validation et le rapport d’incident.

| Famille | Scénarios |
| --- | --- |
| Injections SQL | Authentification, injection numérique, `UNION`, erreurs SQL, injection aveugle booléenne, injection aveugle temporelle et tri `ORDER BY` |
| Vulnérabilités applicatives | IDOR horizontal (CWE-639), traversée de chemin (CWE-22), SSRF (CWE-918) et essais répétés de mot de passe (CWE-307) |

Le sélecteur **Mode serveur · tous les scénarios** règle le mode partagé par les navigateurs. Le mode corrigé est actif au démarrage. Les scénarios vulnérables utilisent des témoins fictifs et limités. La fonction de comparaison rejoue le même cas dans les deux implémentations.

Les pages de scénario acceptent aussi `format=json` pour obtenir le résultat structuré. Le formulaire d’authentification transmet ses champs par POST.

### Pages utiles

- [Accueil et activités](http://127.0.0.1:8080/)
- [Matrice de validation](http://127.0.0.1:8080/validation.php)
- [Rapport d’incident](http://127.0.0.1:8080/incident-report.php)
- [État de l’API interne](http://127.0.0.1:8080/api/status.php)
- [Métadonnées de démonstration](http://127.0.0.1:8080/api/metadata.php) — disponibles uniquement en mode vulnérable

La matrice de validation exécute 28 contrôles sur les comportements vulnérables et corrigés. Elle vérifie les statuts HTTP, les résultats, les journaux pédagogiques et le comportement des scénarios CWE-307.

## Développement

Les fichiers PHP, CSS et JavaScript sont montés dans l’image construite. Après une modification, reconstruis le service web :

```powershell
docker compose up --build -d app
```

Pour consulter les journaux des services :

```powershell
docker compose logs -f app db internal-api
```

La réinitialisation supprime les volumes de la cible Compose sélectionnée et recrée la base. Le script demande de confirmer le nom du projet avant cette action :

```powershell
.\scripts\reset.ps1
```

Sous Linux ou macOS : `sh scripts/reset.sh`.

## Architecture

```text
public/          Pages, scénarios, ressources et API proxy
src/             Accès PDO, exécution des scénarios et mode global
database/        Schéma initial et migrations
internal-api/    API privée utilisée pour l’exercice SSRF
fixtures/        Fichiers fictifs public et privé du scénario CWE-22
scripts/         Réinitialisation contrôlée de l’environnement Docker
docs/            Architecture et rapport d’expérimentation à compléter
```

Apache sert uniquement le dossier `public/`. Le service web utilise le compte MySQL `sqli_app`, limité à la lecture du schéma `sqli_lab`. Le compte administrateur sert à l’initialisation de la base. Le proxy de l’API interne autorise seulement les routes de démonstration prévues.

## Sécurité et données

- Les scénarios vulnérables sont des exercices encadrés qui utilisent des données fictives.
- Le mode corrigé applique les contrôles d’entrée, les requêtes préparées et les vérifications d’autorisation prévues par chaque cas.
- CWE-307 simule un lot fixe de quatre candidats pour un compte fictif. La limite du mode corrigé s’applique au lot de démonstration; ce mécanisme n’est pas un limiteur de tentatives utilisable en production.
- CWE-22 lit des fichiers uniquement dans le bac à sable du projet. Le fichier privé et son contenu sont fictifs.
- `.env` contient la configuration locale et est ignoré par Git et par le contexte Docker. Ne versionne jamais ce fichier. `.env.example` ne contient que des valeurs de remplacement.
- Le projet n’est pas destiné à être déployé sur un serveur accessible publiquement.

## Documentation

- [Architecture](docs/ARCHITECTURE.md)
- [Rapport d’expérimentation à compléter](docs/RAPPORT_EXPERIMENTATION.md)
- [Cahier de réponses au TP](REPONSES_TP.md)

Les polices embarquées et leurs licences sont disponibles dans `public/assets/fonts/`.

# Cahier de progression — TP SQLi

Ce document sert à suivre les consignes, noter les observations et rédiger les réponses du TP. Les réponses ne sont pas préremplies : tu les rédiges d’abord, puis je peux t’aider à les améliorer et les inscrire ici.

## Préparation déjà réalisée

- Dépôt privé `Moouhcine/sqli-lab` créé; invitation d’écriture envoyée à `yacineab14`.
- Dépôt cloné dans `D:\Dev\WMAS\TP3\sqli-lab`.
- Docker Compose lance PHP/Apache et MySQL. L’application est publiée uniquement sur `127.0.0.1:8080`; le port MySQL n’est pas publié.
- Le réseau Compose est un bridge et PHP utilise l’alias `db` pour joindre MySQL.
- `.env` contient les paramètres locaux et est ignoré par Git. `.env.example` est le modèle partageable.
- `database/init.sql` crée les tables de démonstration et insère des étudiants, produits et catégories fictifs.

## Activité 1 — comprendre les échanges PHP–MySQL

### Consignes à réaliser

1. Dans `public/activite1.php`, créer une connexion PDO avec gestion des exceptions. Utiliser les variables `DB_*` fournies au conteneur.
2. Lire le paramètre `id` reçu dans `$_GET`.
3. Exécuter un `SELECT` sur `students` et afficher le ou les résultats.
4. Ouvrir les DevTools du navigateur, lancer une recherche et examiner la requête HTTP envoyée.

### Observations dans les DevTools

- Méthode HTTP : `GET`.
- URL observée : `http://localhost:8080/?id=1`.
- Paramètre de chaîne de requête : `id` vaut `1`.
- Réponse : HTTP `200 OK`, avec l’étudiant correspondant dans le HTML retourné.

### Questions à rédiger

**Q1. Quel rôle joue PDO ?**

**Ta réponse corrigée :**

PDO est la couche d'accès aux bases de données de PHP. Elle ouvre la connexion à MySQL, envoie les requêtes, récupère les résultats et signale les erreurs par des exceptions. Elle gère aussi les requêtes préparées, qui servent à se protéger des injections SQL. Avec PDO, le code reste presque identique si on change de SGBD.

**Q2. La valeur de `id` reçue dans l'URL est-elle fiable ?**

**Ta réponse corrigée :**

Non. Elle vient du client, qui peut la modifier à volonté (barre d'adresse, DevTools, Burp, un script). Toute entrée HTTP (`$_GET`, `$_POST`, cookies, en-têtes) est non fiable tant qu'elle n'a pas été validée.

**Q3. Quelle différence entre structure SQL et valeurs des paramètres ?**

**Ta réponse corrigée :**

La structure SQL, ce sont les mots-clés, les noms de tables et de colonnes et les opérateurs (`SELECT ... FROM students WHERE id = ...`). Elle est écrite par le développeur. Les valeurs sont les données qui viennent de l'extérieur (par exemple `1`). Une valeur doit rester une donnée. Quand elle se retrouve interprétée comme structure, il y a injection.

**Q4. Quelles erreurs de programmation permettraient de modifier le comportement SQL ?**

**Ta réponse corrigée :**

- Concaténer ou interpoler l'entrée dans la requête (`"... WHERE id = $id"`).
- Ne pas utiliser de requêtes préparées.
- Ne pas valider le type ou le format de l'entrée.
- Insérer directement des éléments structurels (colonne, sens de tri) sans liste blanche.
- Afficher les erreurs SQL aux utilisateurs.
- Utiliser un compte MySQL aux droits trop larges.
- Faire confiance au contrôle côté client.

## Activité 2 — identifier une SQLi

La page dédiée `public/activite2.php` illustre volontairement une requête vulnérable, en concaténant l’entrée dans le SQL. Elle est réservée au labo local et utilise les données fictives.

### Observations

- Avec `id=1`, la requête renvoie l’étudiant dont l’identifiant vaut 1.
- Avec `id=1 OR 1=1`, la condition devient vraie pour chaque ligne : la requête peut donc renvoyer plusieurs étudiants.
- La valeur saisie est intégrée directement à la requête SQL; elle n’est pas traitée comme un paramètre lié.

### Questions

**Q5. Pourquoi une condition toujours vraie change-t-elle le résultat ?**

**Ta réponse corrigée :**

Avec OU, une seule condition vraie suffit. Si une partie du filtre est toujours vraie, le filtre peut retenir toutes les lignes, quel que soit l’identifiant recherché.

**Q6. Quelle est la cause racine ?**

**Ta réponse corrigée :**

L'entrée utilisateur est concaténée directement dans la chaîne SQL. Le moteur MySQL reçoit une seule chaîne et ne peut pas distinguer ce que le développeur a écrit de ce que l'utilisateur a saisi. La donnée devient de la syntaxe SQL.

**Q7. Quels impacts sur la confidentialité ?**

**Ta réponse corrigée :**

Un attaquant peut lire des lignes qu'il ne devrait pas voir (ici tous les étudiants, avec leurs e-mails et départements). Avec `UNION`, il peut aussi lire d'autres tables (comptes, mots de passe). C'est une fuite de données.

**Q8. Masquer le champ côté HTML corrigerait-il le problème ?**

**Ta réponse corrigée :**

Non. Le HTML est contrôlé par le client. Un champ caché ou une valeur désactivée se modifie avec les DevTools, et on peut forger la requête HTTP sans passer par la page. La protection doit être côté serveur.

## Activité 3 — corriger avec PDO

La page `public/activite3.php` valide l’identifiant comme entier positif puis l’utilise dans une requête préparée avec un paramètre lié. La structure SQL reste fixe; la saisie ne peut pas en devenir une partie.

### Questions

**Q9. Différence entre validation et requête préparée ?**

**Ta réponse corrigée :**

La validation vérifie que l'entrée a le format attendu (ici un entier supérieur ou égal à 1) et la rejette sinon. La requête préparée envoie d'abord la structure SQL (`WHERE id = :id`), puis la valeur séparément. La valeur n'est jamais interprétée comme du SQL, quel que soit son contenu. La validation filtre les entrées, et la requête préparée supprime la cause racine.

**Q10. Pourquoi la validation seule ne suffit-elle pas ?**

**Ta réponse corrigée :**

- Les règles peuvent être incomplètes ou contournées (encodages, cas oubliés).
- Pour un champ texte, des caractères comme `'` sont légitimes (par exemple « O'Brien »), donc on ne peut pas les interdire.
- La concaténation reste présente dans le code, et une modification future peut rouvrir la faille.
- Il vaut mieux plusieurs couches (validation + requête préparée + moindre privilège) qu'une seule.

**Q11. Comment sécuriser les noms de colonnes ou les directions de tri ?**

**Ta réponse corrigée :**

Avec une liste blanche : un tableau des valeurs autorisées, et on n'utilise dans la requête que la valeur du tableau, jamais l'entrée brute. Pour le sens de tri, on accepte seulement `ASC` ou `DESC` et on prend `ASC` par défaut. Les requêtes préparées ne peuvent pas lier ces éléments (voir Q28).

## Activité 4 — contournement d’authentification

La page `public/activite4.php` compare une authentification vulnérable sur des comptes fictifs à une version corrigée avec requête préparée et mots de passe hashés. La table vulnérable en clair est réservée à cette démonstration locale.

### Questions

**Q12. Comment l'injection modifie-t-elle la condition d'authentification ?**

**Ta réponse corrigée :**

Quand une saisie peut modifier la structure de la requête de connexion, la condition évaluée peut cesser de vérifier le mot de passe. La version corrigée utilise une requête préparée pour trouver le compte et vérifie ensuite le mot de passe dans PHP.

**Q13. Quel est le rôle d’un commentaire SQL en MySQL ?**

**Ta réponse corrigée :**

Le moteur ignore le texte d’un commentaire au moment d’exécuter les instructions. Une chaîne reçue comme valeur liée à une requête préparée est traitée comme une donnée.

**Q14. Pourquoi ne pas stocker les mots de passe en clair ?**

**Ta réponse corrigée :**

Si la base fuit (injection, sauvegarde volée, administrateur malveillant), tous les mots de passe sont immédiatement utilisables. Beaucoup de gens réutilisent le même mot de passe ailleurs, donc la fuite touche aussi d'autres services. Un hachage lent avec sel (`password_hash()`) rend la récupération du mot de passe très coûteuse.

**Q15. Pourquoi le hachage et les requêtes préparées sont-ils complémentaires ?**

**Ta réponse corrigée :**

Ils protègent contre deux risques différents. La requête préparée empêche l'attaquant de manipuler la requête (contournement, lecture non autorisée). Le hachage protège les mots de passe si la base est lue malgré tout (autre faille, sauvegarde, accès interne). Avec l'un sans l'autre, il reste un risque important.

## Activité 5 — SQLi avec UNION

La table `products` et ses produits fictifs ont été créés dans `database/init.sql` pendant la préparation initiale. La page `public/activite5.php` compare une recherche vulnérable par concaténation et une recherche corrigée avec validation et requête préparée.

### Questions

**Q16. Pourquoi le même nombre de colonnes est-il nécessaire ?**

**Ta réponse corrigée :**

`UNION` empile les résultats de deux `SELECT` dans un seul tableau. Un tableau a un nombre fixe de colonnes, donc les deux requêtes doivent en retourner le même nombre, avec des types compatibles. Sinon MySQL renvoie une erreur. Pour l'attaquant, c'est aussi un moyen de deviner le nombre de colonnes du `SELECT` original.

**Q17. Comment UNION peut-il divulguer des données ?**

**Ta réponse corrigée :**

UNION peut réunir des résultats issus de sources différentes. Si des informations accessibles au compte MySQL se retrouvent dans le tableau affiché alors qu’elles sortent du périmètre prévu, cela crée une fuite de données.

**Q18. Comment le moindre privilège MySQL réduit-il l'impact ?**

**Ta réponse corrigée :**

Le compte utilisé par l'application ne reçoit que les droits nécessaires (par exemple `SELECT` sur `products`). Si une injection réussit, elle ne peut pas lire les autres tables, modifier les données ni supprimer des tables, car le compte n'en a pas le droit.

## Activité 6 — Injection fondée sur les erreurs

**Q19. Quelles informations peuvent révéler les erreurs ?**

**Ta réponse corrigée :**

Le type et la version du SGBD, le texte de la requête SQL, les noms de tables et de colonnes, des chemins de fichiers sur le serveur, les noms de fichiers et les lignes du code, parfois des informations de connexion. Cela aide l'attaquant à préparer ses essais suivants.

**Q20. Pourquoi supprimer les messages visibles ne supprime-t-il pas la SQLi ?**

**Ta réponse corrigée :**

Cela masque un symptôme, pas la cause. La requête est toujours construite par concaténation, donc l'injection fonctionne toujours. L'attaquant peut passer à une technique « aveugle » (booléenne ou temporelle) qui n'a pas besoin de message d'erreur.

**Q21. Différence entre message public et journal technique ?**

**Ta réponse corrigée :**

Le message public est destiné à l'utilisateur : générique (« Une erreur est survenue »), sans détail technique. Le journal technique est écrit côté serveur dans un fichier de logs, avec les détails de l'exception, pour les développeurs. Son accès est restreint.

## Activité 7 — Blind SQLi booléenne

**Q22. Pourquoi dit-on injection aveugle ?**

**Ta réponse corrigée :**

Parce que l'application n'affiche ni les données ni les erreurs. L'attaquant ne voit pas directement le résultat de sa requête. Il doit le déduire du comportement de la page (ici « Produit trouvé » ou « introuvable »).

**Q23. Comment un simple oui/non révèle-t-il une information ?**

**Ta réponse corrigée :**

Si le résultat de la page change suivant qu’une condition est vraie ou fausse, une réponse comme « trouvé » ou « introuvable » révèle un indice sur cette condition. La recherche normale sert de point de référence.

**Q24. Une page sans erreurs visibles est-elle nécessairement sûre ?**

**Ta réponse corrigée :**

Non. Les injections aveugles fonctionnent justement sans erreur visible. L'absence d'erreur ne prouve pas que la requête est sûre.

## Activité 8 — Blind SQLi temporelle

**Q25. Comment un délai peut-il révéler une condition ?**

**Ta réponse corrigée :**

Si le temps de traitement dépend d’une condition, un délai reproductible peut renseigner sur son résultat. Le temps de réponse devient alors un canal d’information, même si la page reste identique.

**Q26. Pourquoi répéter les mesures ?**

**Ta réponse corrigée :**

Le temps de réponse varie naturellement (réseau, charge du serveur, cache). Une mesure isolée peut être trompeuse. En répétant, on compare les moyennes ou les médianes et on distingue un vrai délai d'une fluctuation.

**Q27. Quelles autres causes peuvent expliquer les variations de durée ?**

**Ta réponse corrigée :**

La latence réseau, la charge du processeur, le cache MySQL (première requête plus lente), l'ouverture de la connexion, la taille des données, les requêtes simultanées, les ressources limitées du conteneur Docker.

## Activité 9 — Injection dans ORDER BY

**Q28. Pourquoi PDO ne peut-il lier directement un identifiant SQL ?**

**Ta réponse corrigée :**

Un paramètre lié est une valeur envoyée séparément de la requête. Un nom de colonne fait partie de la structure, que MySQL doit connaître au moment de préparer la requête. Si on le lie, il est traité comme une chaîne entre guillemets : `ORDER BY 'price'` trie sur une constante et non sur la colonne.

**Q29. Qu'est-ce qu'une liste blanche ?**

**Ta réponse corrigée :**

Une liste explicite des valeurs autorisées. Toute valeur qui n'y figure pas est refusée ou remplacée par une valeur par défaut. Ici, `$allowed = ['name' => 'name', 'price' => 'price']` : seules ces colonnes peuvent servir au tri, et le texte envoyé par l'utilisateur n'entre jamais dans la requête.

**Q30. Comment sécuriser le choix entre ASC et DESC ?**

**Ta réponse corrigée :**

Par une liste blanche aussi : on compare l'entrée à `ASC` et `DESC` et on prend `ASC` par défaut. Par exemple : `$dir = (strtoupper($_GET['dir'] ?? '') === 'DESC') ? 'DESC' : 'ASC';`. On insère ensuite `$dir`, qui vaut forcément l'une des deux valeurs sûres.

## Suite

Après tes essais, on pourra passer à la suite de la fiche.

<?php
declare(strict_types=1);

return [
    1 => ['Observation du labo', 'Suivre une recherche avec l’identifiant 1.', [
        ['Navigateur', 'Envoie GET avec id=1.'], ['PHP et PDO', 'PHP transmet la recherche à MySQL via PDO.'], ['Résultat', 'La fiche d’Ahmed Benali apparaît.'],
    ]],
    2 => ['Observation du labo', 'Refaire la recherche avec deux identifiants valides.', [
        ['id=1', 'Le serveur reçoit 1 et retourne Ahmed Benali.'], ['id=2', 'Le serveur reçoit 2 et retourne Sara Mansouri.'], ['À retenir', 'Le serveur reçoit une valeur choisie par le visiteur.'],
    ]],
    3 => ['Schéma du code', 'Repérer ce qui change entre deux recherches.', [
        ['Structure fixe', 'WHERE id = :id'], ['Valeur liée', '1 pour la première recherche, 2 pour la seconde.'], ['Résultat', 'Le modèle reste identique. Seule la fiche change.'],
    ]],
    4 => ['Schéma du code', 'Suivre la saisie dans les deux versions.', [
        ['Version vulnérable', 'La valeur est intégrée au texte de la requête.'], ['Version préparée', 'La valeur occupe l’emplacement prévu.'], ['Point de contrôle', 'Observer comment PHP construit la requête.'],
    ]],
    5 => ['Comparaison des filtres', 'Comparer les filtres sur les trois mêmes fiches fictives.', [
        ['Filtre par identifiant', 'Une seule fiche correspond.'], ['Filtre élargi', 'Les trois fiches correspondent.'], ['À observer', 'Les données sont identiques. La règle de sélection change.'],
    ]],
    6 => ['Schéma du code', 'Localiser la séparation entre le SQL et la donnée.', [
        ['Formulaire', 'Le navigateur envoie une valeur.'], ['Construction en PHP', 'Le code assemble la saisie et le texte SQL.'], ['Correction', 'PHP lie la valeur à une requête préparée.'],
    ]],
    7 => ['Portée de la recherche', 'Comparer ce que le visiteur devait voir et ce qui devient visible.', [
        ['Accès attendu', 'Une fiche, selon l’identifiant recherché.'], ['Filtre élargi', 'Des fiches supplémentaires exposent d’autres noms et adresses fictives.'], ['Limite', 'L’accès dépend des permissions du compte MySQL.'],
    ]],
    8 => ['Schéma du navigateur', 'Suivre une valeur depuis l’URL, même avec une interface simplifiée.', [
        ['Écran', 'Le formulaire peut être masqué.'], ['Requête HTTP', 'Une URL peut toujours transmettre un identifiant.'], ['Serveur', 'PHP applique les règles à toute valeur reçue.'],
    ]],
    9 => ['Observation du labo', 'Comparer 0, 1 et un identifiant positif absent comme 999.', [
        ['0', 'Rejet à la validation, statut HTTP 400.'], ['1', 'Entier lié à :id, fiche trouvée.'], ['999', 'Entier lié à :id, aucune fiche correspondante.'],
    ]],
    10 => ['Schéma du code', 'Comparer les garanties apportées par deux contrôles.', [
        ['Règle métier', 'Un identifiant étudiant doit être positif.'], ['Liaison PDO', 'Chaque valeur apparaît à la place prévue dans la requête.'], ['Autre champ', 'Un nom reste une valeur textuelle liée.'],
    ]],
    11 => ['Choix du tri', 'Suivre un choix de tri à travers une liste d’autorisation.', [
        ['Choix connu', 'Prix correspond à la colonne fixe price.'], ['Choix inconnu', 'Le serveur revient au tri par nom.'], ['Direction', 'Le serveur choisit entre les deux directions définies.'],
    ]],
    12 => ['Vérification du mot de passe', 'Comparer les deux modes d’authentification du labo.', [
        ['Mode vulnérable', 'La requête compare les deux champs saisis.'], ['Mode corrigé', 'PDO cherche le compte par son nom.'], ['Contrôle PHP', 'Compte trouvé et mot de passe incorrect donnent un refus.'],
    ]],
    13 => ['Schéma SQL', 'Distinguer les parties exécutées et les notes destinées à la lecture.', [
        ['Instructions', 'Le moteur traite la requête.'], ['Commentaire', 'Le moteur ignore la note du développeur.'], ['Valeur liée', 'Le texte transmis comme paramètre reste une donnée.'],
    ]],
    14 => ['Stockage des comptes fictifs', 'Comparer les valeurs stockées dans les deux tables du labo.', [
        ['Table en clair', 'La copie contient directement les mots de passe fictifs.'], ['Table avec hachage', 'La copie contient des empreintes.'], ['Conséquence', 'La récupération du mot de passe nécessite des essais.'],
    ]],
    15 => ['Observation du labo', 'Suivre une connexion dans le mode corrigé.', [
        ['PDO', 'Le nom lié sert à trouver le compte.'], ['PHP', 'password_verify() compare la saisie à l’empreinte stockée.'], ['Résultat', 'La connexion dépend de cette seconde vérification.'],
    ]],
    16 => ['Observation du labo', 'Réunir les résultats des deux catégories du catalogue.', [
        ['Premier SELECT', 'Informatique : id, name, price.'], ['Second SELECT', 'Accessoires : id, name, price.'], ['Tableau combiné', 'Trois colonnes, dans le même ordre.'],
    ]],
    17 => ['Provenance des lignes', 'Identifier l’origine des lignes d’un résultat combiné.', [
        ['Résultat attendu', 'La page montre les articles du catalogue.'], ['Périmètre élargi', 'Une autre source peut contribuer au tableau si le compte SQL y a accès.'], ['Conséquence', 'Le visiteur peut voir des informations hors du périmètre prévu.'],
    ]],
    18 => ['Permissions de lecture', 'Comparer le compte du labo et un compte limité au catalogue.', [
        ['Compte du labo', 'sqli_app dispose de SELECT sur sqli_lab.*.'], ['Compte limité au catalogue', 'Une autorisation limitée aux produits exclut les tables des comptes.'], ['Effet', 'MySQL applique les permissions à chaque opération.'],
    ]],
    22 => ['À essayer', 'Dans la recherche normale, saisis 1 puis 999 et regarde uniquement le message.', [
        ['1', 'Produit trouvé.'], ['999', 'Produit introuvable.'], ['Ce que tu observes', 'Le message résume la recherche en deux possibilités, sans afficher la fiche du produit.'],
    ]],
    23 => ['À essayer', 'Garde le produit 1 et choisis « Les deux conditions » à l’étape 2.', [
        ['Condition vraie', 'Produit trouvé.'], ['Condition fausse', 'Produit introuvable.'], ['Indice', 'Le produit est connu. La différence vient de la condition testée.'],
    ]],
    24 => ['À vérifier', 'Compare les messages à l’étape 2, puis saisis abc dans la recherche corrigée.', [
        ['Réponse publique', 'Un message simple peut quand même donner un indice.'], ['Validation', 'abc reçoit HTTP 400 avant l’accès à MySQL.'], ['Requête préparée', 'Un entier valide est lié à :id et reste une valeur.'],
    ]],
    25 => ['À essayer', 'Compare les essais côté serveur avec le témoin du produit 1.', [
        ['Témoin', 'PDO mesure la durée de chaque recherche.'], ['Délai MySQL', 'Les essais avec délai mesurent le temps réellement écoulé.'], ['Indice', 'Le message reste identique tandis que les durées affichées changent.'],
    ]],
    26 => ['À essayer', 'Choisis cinq essais et regarde la ligne Médiane du tableau.', [
        ['Cinq durées', 'Exemple : 1, 2, 3, 4 et 50 ms.'], ['Valeur centrale', 'Après le tri, la troisième valeur est 3 ms.'], ['Interprétation', 'Une seule mesure de 50 ms décrit mal le comportement habituel.'],
    ]],
    27 => ['À observer', 'Relance un témoin avec le même identifiant et compare les durées à celles des DevTools.', [
        ['PDO', 'Mesure effectuée côté serveur autour de la requête.'], ['Navigateur', 'Durée totale avec l’échange HTTP.'], ['Variabilité', 'La charge, le cache et le réseau peuvent faire bouger les mesures.'],
    ]],
    28 => ['À observer', 'Choisis Prix décroissant et ouvre le modèle SQL dans le résultat.', [
        ['Valeur de recherche', ':id sert à transmettre un identifiant.'], ['Colonne', 'price fait partie de la clause ORDER BY.'], ['Direction', 'DESC change l’ordre des lignes.'],
    ]],
    29 => ['À essayer', 'Dans la saisie libre, remplace price par inconnu et regarde la colonne retenue.', [
        ['Soumis', 'inconnu'], ['Valeur retenue', 'name, la colonne par défaut.'], ['Vérification', 'Le tableau s’affiche par nom.'],
    ]],
    30 => ['À essayer', 'Garde price et écris autre dans le champ direction.', [
        ['Colonne', 'price est accepté.'], ['Direction', 'autre est remplacé par ASC.'], ['Résultat', 'Les produits restent triés par prix, du moins cher au plus cher.'],
    ]],
];

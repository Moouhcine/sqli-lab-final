# Rapport d’expérimentation

Pour chacun des essais, note le statut HTTP, la requête affichée, l’exécution effective, le résultat et la durée. Complète les trois dernières colonnes d’après ta propre observation. La page de validation permet d’exporter les contrôles corrigés en Markdown.

| Scénario | Entrée testée | Attendu vulnérable | Attendu corrigé | Observé | Capture | Interprétation |
| --- | --- | --- | --- | --- | --- | --- |
| Authentification | Compte fictif valide d’A4 | Compte trouvé avec les identifiants fictifs | Recherche préparée puis vérification bcrypt | | | |
| Numérique | `id=1`, puis `id=999` | Une fiche pour le premier identifiant, aucune pour le second | Mêmes résultats pour ces deux entiers | | | |
| UNION | Catégorie `1`, puis UNION fixe | Un produit pour la catégorie 1 | Un produit pour la catégorie 1 et trois produits pour le témoin fixe | | | |
| Erreurs SQL | `Clavier de démonstration`, puis nom vide | Recherche normale et comportement public à relever dans A6 | Nom exact traité comme valeur, nom vide rejeté | | | |
| Booléen | `id=1`, puis `id=999` | Deux résultats d’existence | Deux résultats d’existence après validation de l’identifiant | | | |
| Temporel | `id=1`, cinq essais | Série de mesures SQL du témoin | Série de mesures SQL du témoin et comparaison avec l’aller-retour HTTP | | | |
| ORDER BY | `price` et `DESC`, puis colonne inconnue | Le prix décroissant trie le catalogue. Le comportement de la colonne inconnue se relève dans A9. | Prix décroissant, puis repli sur le nom pour une colonne inconnue | | | |
| IDOR horizontal (CWE-639) | Documents `101` (Alice) et `202` (Yacine) dans la session Alice | La lecture par identifiant seul retourne les deux documents | Le document d’un autre propriétaire est refusé | | | |
| Traversée de chemin (CWE-22) | `/files/public/guide.txt`, puis `/files/private/secret.txt` | Le chemin privé du bac à sable est lisible | Le chemin privé est refusé; le fichier public reste disponible | | | |
| SSRF (CWE-918) | API locale `/api/status.php`, puis `/api/metadata.php` | L’API de statut et les métadonnées fictives sont atteignables depuis le proxy | L’API de statut reste accessible; les métadonnées sont refusées | | | |
| Tentatives répétées (CWE-307) | Séquences fixes `match_last` et `no_match` | Quatre candidats fictifs sont vérifiés | La séquence s’arrête après trois échecs; le quatrième candidat n’est pas testé | | | |

## Cause commune et synthèse (Q31 à Q36)

Consulter le [cahier du TP](../REPONSES_TP.md) pour les réponses aux questions. Compléter les observations expérimentales ci-dessus avec les résultats réellement obtenus et joindre des captures lisibles.

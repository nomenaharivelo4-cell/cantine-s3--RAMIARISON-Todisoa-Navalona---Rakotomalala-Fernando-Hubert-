# Explications du code (R1 à R8)

> Ce fichier sert à **comprendre** le code avant les tests et l'oral. Chacun doit savoir expliquer toutes les lignes.
> Il n'est pas demandé par l'énoncé : vous pouvez le garder hors du dépôt Git.

## Où est chaque règle ?

| Règle | Fichier | Rôle |
|---|---|---|
| Routes | `public/index.php` | `GET /`, `POST /reserver`, `POST /annuler/@id`, et la fonction `afficher()` qui réaffiche la page |
| R1 | `src/Validation.php` → `saisies()` | nom 1 à 40 caractères (après `trim`), couverts entier 1 à 50, menu présent dans `menus` |
| R2 | `src/Validation.php` → `dates()` | format réel (`Dates::lire`), fin ≥ début, durée ≤ 5 jours |
| R3 | `src/Validation.php` → `delai()` | écart entre date du jour et premier jour ≥ 2 |
| R4 | `src/Disponibilite.php` | pour chaque jour : `SUM(couverts)` des réservations **confirmées** + demande ≤ 120 |
| R5, R6, R7 | `src/Tarif.php` | base + majoration express, remise grand groupe, arrondi |
| R8 | `src/Annulation.php` | pourcentage de remboursement, refus, mise à jour du statut |
| Enchaînement | `src/Reserver.php` | R1 → R2 → R3 → R4, calcul du montant, `INSERT` |
| Dates | `src/Dates.php` | lecture d'une date valide, écart en jours, liste des jours d'une période |
| Vérification | `tests/jeux-essai.php` | rejoue les 43 jeux d'essai (`php tests/jeux-essai.php`) |

## Comment ça marche

**Ordre des contrôles.** Dans `Reserver::traiter`, les trois premiers contrôles sont reliés par `??` :
`A ?? B ?? C` s'arrête au premier qui renvoie un message (non `null`). Chaque contrôle renvoie `null` quand tout va bien.
R4 vient après, car il demande des dates déjà valides.

**R1.** `preg_match('/^[0-9]{1,4}$/')` n'accepte que des chiffres : `abc`, `12,5` et `-3` sont refusés. On vérifie la longueur avant de convertir en entier. `mb_strlen` compte les caractères, pas les octets (important pour « é »).

**R2.** `DateTimeImmutable::createFromFormat('!Y-m-d', ...)` lit la date, mais PHP « corrige » `2026-02-30` en `2026-03-02`. On compare donc `->format('Y-m-d')` avec le texte d'origine : s'ils diffèrent, la date n'existe pas. La durée est `écart + 1` (premier et dernier jour compris).

**R3.** `Dates::ecart(dateJour, début) < 2` → refus. Début le 03-03 : écart 1, refusé. Début le 03-04 : écart 2, accepté.

**R4.** `Dates::jours()` donne chaque jour de la période. Pour chacun, la requête somme les couverts des réservations `statut = 'confirmee'` dont la période contient ce jour (`date_debut <= jour AND date_fin >= jour`). Le `statut = 'confirmee'` est ce qui fait que les annulées ne comptent pas.

**R5, R6, R7.** Dans `Tarif::montant` :
1. `repas = couverts × jours`, `base = repas × prix`.
2. Écart de 2 à 4 : `base += intdiv(base × 10, 100)`.
3. Repas ≥ 100 : `montant -= intdiv(montant × 10, 100)` (sur le montant **après** majoration).
4. Arrondi : `intdiv(montant + 99, 100) × 100`. Vérification : 4 950 → 5 049 → 50 → 5 000 ; 5 000 → 5 099 → 50 → 5 000 ; 5 001 → 5 100 → 51 → 5 100.

Exemple de l'énoncé (zébu, 21 × 5, écart 2) : 472 500 + 47 250 = 519 750 ; − 51 975 = 467 775 ; arrondi 467 800.

**R8.** Écart ≥ 7 → 100 % ; ≥ 3 → 50 % ; sinon 0 % ; négatif → refus. Remboursement = `intdiv(montant × pourcentage, 100)`. On fait un `UPDATE` (jamais de `DELETE`) et le montant d'origine reste.

**Sécurité.** Toutes les requêtes SQL sont préparées (`prepare` + `execute`), l'affichage passe par `htmlspecialchars` dans la vue. Aucune lecture de l'horloge : la date du jour vient du formulaire.

## Brouillon de réponses aux questions de réflexion

> À **reformuler avec vos mots** avant de les copier dans `NOTES.md`.

**Niveau 1**
1. Les contrôles du navigateur se contournent : on peut envoyer une requête directement avec un outil comme `curl`, désactiver le JavaScript ou modifier le HTML. Seul le serveur est fiable. De plus, ici les champs sont volontairement en texte libre.
2. La règle est dans la requête SQL de `Disponibilite::dejaReserves` (`statut = 'confirmee'`). Si on l'oubliait, Mme Hanta verrait des jours « complets » à cause de réservations annulées, et refuserait des clients alors que la cuisine a de la place (ex. N1-22 serait refusé à tort).
3. L'ordre fixe rend le message prévisible : un seul refus s'affiche, toujours le même pour la même saisie. Exemple : couverts « 99 » (R1) et fin avant début (R2) → c'est R1 qui s'affiche. Cela évite aussi de faire une requête de disponibilité sur des dates qui n'ont pas de sens.

**Niveau 2**
1. Les flottants sont stockés en binaire et 0,1 n'est pas représentable exactement : en PHP, `0.1 + 0.2 == 0.3` donne `false` (le résultat vaut 0.30000000000000004). Pour de l'argent, de petites erreurs s'accumuleraient. Avec des entiers en Ariary, les calculs sont exacts.
2. Avec un `DELETE`, on perdrait par exemple l'historique (qui avait réservé, le montant payé), la date d'annulation et le remboursement versé. Les places libérées sont de toute façon gérées par le statut.
3. Avec la date en paramètre, les tests sont reproductibles (le résultat ne change pas d'un jour à l'autre) et on peut tester des situations passées ou futures (limites de 2, 7 jours...) sans changer l'horloge de la machine.

## Ce qu'il reste à faire de votre côté

- Lancer `composer install`, `php bin/init-db.php`, `composer start` et passer les jeux d'essai à la main sur la page.
- Remplir `NOTES.md`, les journaux (`journal/`) et **déclarer l'usage de l'IA** dans `journal-ia-ETU<numéro>.md` (obligatoire, sinon note négative).
- Créer le dépôt, faire un commit par tâche, poser les étiquettes `niveau-1` et `niveau-2` (voir `AIDE-GIT.md`).

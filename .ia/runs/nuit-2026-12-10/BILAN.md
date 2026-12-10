# Nuit du 2026-12-10 — yamo (web)
Branche : nuit/2026-12-10 (depuis main@a5b1aec0)
État : terminée avec réserves

## Ce qui attend votre attention

- **Branche `nuit/2026-12-10`, rien de poussé.** À relire, puis à fusionner dans `main` (ou à jeter) d'un seul geste.
- **Délai de réponse (point 2)** : 48 h par défaut (back-office, « Délai de réponse à une réservation »). Les
  réservations déjà en base n'ont pas d'échéance : rien n'expire d'un coup. **Le client n'est pas prévenu** quand sa
  réservation expire faute de réponse : à trancher. Après `ddev artisan booking:reset --force`, les demandes de démo ont
  une échéance à venir (6 à 45 h).
- **Deux migrations additives appliquées en local** : `settings.answer_hours`, `bookings.answer_due_at` et
  `answer_reminded_at`.
- **Reçu et calendrier (6, 8)** : des liens signés de 30 jours, non révocables, ouverts dans Safari (aucun changement de
  l'app). Le reçu n'a que les noms affichés (ni e-mail ni téléphone). Pas de PDF : il faudrait une dépendance.
- **Rien n'a été vu dans l'app** (simulateur non utilisé) : à regarder — les périodes (3 boutons, 4 côté hôte), la
  seconde pastille en tête de page, les aides de prix, les entrées « Ajouter au calendrier » / « Reçu ».
- **Filtre « Statut »** : il ne propose plus que les statuts de la période choisie (« Refusée » n'est que sous
  « Annulées »).

## Fait

Les neuf points demandés (1, 2, 4, 5, 6, 7, 8, 9, 10), chacun avec sa décision au registre et ses tests ; détail et
commits dans le contrat `specs/2026-12-10-reservations-ameliorations.md`.

- **10** « Annulées » à part (`6ebfdf3e`) · **5** échéance en tête de page (`1fff0251`) · **4** le client en une ligne
  dans « Accepter / Refuser » (`efe63626`, `0f6c760b`) · **2** délai de réponse (`428eea67`) · **1** « À répondre » et
  le résumé du jour (`ba59ed35`) · **9** prix détaillé dans « Réserver » (`51a4cfa2`) · **7** instructions d'arrivée
  (`b14b7ce5`) · **6, 8** calendrier et reçu (`bf373d4a`).
- Preuves : suite web **1243 tests verts** ; trois vérifications indépendantes **GO** (`qa-1`, `qa-2`, `qa-3` dans ce
  dossier), sans bloquant ni majeur ; contrôles sur la base MariaDB locale (listes, formulaire, reçu, `.ics`).
- Réserves mineures des QA traitées : tests de la note et de « Identifié » ; lignes du `.ics` pliées à 75 octets ;
  apostrophe typographique.

## Reste à faire

- Rien des points demandés. En suspens, à décider de jour : prévenir le client d'une expiration faute de réponse ; un
  PDF pour le reçu ; un total calculé en direct dans « Réserver » (changement de l'app) ; les instructions d'arrivée
  dans l'e-mail de la veille.

## Décidé seul

- Voir « Ce que j'ai décidé seul » du contrat (une ligne par point) ; les choix structurants : l'échéance de réponse
  fixée à l'envoi (pas recalculée), « À répondre » comme période plutôt qu'un écran, le reçu en page imprimable sur lien
  signé plutôt qu'en PDF.
- `storage/junit.xml` (rapport des tests, régénéré à chaque passage, jamais commité) n'est pas compté comme du travail
  non commité : la nuit a été ouverte malgré lui.

## Défauts trouvés

- Les réponses des liens signés posent des cookies de session (routes du groupe `web`) : sans effet, noté.
- Le filtre `period=answer` est accepté sur « Mes réservations » si on l'envoie à la main (non proposé) : sans effet.
- `.ia/context/project.md` : les numéros de ligne cités pour `composer.lock` ont bougé (Laravel v13.42.0 est à la ligne
  2625, Filament v5.11.3 à la ligne 1452) ; les versions, elles, sont justes.

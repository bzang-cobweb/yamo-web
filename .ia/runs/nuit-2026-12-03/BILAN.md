# Nuit du 2026-12-03 — Stay (web)
Branche : nuit/2026-12-03 (depuis main@a2270495)
État : terminée avec réserves

## Ce qui attend votre attention
- **Lecture de « par son propriétaire »** : j'ai retenu que c'est l'équipe (vous, au back-office) qui valide un paiement ;
  pas d'auto-déclaration par le propriétaire de l'offre. À confirmer.
- **Prix et devises** : le prix d'un abonnement est un seul nombre par type (offre, partenaire), compris dans la devise
  du pays de l'offre ou du partenaire. Avec des pays de devises différentes, il faudra un prix par pays.
- **Rien n'est poussé ni fusionné** : la branche `nuit/2026-12-03` est à relire, puis à fusionner dans `main`.
  Migrations à jouer : `2026_12_13_090000_add_subscription_settings`, `2026_12_13_100000_create_subscriptions_table`,
  puis le seeder des permissions (`AuthDatabaseSeeder`) pour `subscriptions.view` et `subscriptions.update`.
- **Pas vu dans l'app** : le compteur orange, le message de « Prolonger » et les notifications ne sont vérifiés que par
  les tests (rien envoyé depuis le simulateur).

## Fait
- **Abonnements** (contrat `specs/2026-12-03-abonnements.md`, décision `2026-12-03-abonnements`) :
  - module `Subscription`, table `subscriptions`, référence `STAY-XXXXXX` ;
  - « Prolonger » d'une offre et d'un partenaire (nouvelle route) passe par un abonnement : gratuit (prix non réglé),
    prolongé tout de suite ; payant, en attente, notification avec montant, référence et instructions, compteur orange
    sur la carte ;
  - back-office « Paiements › Abonnements » : valider (moyen, référence de la transaction) ou refuser (motif), le
    propriétaire prévenu ; nombre en attente dans le menu ;
  - réglages « Abonnements » : prix offre, prix partenaire, instructions de paiement (fr, en, de) ;
  - permissions `subscriptions.view`, `subscriptions.update` (rôle admin).
- Preuves : 1132 tests passent ; vérification indépendante GO (`.ia/runs/nuit-2026-12-03/qa-abonnements.md`), ses deux
  mineurs traités (verrou à la validation et au refus ; traductions des permissions vérifiées présentes).
- Commits : 7da61ee1, 915e7e96, puis le correctif du verrou et ce bilan.

## Reste à faire
- Annuler une demande en attente depuis l'app ; relancer un propriétaire qui ne paie pas ; expirer une vieille demande.
- Un prix par pays ou par durée ; la validation automatique par une API de paiement mobile.

## Décidé seul
- Voir « Ce que j'ai décidé seul » dans `specs/2026-12-03-abonnements.md` (module à part, notifications, compteur,
  groupe « Paiements », pas d'annulation).

## Défauts trouvés
- `vendor/bin/pint --test` échoue sur 13 fichiers déjà présents avant la nuit (`packages/form/`,
  `tests/Concerns/MakesFormUploads.php`, `tests/Feature/Form/`), hors de ce chantier : noté, non corrigé.

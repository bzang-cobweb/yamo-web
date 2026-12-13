RAPPORT QA — nuit 2026-12-13 (ee18fc3a, 932b73e0)
Go : oui
Base du verdict : suite complète rejouée (`ddev artisan test --compact`) : 1266 passés, 9737 assertions, 0 échec. FreePlanByDefaultTest + SubscriptionOncePerTargetTest rejoués seuls : 7 passés, 34 assertions. Relecture du diff (HasSubscriptions, SubscriptionService, migration, formulaire/table Filament, traductions) et des chemins d'appel (OfferService::changeStatus/duplicate, PartnerService::accept, SubscriptionExtendForm, ExtendAction, MyPartnerController, OfferController, factories).
Ne couvre pas : rendu réel du back-office dans un navigateur ; migration jouée sur MariaDB (rollback relu, non exécuté) ; seeders de démo exécutés (relus seulement) ; revue des traductions en/de.

Bloquants : 0

Majeurs : 0

Mineurs : 4
- Critère 1 : le champ `once_per_target` du formulaire Filament et la colonne de la liste n'ont pas de test Livewire propre (seul le défaut `false` est vérifié) ; le code est correct à la lecture.
- Hook `saved` : `wasRecentlyCreated` reste vrai sur la même instance pour ses sauvegardes suivantes, donc une requête `doesntExist` supplémentaire par sauvegarde d'une offre ou d'un partenaire publié, créé dans la même requête. Aucune boucle : l'abonnement est créé par `target()` (autre instance), `extendDisplay` ne change pas `status`, et la garde « aucun abonnement » coupe toute répétition. Sans conséquence fonctionnelle.
- Effet de bord assumé : les factories créent offres et partenaires publiés par défaut ; avec une formule gratuite existante en base, ils prennent la formule d'office (un test a dû être réordonné). Les seeders DemoSeeder ne créent ni formule ni abonnement, donc pas d'impact. Les futurs tests devront créer la formule gratuite après les cibles.
- Décisions : cohérentes avec le code (colonne, filtre sur VALIDATED, plus longue formule, sans auteur ni notification, republication sans effet, pas de reprise des données existantes). Le corollaire signale que la page « Tarifs » est à revoir ; ExtendAction masque « Prolonger » quand plansFor est vide (cible ayant épuisé ses formules « une seule fois ») : cohérent mais à garder en tête.

Chemins de publication vérifiés : API publish (changeStatus → update), back-office Filament (save), PartnerService::accept, création directe en publié, duplication (copie en DRAFT, aucun déclenchement), restauration après suppression douce (statut inchangé, rien). Cas limites : cible sans pays ou sans formule gratuite, formules inactives, autres pays et autre type ignorés, demande refusée ou en attente non comptée.

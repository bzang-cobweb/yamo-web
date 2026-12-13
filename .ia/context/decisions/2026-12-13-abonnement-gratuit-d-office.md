# `2026-12-13` — L'abonnement gratuit d'office, à la publication

Remplace (en partie) : 2026-12-05-sans-abonnement-gratuit.md (« ne plus affecter l'abonnement gratuit par défaut »)

- **Type** : décision
- **Question posée** : « lors de la création d'un partenaire ou d'une offre, on sélectionne par défaut l'abonnement
  gratuit (prix à 0) s'il existe. autrement le laisser sélectionner un abonnement dans la page de détail comme
  actuellement » (humain, chat du 2026-12-13) ; plan proposé puis validé (« Commit, push et nuit »).
- **Décision** : quand une offre devient publiée, ou un partenaire accepté (statut publié), et qu'il n'a encore aucun
  abonnement (quel que soit son statut), il prend la formule gratuite (prix 0) active de son type et de son pays — la
  plus longue s'il y en a plusieurs. Elle est validée aussitôt, comme toute formule gratuite : l'affichage commence le
  jour même pour sa durée, sans alerte. Sans formule gratuite, rien ne change : le propriétaire choisit sur la page de
  détail. Dépublier puis republier ne la redonne pas.
- **Décidé seul (nuit)** :
  - le moment est la publication (offre) et l'acceptation (partenaire), pas la création du brouillon ni la proposition :
    un brouillon ou un partenaire en examen est invisible, ses mois gratuits seraient perdus (recommandation faite à
    l'humain le 2026-12-13, sans objection) ;
  - la règle vit dans le trait `HasSubscriptions` (événement `saved` quand le statut change ou à la création), donc
    tous les chemins sont couverts : l'app, le back-office, une offre créée directement publiée ;
  - l'abonnement pris d'office n'a pas d'auteur (`user_id` nul) : personne ne l'a demandé ; comme toute formule
    gratuite, il n'écrit rien dans la conversation d'abonnement ;
  - une offre ou un partenaire déjà publié avant ce changement, sans abonnement, ne le reçoit qu'à son prochain passage
    au statut publié (aucune reprise des données existantes).
- **Portée** : `SubscriptionService::grantFreePlan`, `HasSubscriptions::bootHasSubscriptions`, tests
  (`FreePlanByDefaultTest`, `OfferVisibilityApiTest`, `SubscriptionOncePerTargetTest`).
- **Corollaires** : avec une formule gratuite « une seule fois » (décision 2026-12-13-formule-une-seule-fois), le
  propriétaire choisit une formule payante à l'échéance. La page « Tarifs » dit toujours « Un abonnement payé et validé
  pour être affiché » : à revoir si une formule gratuite est proposée.
- **Tranché par** : humain (le principe) ; session de nuit (les points « Décidé seul »).

# `2026-12-20` — Back-office : les messages avec l'équipe dans un panneau à droite, la réponse en bas

- **Type** : décision
- **Question posée** : « en backoffice, ouvrir les messages dans un offcanvas à droite », « pareil pour les messages des
  abonnements », « pareil pour tous les messages avec l'équipe en backoffice », « le champ votre réponse peut se mettre
  dans le footer du offcanvas au dessus de son bouton répondre ? », « oui fais-le pour les deux et pour tous les autres
  comme validation partenaire », « enlever la section message vu qu'on a le bouton au header qui l'ouvre » (humain, chat
  du 2026-12-20).
- **Décision** : toute action « Messages » du back-office passe par `App\Filament\TeamMessages::configure()` : panneau à
  droite, pied fixe avec « Répondre », le fil qui défile et le champ « Votre réponse » épinglé juste au-dessus du bouton
  (règle CSS posée par `AdminPanelProvider`, Filament ne met que des boutons dans le pied). Aujourd'hui : signalement,
  abonnement pris, et — nouveau — la validation d'un partenaire (fiche du partenaire, réponse de l'équipe à tous ses
  membres, signée « Stay » dans le fil). La fiche d'un abonnement n'a plus de section « Messages ».
- **Portée** : une nouvelle action « Messages » avec l'équipe suit la même règle.
- **Tranché par** : humain.
- **Étendu** (« en fait en backoffice ouvrir tout ce qui est en modale en offcanvas », « à droite ») : toute action du
  back-office qui ouvre une fenêtre (formulaire, confirmation, messages) s'ouvre dans un panneau à droite
  (`Action::configureUsing` dans `AdminPanelProvider`).

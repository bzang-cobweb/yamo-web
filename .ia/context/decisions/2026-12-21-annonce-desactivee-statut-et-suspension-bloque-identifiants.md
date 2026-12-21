# `2026-12-21` — « Désactivée par l'équipe » est un statut d'annonce ; un compte suspendu bloque son e-mail et son numéro

- **Type** : décision
- **Question posée** : « comment une annonce est désactivée et le membre peut-il la réactiver ou contourner ? », puis
  « la suspension d'un compte doit empêcher la création d'un compte avec le même email et ou numéro. la désactivation
  d'une annonce doit être un statut comme (publié, brouillon, ...) et ce statut ne peut pas être changé par le membre.
  une annonce dans ce statut ne peut être dupliquée et n'apparaît pas dans la liste des annonces éligibles dans un
  pack. donc on la supprime aussi du pack si elle y est déjà » (humain, chat du 2026-12-21).
- **Décision** : statut d'annonce `deactivated` (« Désactivée par l'équipe »), posé et levé par l'équipe seule ; le
  membre ne peut ni changer ce statut, ni dupliquer l'annonce, ni la prolonger, ni la mettre dans un pack ; elle est
  retirée d'office de ses packs et n'apparaît plus parmi les annonces éligibles ; réactivée, elle repasse publiée, hors
  pack. Un compte suspendu bloque son e-mail et son numéro : aucune inscription avec l'un ou l'autre.
- **Motif** : fermer les contournements (republier, dupliquer, payer la mise en avant d'une annonce retirée, se
  réinscrire pendant une suspension).
- **Portée** : contrat `specs/2026-12-21-mesures-d-un-signalement.md`, mis à jour ; il attend sa validation.
- **Tranché par** : humain.
- **Corollaire** (« ce nouveau statut n'est pas visible quand le membre sélectionne un statut pour son annonce »,
  humain, 2026-12-21) : le champ « Statut » du formulaire ne propose jamais « Désactivée par l'équipe » ; pour une
  annonce désactivée, il est en lecture seule ; le filtre de « Mes annonces » ne le montre que si le membre en a une.

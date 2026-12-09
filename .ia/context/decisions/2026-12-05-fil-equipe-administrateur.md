Remplacée en partie par : 2026-12-09-validation-par-le-membre.md
Remplacée en partie par : 2026-12-09-back-office-nom-app.md

# `2026-12-05` — Dans le fil d'un partenaire, les étapes de l'équipe sont signées « Administrateur »

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « la notification partenaire accepté doit afficher
  administrateur dans le fil des messages ».
- **Ce qui est retenu** :
  - dans le fil d'un partenaire, une étape d'un statut sans auteur enregistré (l'équipe : « Partenaire accepté »,
    « Partenaire refusé », un ajout ou une modification au back-office) a pour auteur « Administrateur », sans photo ni
    page, comme un compte du back-office (décision 2026-12-04-acteur-administrateur) ;
  - `ActorData::administrator()` porte ce « Administrateur » ; `forNotification()` s'en sert ;
  - posé par `AddPartnerToNotificationThread` sur le suivi servi ; rien n'est enregistré : le destinataire des
    prochaines notifications (l'auteur de la dernière action depuis l'app) ne change pas.
- **Motif** : la bulle dit qui a validé, comme les autres bulles du fil.
- **Portée** : `ActorData`, `AddPartnerToNotificationThread`, `PartnerThreadTest`. Aucun changement de l'app.

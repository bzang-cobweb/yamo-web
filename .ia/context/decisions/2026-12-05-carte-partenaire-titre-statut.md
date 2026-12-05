# `2026-12-05` — Une carte de partenaire s'appelle « Partenaire », suivi de sa pastille

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « renommer Partenaire en validation en partenaire
  [Statut] » ; question : « Partenaire » suivi de la pastille, pour quelles cartes ? réponse : « All partner cards ».
- **Ce qui est retenu** :
  - dans « Notifications », la carte d'une notification d'un statut de partenaire (en validation, accepté, refusé,
    ajouté, modifié) a pour titre « Partenaire » (la traduction de `notify.filter_type`), suivi de la pastille de son
    statut (« En validation », « Validé », « Refusé »), comme « Abonnement [Refusé] » ; son texte dit l'action ;
  - les étapes du fil gardent leur détail (« Partenaire ajouté », « Partenaire modifié »…, `step()`), et l'e-mail son
    sujet ;
  - une migration renomme le titre enregistré des notifications déjà envoyées, dans la langue de leur destinataire ; le
    retour arrière recalcule l'ancien titre ;
  - « Message » et « Partenaire invitation » gardent leur titre.
- **Motif** : la pastille dit déjà le statut ; le titre ne le répète pas.
- **Portée** : `PartnerNotification` (`cardTitle()`), `PartnerNotificationFilter` (`title()`, `step()`), migration
  `2026_12_10_110000_retitle_partner_status_notifications`, tests du module Partner. Aucun changement de l'app.

# `2026-12-17` — « Annuler l'invitation » : un formulaire en panneau

- **Type** : décision
- **Question posée** : « faire un formulaire dans un panel pour annuler une invitation » (humain, chat du 2026-12-17).
- **Décision** : le lien rouge « Annuler l'invitation » d'une carte de « Invitations en attente » ouvre un panneau, à la
  hauteur de son contenu, au lieu d'une confirmation : « Annuler l'invitation » dans la barre, le contact invité, « La
  personne ne pourra plus l'accepter. Vous pourrez l'inviter à nouveau. », puis « Annuler l'invitation » en rouge.
  Envoyé, le panneau se ferme avec la liste des invitations qui le porte, et « Membres » est relu (son lien et son
  nombre).
- **Remplace** : la confirmation de la carte (décision 2026-12-13-annuler-invitation-sur-la-carte, pour la confirmation ;
  le lien rouge reste).
- **Mécanisme** : `PartnerInvitationCancelForm` (`partner.invitation.cancel`, `manageMembers`, invitation ouverte ;
  suite `close`), `PartnerInvitationsListing::item()` (`form`, `opens_in: sheet`) ; texte `invitation.cancel_text`
  (fr, en, de). Aucun changement d'app.
- **Portée** : serveur ; test `PartnerInvitationTest`.
- **Tranché par** : humain.

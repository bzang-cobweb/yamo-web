# `2026-12-13` — Une invitation reçue : un formulaire en panneau, « Accepter » et le lien « Refuser »

Remplace (en partie) : 2026-12-13-invitation-recue-en-panneau.md (le sous-menu de l'invitation en panneau)

- **Type** : décision
- **Question posée** : « faire un formulaire qui ouvre un panel avec une hauteur adaptée pour une invitation reçue avec
  un bouton accepter qui soumet le formulaire et un lien refuser, le logo du partenaire, son titre » (humain, chat du
  2026-12-13).
- **Décision** : dans « Invitations reçues », toucher une invitation ouvre le formulaire `partner.invitation.accept` dans
  un panneau à la hauteur de son contenu :
  - en tête le logo du partenaire, entier, dans un carré arrondi (sans logo, l'icône d'image vide), son nom dessous, puis son
    slogan s'il en a un (« mettre le slogan s'il y'en a », même chat) ; le panneau titré « Devenir membre », puis « Invitation reçue » (« renommer le titre du panel par invitation reçue », chat du 2026-12-14) ;
  - ce que l'accepter implique : « En acceptant de devenir membre, vous lirez ses messages et ses membres
    verront votre nom, votre e-mail et votre téléphone. » (formulation demandée le 2026-12-14) (e-mail et téléphone ajoutés, même chat ; ils les voient en entier depuis la
    décision 2026-12-13-membre-coordonnees-entieres) ; le bouton « Accepter », qui envoie le formulaire, dans le contenu et
    pas dans la barre du bas (« pas de submit button au footer mais dans le contenu », même chat) ;
  - le lien rouge « Refuser », envoyé après confirmation.
  Envoyé, le panneau se ferme, le message s'affiche et la liste se recharge. Le sous-menu `invitations.{id}` reste pour
  les liens déjà envoyés.
- **Mécanisme** : serveur — `PartnerInvitationAnswerForm` sert `avatar` (forme `square`) et `after_submit` (« Refuser ») ;
  la ligne de la liste sert `form`, `record`, `opens_in: sheet`. App — `FormAvatarHeader` sait la forme `square`
  (réutilisable pour tout logo). Le formulaire « Refuser » seul (`partner.invitation.decline`) ne change pas.
- **Portée** : serveur (`PartnerInvitationAnswerForm`, `ReceivedInvitationsMenu`, `Form::avatar` doc, test) ; app
  (`FormAvatarHeader`, type `FormAvatar`). Changement d'app demandé par l'humain.
- **Tranché par** : humain.

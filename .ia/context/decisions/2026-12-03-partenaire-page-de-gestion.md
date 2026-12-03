Remplacée en partie par : 2026-12-03-messages-sans-modifier.md (« Modifier » retiré du menu)

# `2026-12-03` — La page des messages d'un partenaire est sa page de gestion

- **Type** : décision
- **Complète** : 2026-12-03-mes-partenaires-carte-vers-messages.md
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « La page de détail d'un partenaire c'est la page que
  tous les membres vont voir. J'aimerais ouvrir une autre page pour les user_partners mais je ne sais sur quelles
  informations » ; proposition : faire de la page de ses messages (déjà ouverte par la carte) sa page de gestion, avec un
  encadré en tête (statut, période, vues et clics) et les actions dans son menu ; réponse : « Oui, fais-le ».
- **Ce qui est retenu** :
  - Pour un compte rattaché au partenaire, `AddPartnerToNotificationThread` sert en tête (`boxes`, `position: top`) :
    la pastille du statut (« En validation », « En ligne »…), « 40 vues · 3 clics », puis sa période d'affichage
    (« Affiché du … au … », « Affiché à partir du … », « Affiché jusqu'au … », « Affichage terminé le … » ; sans dates,
    rien). Textes `partner::partner.member.period.*` (fr/en/de).
  - Menu ⋮ : Info (sa fiche publique, en panneau), Membres, « Modifier » (administrateur : le formulaire du partenaire,
    en panneau), Dernières modifications. Les statistiques détaillées restent dans « Statistiques » du menu des cartes ;
    l'encadré en donne les chiffres. Pas de « Voir la page publique » en plus : « Info » montre la même fiche.
    « Supprimer » reste sur la carte (une entrée de menu ne sait pas envoyer).
  - Un partenaire sans fil (créé au back-office, comme ceux de la démo locale) : la carte ouvre sa page publique.
    Un partenaire ajouté depuis l'app a son fil dès sa création (`PartnerSubmitted`).
- **Motif** : la demande ; tout servi par le serveur, rien à redéployer dans l'app.
- **Portée** : web (`AddPartnerToNotificationThread`, textes `partner`, `PartnerThreadTest`). Rien dans l'app.
- **Tranché par** : l'humain (accord dans le chat) ; le contenu exact de l'encadré, Info au lieu de « Voir la page
  publique », le repli sans fil : décidés seuls.

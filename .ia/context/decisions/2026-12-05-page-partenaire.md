Remplacée en partie par : 2026-12-05-page-partenaire-sans-pastilles.md
Remplacée en partie par : 2026-12-05-lien-validation.md
Remplace en partie : 2026-12-03-mes-partenaires-carte-vers-messages.md

# `2026-12-05` — La page d'un partenaire, comme le profil : Informations, Messages, Abonnement

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « faire une autre page de détail partenaire uniquement
  accessible aux user_partners qui comprend un menu avec les liens : informations (une page avec les liens sur 2 lignes,
  chaque lien est une étape du formulaire), messages (la notification de type partenaire), abonnement (la notification
  de type abonnement) » ; « mettre le lien vers cette nouvelle page de détail dans les cards partenaires » ; « présenter
  la page comme la page profil avec les statuts avant le menu liens ». Deux ajouts génériques à l'app proposés et
  acceptés (« Oui, ces deux ajouts ») ; deuxième ligne d'un lien d'« Informations » : « Les valeurs actuelles ».
- **Ce qui est retenu** :
  - la page est un sous-menu du profil servi par le serveur : `partner.{id}` (`/profile/menu/partner.12`), et
    « Informations » `partner.{id}.info` ; Auth a un registre `ProfileSubMenus` où un module s'inscrit par préfixe
    (Auth ne connaît pas les partenaires) ;
  - réservée aux comptes rattachés (`partner_user`, règle `PartnerPolicy::space`, 404 sinon) ;
  - en-tête servi (`header` : image, titre, ligne, pastilles), présenté comme le profil : le logo, le nom, la ligne de
    sa carte, puis ses deux pastilles (décision 2026-12-05-deux-pastilles), avant les liens ;
  - « Informations » (administrateur seulement, comme « Modifier ») : une étape du formulaire par lien, son libellé et
    ses valeurs actuelles en deuxième ligne (« Chez Awa · Le goût du Wouri ») ; chaque lien ouvre `PartnerForm` sur
    cette étape seule, l'étape dans l'enregistrement (`record` = `12.contact`, la langue de saisie avant), titré du nom
    de l'étape, envoyé à `PATCH /v1/partners/12/contact` (une adresse sans requête, la seule que l'app accepte) ; la
    validation d'une étape reçoit le même enregistrement ; l'envoi ne modifie que les champs de l'étape, et le logo
    seulement par l'étape qui l'a ;
  - « Messages » : la dernière notification de son fil, le nombre de non lus en deuxième ligne ; sans fil, pas de lien ;
  - « Abonnement » : son fil d'abonnement, une fois validé, pour qui le gère (comme la carte) ; la pastille d'affichage
    en deuxième ligne ; sans notification d'abonnement, pas de lien ;
  - la carte de « Mes partenaires » ouvre cette page (avant : ses messages) ; « Voir », « Modifier », « Prolonger »,
    « Abonnement » et « Supprimer » restent dans son menu ⋮.
  - App : un lien de menu sert aussi `link` (un écran tel quel) et `form` avec `record` et `params` ; un sous-menu
    peut servir `header` ; une carte peut ouvrir un sous-menu servi (`ITEM_LINK` accepte `/profile/menu/<nom>`, avant
    seules les fiches et les notifications : la carte ouvrait « Modifier » à la place).
- **Motif** : un seul endroit pour gérer son partenaire, présenté comme le profil ; le serveur décrit tout, l'app
  reste générique.
- **Portée** : `ProfileSubMenus`, `ProfileMenuService`, `PartnerSpaceMenu`, `PartnerPolicy::space`, `PartnerForm`
  (étape seule), route `partners.update` (`{section?}`), `PartnerRequest`, `MyPartnerController::update`, `PartnerService::change`, `MyPartnerListing`, traductions
  `partner::partner.space` ; app : `ProfileMenuLinks::menuHref`, `ProfileSubMenuScreen`, `ITEM_LINK`, types. Nouvelle version de
  l'app nécessaire.
- **Corollaires** : une app plus ancienne ignore `header` et les liens `link` (le lien sans cible connue est ignoré) ;
  elle ouvre « Informations ».
- **Tranché par** : humain

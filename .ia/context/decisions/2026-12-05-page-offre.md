Remplacée en partie par : 2026-12-05-page-offre-titre.md
Remplacée en partie par : 2026-12-05-page-offre-etapes.md
Remplace en partie : 2026-11-22-logements-carte-vers-fiche.md (la carte ouvre la fiche), 2026-11-21-actions-en-menu.md (le menu de la carte d'une offre), 2026-12-04-barre-fiche-sans-proprietaire.md (« Retirer » sur la carte), 2026-11-23-publier-depublier-menu.md (où sont « Publier » et « Dépublier »), 2026-12-03-prolonger-offre.md (où est « Prolonger »), 2026-12-04-page-abonnement.md (« Abonnement » depuis la carte), 2026-12-02-menu-carte-sans-demandes-recues.md (le menu de la carte)

# `2026-12-05` — La carte d'une offre ouvre sa page, sur le modèle de la page d'un partenaire

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « en mode nuit, appliquer la même structure mes partenaires
  sur mes offres (cards, page de détail, ... ) ». Tranché par : session de nuit (contrat
  `specs/2026-12-05-mes-offres-comme-mes-partenaires.md`, non validé).
- **Ce qui est retenu** :
  - la carte de « Mes offres » ouvre la page de l'offre (`/profile/menu/offer.{id}`) ; plus de menu ⋮ ni d'« Éditer » ;
    elle garde sa photo en haut, son statut sur la photo, son affichage, sa note, ses vues, ses favoris, son adresse, son
    prix et ses compteurs (demandes en attente, notifications non lues) ;
  - la page (`OfferSpaceMenu`, sous-menu du profil `offer`), pour le propriétaire seul (règle `update`, un domaine actif ;
    sinon 404) : en tête sa photo (sinon l'icône d'image manquante), son titre, sa ligne de type sur une ligne ;
    « Informations » (le formulaire de l'offre, entier), « Calendrier » (ses demandes en attente en deuxième ligne, ouvert
    sur la première à traiter), « Abonnement » (publiée : le même lien que la page d'un partenaire), « Statistiques »
    (`offer.{id}.stats` : vues, clics, favoris, note) ;
  - menu ⋮ : « Voir la page publique », « Publier » (brouillon) ou « Dépublier » (sans demande en cours), la page relue ;
    « Retirer » (sans demande en cours), en rouge, après confirmation, retour à « Mes offres » ;
  - en bas : « Prolonger l'abonnement », ou « Choisir un abonnement » sans dates encore, quand c'est proposé ;
  - le lien « Abonnement » d'une page est domicilié dans `ExtendAction::pageTarget()`, partagé avec la page d'un
    partenaire ; `ExtendAction::apply()` (les entrées de menu des cartes) disparaît, plus aucune carte ne s'en sert.
- **Motif** : une offre se gère comme un partenaire, d'une seule page ; la carte se lit, la page agit.
- **Écarts assumés** : pas de « Membres », de « Validation » ni d'« Historique » (rien d'équivalent pour une offre) ;
  « Informations » ouvre le formulaire entier (enregistrer une seule étape effacerait les autres valeurs et les photos) ;
  pas de lien « Demandes » sur la page (un lien de page n'ouvre pas les notifications filtrées sans nouvelle capacité de
  l'app) : le calendrier et les compteurs de la carte y mènent ; la photo, ronde, est réduite dans l'en-tête.
- **Portée** : `OfferSpaceMenu`, `OfferServiceProvider`, `OfferListing`, `ExtendAction`, `PartnerSpaceMenu`, traductions
  fr/en/de (`offer.space`), tests (`OfferSpaceApiTest`, `OfferApiTest`, `OfferCalendarApiTest`, `OfferVisibilityApiTest`,
  `SubscriptionTest`). Aucun changement de l'app ; une app sans l'écran de page servie perd les actions de la carte (comme
  pour les partenaires).

# `2026-12-11` — Partager une offre sur WhatsApp, depuis sa page

- **Type** : décision
- **Question posée** : point 1 des propositions pour « Mes offres », retenu par l'humain dans le chat le 2026-12-11
  (« tous les points en mode nuit excepte le 11 »).
- **Décision** : « Partager sur WhatsApp » dans le menu ⋮ de la page d'une offre, quand les autres peuvent ouvrir sa
  fiche (`isViewableByOthers` : publiée, du pays, auteur identifié). Le lien `https://wa.me/?text=…` ouvre WhatsApp avec
  « « <titre> » sur Stay : <lien> », où le lien est `/open/offers/<id>` (il ouvre la fiche dans l'app, comme les liens
  des e-mails).
- **Motif** : la demande ; WhatsApp est le canal de partage du pays. Un lien `https` s'ouvre déjà depuis un menu servi
  (« Ajouter au calendrier », « Reçu ») : aucun changement de l'app. La feuille de partage native du téléphone
  (tous les canaux) demanderait une capacité nouvelle dans l'app : laissée à l'humain (règle serveur-d'abord).
- **Portée** : `OfferSpaceMenu::shareLink` et le menu ⋮ ; textes `offer::offer.space.share*` ; serveur seulement.
- **Corollaires** : la personne qui reçoit le lien sans avoir l'app n'arrive sur rien d'utile (`stay://` sans app) :
  il n'existe pas de fiche web publique d'une offre. À trancher de jour : une fiche web publique, ou un renvoi vers les
  stores.
- **Tranché par** : session de nuit (lecture retenue d'un point validé par l'humain).

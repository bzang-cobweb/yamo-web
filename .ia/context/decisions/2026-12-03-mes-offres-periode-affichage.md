Remplacée en partie par : 2026-12-05-deux-pastilles.md

# `2026-12-03` — « Mes offres » : la pastille d'une offre publiée suit sa période d'affichage

- **Type** : décision
- **Complète** : 2026-12-03-periode-affichage-toujours.md, 2026-12-03-offre-publiee-jusqu-au.md
- **Remplace en partie** : 2026-11-23-offre-paye-a-partir-du.md (« Payé à partir du … » dans la ligne de la carte)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « appliquer la période d'affichage dans mes offres ».
- **Ce qui est retenu** : dans « Mes offres », une offre publiée a la pastille de sa période d'affichage :
  - dans sa période : en vert, « Publiée jusqu'au 30 juin 2027 », le compte à rebours des 7 derniers jours, « Publiée »
    sans date de fin (comme avant) ;
  - pas encore commencée : en gris, « Publiée à partir du 10 déc. 2026 » ; la ligne de la carte n'a plus « Payé à partir
    du … » ;
  - terminée : en gris, « Expirée le 2 déc. 2026 » (avant : « Publiée »).
  Les autres statuts gardent leur libellé et leur couleur. L'auteur voit toujours toutes ses offres.
- **Défaut retenu sans question** : gris (`neutral`) pour une offre publiée qui n'est pas visible, comme « Pas affiché »
  pour un partenaire ; des dates courtes (« 10 déc. 2026 »), comme « jusqu'au ».
- **Motif** : la demande ; l'auteur voit d'un coup d'œil si son offre est visible.
- **Portée** : web (`OfferListing::statusTag`, traductions `offer.list.published_from` et `offer.list.expired_on` des
  trois langues ; `offer.list.starts` retirée ; tests `OfferApiTest`,
  `OfferVisibilityApiTest`). Servi par le serveur, sans redéploiement de l'app. Le back-office garde son libellé « Payé à
  partir du ».
- **Tranché par** : l'humain (demande dans le chat).

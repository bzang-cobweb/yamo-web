# `2026-12-04` — La page d'une notification : le type du fil en petit sous le titre de la barre

- **Type** : décision
- **Complète** : 2026-11-27-page-titre-entete.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04 : « détail notification mettre le type comme titre du panel
  et déplacer le titre actuel dans l'encadré », puis « est-ce que c'est une bonne idée de mettre réservation, abonnement
  et message comme titre ? » et « mais un abonnement et une réservation auraient le même titre ». Proposé : garder le
  nom en titre et le type dessous ; réponse : « Oui, sous le titre ».
- **Ce qui est retenu** : la barre du haut de la page d'une notification garde le nom de l'offre ou du partenaire en
  titre ; dessous, en petit et en gris, le type du fil (`type_label`) : celui du filtre « Type » (« Réservation »,
  « Abonnement », « Message », « Partenaire »), donné par `NotificationFilters::typeLabel()` ; aucun pour un type
  qu'aucun module n'inscrit. Une notification d'abonnement y ajoute sa durée : « Abonnement · 3 mois » (demande du chat :
  « sous-titre dans détail notification d'un abonnement, ajouter la durée »). Une demande y ajoute son type :
  « Réservation · Séjour », « Réservation · Visite » (« pour une notification d'une offre ajouter visite ou séjour dans
  le sous titre »). Une réservation et un abonnement de la même offre se distinguent ; deux réservations de
  deux offres aussi.
- **Motif** : la demande.
- **Portée** : web : `NotificationFilters::typeLabel()`, `NotificationResource` (`type_label`) ; tests `SubscriptionTest`,
  `BookingThreadTest`. App : `BackHeader` (`subtitle`), `NotificationDetailScreen`, `NotificationDetail.type_label` ;
  test `BackHeader.test`. Une app pas encore redéployée garde le titre seul.
- **Tranché par** : l'humain.

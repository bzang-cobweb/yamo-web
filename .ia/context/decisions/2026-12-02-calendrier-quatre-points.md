# `2026-12-02` — Calendrier de toutes mes offres : un point par état, jusqu'à quatre sous un jour

- **Type** : décision
- **Remplace en partie** : 2026-12-02-calendrier-toutes-offres-points.md (un seul point, rien pour l'accepté ou le bloqué)
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « avec cette version je ne vois pas que j'ai quelque
  chose le 3 décembre » (point vert et gris ajoutés), puis « le 2 décembre je ne vois pas que j'ai une demande
  acceptée » (un seul point montrait l'état le plus fort) ; propositions : un point neutre, ou plusieurs points ;
  réponse : « une version avec les 4 points ? ».
- **Ce qui est retenu** :
  - Sous chaque jour du calendrier de toutes ses offres, un petit point par état présent ce jour-là sur l'une de ses
    offres, dans cet ordre : rouge (chevauchement), orange (demande à traiter), vert (réservation acceptée), gris
    (bloqué). Rien pour un jour libre. Cases neutres.
  - Servi `days[].dots` ; `dot` reste le premier, pour une app qui n'en dessine qu'un.
  - Légende : les quatre points, dans le même ordre (« Réservation acceptée » ajouté, fr/en/de).
  - App : `MonthGrid` dessine `dots` côte à côte sous le chiffre ; aujourd'hui sans point s'il en a déjà.
- **Motif** : un jour qui concerne plusieurs offres a plusieurs états ; un seul point en cachait.
- **Portée** : web (`OfferCalendar`, textes `offer::booking.calendar.legend.booked`, `OfferCalendarApiTest`) ; app
  (`MonthGrid`, types, test).
- **Tranché par** : l'humain (choix dans le chat) ; l'ordre des points : décidé seul.

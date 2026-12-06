# `2026-12-06` — Demande sur sa propre offre : le formulaire s'ouvre, l'envoi est refusé avec un message

Complète : 2026-12-04-barre-fiche-sans-proprietaire.md (son corollaire : « l'envoi suit les règles des demandes »)

- **Type** : décision (correctif)
- **Question posée** : « formulaire demande de visite ne fonctionne pas » — « le problème arrive quand je demande une visite de ma propre offre ».
- **Constat** : le propriétaire a le bouton « Demander une visite » sur sa fiche (décision 2026-12-04), mais le chargement du formulaire lui était refusé (403) : le panneau ne s'ouvrait pas.
- **Ce qui est retenu** : `OfferPolicy::openBookingForm` (offre visible des autres qui reçoit des demandes, sinon 404) ouvre le formulaire à tous, propriétaire compris ; l'envoi garde `book`, qui refuse au propriétaire (403) avec « Vous ne pouvez pas faire de demande sur votre propre offre. », que l'app affiche dans le formulaire. Ordre des choix « Transaction » en même temps : décision 2026-12-06-transaction-ordre.
- **Motif** : un bouton servi doit ouvrir quelque chose ; le refus se lit au moment d'envoyer.
- **Portée** : `OfferPolicy`, `OfferBookingForm::forRecord`, traduction `offer::booking.own_offer` (fr, en, de), `BookingApiTest`.
- **Tranché par** : session, sur signalement de l'humain, 2026-12-06

# `2026-12-25` — Jamais de réservation pour le jour même ; le « Délai de prévenance » disparaît

Remplace (en partie) : 2026-12-11-duree-minimum-et-prevenance.md (le délai de prévenance ; la durée minimum reste)

- **Type** : décision
- **Demande de l'humain** : « enlever ce champ et bloquer par défaut la date du jour pour toutes les réservations » (chat du 2026-12-25).
- **Ce qui est retenu** :
  - un séjour ou une visite se réserve au plus tôt pour le lendemain, au jour du pays de l'annonce, dans le calendrier comme à l'envoi ;
  - le champ « Délai de prévenance » disparaît du formulaire et de la page de l'annonce ; une valeur enregistrée n'est plus lue.
- **Motif** : le champ n'était pas compris ; une règle unique suffit.
- **Décidé seul** : une demande en attente, modifiée le jour de son arrivée, peut garder sa date ; elle ne peut pas être avancée au jour même.
- **Portée** : web (`OfferBookingForm::firstDay`, `RentalDomain`, textes fr, en, de). Rien dans l'app.
- **Tranché par** : l'humain (la règle) ; session (la modification).

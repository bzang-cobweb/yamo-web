# `2027-01-01` — L'annonceur répond à la demande qu'il a lue

- **Type** : décision
- **Demande de l'humain** : « autres choses sur les réservations ? », puis « Oui, corriger ».
- **Ce qui est retenu** : accepter ou refuser est rejeté si le client a changé ses dates, ses voyageurs ou son message depuis l'ouverture du panneau : « Le client vient de modifier sa demande. Fermez ce panneau et relisez-la avant de répondre. »
- **Motif** : l'annonceur acceptait des dates qu'il n'avait pas vues.
- **Comment** : le formulaire renvoie l'empreinte de ce qui a été lu (`Booking::readStamp`, champ caché `read`), comparée sous le verrou de l'annonce. Sans empreinte (`POST …/accept`, qu'aucun écran n'utilise), rien n'est comparé.
- **Corollaire** : une réponse impossible (dates prises, déjà répondue, demande modifiée) s'affiche sous le champ « Message » du panneau, vers lequel l'app défile, et non plus sur `answer`, un champ caché où l'app ne montrait rien. Sans champ, le texte serait caché par la barre du bouton (vu sur le simulateur).
- **Tranché par** : l'humain (la règle) ; session (le message compte aussi, et pour un refus aussi).

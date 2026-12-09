# `2026-12-09` — « Messages » se filtre par « Concerne » (offres, partenaires), puis par sujet

Remplace (en partie) : 2026-12-08-conversations-lecture-et-bascule.md (le filtre « Sujet » à quatre puces)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « add a filter in messages (offres, partenaires) ; show
  offers sujet (demandes, offer_messages, Offer subscription) ; show partenaires sujet (Partner subscription,
  validation) ».
- **Ce qui est retenu** : les filtres de « Messages » (listes `conversations` et `offer.messages`) :
  - « Concerne » (liste déroulante) : « Offres » (les conversations des demandes, des messages sur une offre et de
    l'abonnement d'une offre) ou « Partenaires » (celles d'un partenaire) ;
  - « Sujet » (puces), visible une fois « Concerne » choisi, ses options suivant le choix : pour « Offres »,
    « Demandes », « Messages sur une offre », « Abonnement » ; pour « Partenaires », « Abonnement », « Validation ».
  - Les modules déclarent leur « Concerne » et ses sujets (`ConversationListing::about()`) : le module Conversation ne
    connaît ni les offres ni les partenaires. Un sujet ne filtre que sous son « Concerne » (un sujet resté coché d'un
    autre choix, caché dans l'app, est ignoré).
  - Le lien « Messages » de la page d'une offre pose « Offres » et « Messages sur une offre ».
- **Portée** : web (modules Conversation, Offer, Partner). App : aucun changement (champs dépendants déjà connus).
- **Tranché par** : l'humain

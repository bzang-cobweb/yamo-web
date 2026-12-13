# `2026-12-13` — Cartes de « Messages » : le nom du client dans la ligne de la réservation

- **Type** : décision
- **Question posée** : « quand un annonceur accepte plusieurs visites, le message pour visite dans les messages qu'il
  reçoit est le même. proposer une solution qui mentionne le nom du client » (humain, chat du 2026-12-13).
- **Constat** : après une acceptation, l'en-tête de la carte est l'annonceur lui-même (l'auteur de la dernière étape),
  la ligne « Visite le 15 déc. 2026 · Acceptée » et l'offre sont les mêmes : trois visites du même jour ne se
  distinguaient pas.
- **Décision** : sur les cartes de demande que lit l'annonceur, le nom du client sur sa propre ligne, entre le titre
  de l'offre et la ligne des dates (« Visite le 15 déc. 2026 · Acceptée ») — d'abord proposé dans la ligne des dates
  (« Visite de Paul M. le … »), finalement sur une ligne à part à la demande de l'humain. Le nom suit la
  confidentialité du client, comme ailleurs. Le client ne lit pas son propre nom : sa ligne ne change pas. Quand le client a écrit le dernier message, il est déjà
  en tête de la carte : son nom ne se répète pas dans la ligne (précision de l'humain, même chat).
- **Écartée** : montrer le client en tête de la carte — elle aurait semblé venir de lui alors que l'annonceur venait
  d'agir, surtout sans message. L'en-tête reste l'auteur de la dernière action (décision
  2026-12-09-cartes-messages-expediteur).
- **Portée** : serveur — `Booking::conversationCard`, test.
- **Tranché par** : humain.

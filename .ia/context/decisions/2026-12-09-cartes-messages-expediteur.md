Remplacée en partie par : 2026-12-09-conversation-groupe.md ; 2026-12-09-carte-derniere-ligne-message.md ; 2026-12-09-carte-abonnement.md ; 2026-12-09-carte-demande-statut.md

# `2026-12-09` — Une carte de « Messages » montre toujours l'auteur du dernier message

Remplace : 2026-12-09-cartes-partenaire-auteur.md ; Remplace (en partie) : 2026-12-09-cartes-messages-avatar.md (l'autre
partie en tête)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09, après l'explication de ce qu'affichait une carte quand le
  lecteur a écrit en dernier : « afficher toujours la photo le nom et la date en dessous même si celui qui lit est
  l'expediteur », puis « reduire la taille de la date ».
- **Ce qui est retenu** : sur toutes les cartes de « Messages » (demande, message sur une offre, abonnement, validation),
  en tête, l'auteur du dernier message ou de la dernière étape, le lecteur compris : sa photo (selon sa confidentialité),
  sinon ses initiales, son nom et, dessous, la date, plus petite (12 points) ; une étape sans auteur (l'équipe, le
  système) et un compte du back-office sont « Administrateur » ; dessous, en gris, ce dont parle la conversation
  (« Demande de séjour · le logement », « le logement », « le logement · Abonnement », « le partenaire · Validation »).
  `Conversable::conversationCard` ne rend plus que cette ligne (`context`) ; la liste calcule l'auteur pour tous.
- **Constaté** : le test des filtres attendait, avant ce changement, une carte de partenaire avec son logo et une
  décision « 2026-12-09-cartes-partenaire-logo » qui n'existe pas (changement inachevé, du test seul) ; aligné sur la
  présente décision.
- **Portée** : web (modules Conversation, Offer, Partner) ; app (taille de la date, `ListItemCard`).
- **Tranché par** : l'humain

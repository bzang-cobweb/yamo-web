Remplacée en partie par : 2026-12-09-carte-groupe-auteur.md

# `2026-12-09` — Une conversation peut être un groupe ; toutes celles d'un partenaire le sont

Remplace (en partie) : 2026-12-09-cartes-messages-expediteur.md (l'auteur du dernier message, pour une conversation de
groupe)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09, d'abord « si plus de 2 participants pour une conversation :
  mettre photo et nom (offres ou partenaires) et la date », puis « annuler cette règle car un groupe peut avoir 2 membres.
  il faut donc rajouter un boolean dans conversations qui indique que c'est un groupe. faire en sorte que toutes
  conversations dont le sujet est Partner soit un groupe ».
- **Ce qui est retenu** :
  - `conversations.is_group` (booléen, faux par défaut), posé à la création par le sujet
    (`Conversable::conversationIsGroup`) : vrai pour toutes les conversations d'un partenaire (validation, abonnement),
    faux pour une demande, ses avis, un échange sur une offre, l'abonnement d'une offre. La migration marque les
    conversations de partenaire existantes.
  - La carte d'un groupe dans « Messages », quel que soit le nombre de participants : en tête la photo du sujet (le logo
    du partenaire), en petit, sinon ses initiales, son nom et, dessous, la date ; en gris, ce dont il s'agit
    (« Validation », « Abonnement »). Hors groupe, rien ne change : l'auteur du dernier message.
  - La règle « plus de deux participants » est abandonnée.
- **Décidé seul** : la ligne grise ne répète pas le nom ; les initiales sont celles des deux premiers mots du nom ;
  `Conversable::conversationCard` rend aussi `name`, `photo` et `kind` ; le drapeau se fixe à la création (le sujet ne
  change pas de nature).
- **Portée** : web (modules Conversation, Offer, Partner ; une migration additive et réversible). App : aucun changement.
- **Tranché par** : l'humain

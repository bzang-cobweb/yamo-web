Remplacée en partie par : 2026-12-23-ce-que-peut-un-membre-d-un-partenaire.md
Remplace en partie : 2026-12-16-pack-partenaire.md, 2026-12-17-quitter-le-partenaire.md

# `2026-12-22` — L'abonnement d'un partenaire lui appartient, pas à un membre

- **Type** : décision
- **Question posée** : « ce serait donc bien de rattacher l'inscription au partenaire et non au membre qui fait la demande
  non ? » (humain, chat du 2026-12-22) ; contrat `specs/2026-12-22-abonnement-au-partenaire.md`, validé le même jour.
- **Décision** :
  - Les packs « Partenaire » et « Partenaire en vedette » n'ont plus de détenteur (`user_id` vide) : ses administrateurs du
    moment les gèrent, eux seuls, et lisent leurs fils. Le membre qui a fait une demande reste noté sur l'achat.
  - Parti ou retiré, un membre sort des trois fils du partenaire ; redevenu simple membre, des fils d'abonnement seulement.
    Ses messages y restent.
- **Motif** : l'effacement du compte de l'acheteur effaçait le pack payé d'un partenaire ; un ancien administrateur gardait des
  droits et lisait les messages privés.
- **Portée** : packs des partenaires, serveur seulement. Les packs d'annonces restent au membre.
- **Corollaires** : sans administrateur, un pack court jusqu'à sa fin, sans rappel. Garder les achats des packs d'annonces après
  l'effacement d'un compte reste à décider.
- **Tranché par** : humain.

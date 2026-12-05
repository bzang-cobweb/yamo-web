# Retex — invitations de membres d'un partenaire

- Règle trouvée à son domicile : la visibilité des fils (`NotificationThreads::whereVisible`) ; l'exception « au seul
  destinataire » y est inscrite par le module qui en a besoin, comme les groupes.
- Règle réutilisée : l'identifiant e-mail ou téléphone (`HasIdentifierField`, `Identifiers::resolve`), sans copie.
- Rien ne s'est produit deux fois ; pas de règle candidate.

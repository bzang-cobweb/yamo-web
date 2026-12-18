# Panneau « Paiement » : le nom sous la barre, la date dans le contenu

- **Date** : 2026-12-18
- **Statut** : active
- **Tranché par** : demande de l'humain (v1), exécutée en mode nuit
- **Demande** : « Paiement mettre le nom du pack comme sous-titre du panel et ajouter la date dans le contenu » ;
  « Partenaire abonnement lien paiement mettre comme sous-titre le nom du partenaire et ajouter la date dans le contenu ».

## Décision

`subscription.pack.payment` (pack et partenaire, le même panneau) : le nom du pack, ou du partenaire, en
`navigation_subtitle` ; après le statut, « Demandé le » (date de la demande) puis, validé, « Valable jusqu'au », comme
« Paiement » du fil.

**Décidé seul** : « la date » lue comme la date de la demande, toujours connue ; la fin de validité s'ajoute quand elle
existe.

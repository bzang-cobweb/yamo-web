Remplacée en partie par : 2026-12-05-page-partenaire.md

# `2026-12-03` — « Mes partenaires » : toucher la carte ouvre ses messages, « Voir » ouvre sa page

- **Type** : décision
- **Complète** : 2026-11-27-mes-partenaires-historique.md (l'entrée « Messages » du menu disparaît)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « le clic sur un card ouvre maintenant les messages et
  mettre un lien voir dans le card pour la page de détail ».
- **Ce qui est retenu** :
  - Toucher une carte de « Mes partenaires » ouvre la page de la dernière notification de son fil (ses messages) ; un
    partenaire sans fil : sa page, comme avant.
  - Le menu ⋮ sert « Voir » (`actions.view`), vers la page du partenaire, pour toutes les cartes ; « Messages » n'y est
    plus (clé `partner::partner.member.history` retirée, fr/en/de). Menu : Modifier (administrateur), Voir, Membres,
    Statistiques, Supprimer (administrateur).
- **Motif** : la demande.
- **Portée** : web (`MyPartnerListing`, textes `partner`, `MyPartnerApiTest`). Rien dans l'app : elle suit le lien servi
  de la carte et de ses actions.
- **Tranché par** : l'humain (demande dans le chat) ; « Voir » aussi sans fil : décidé seul.

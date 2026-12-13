Remplacée par : 2026-12-13-membre-coordonnees-entieres.md

Remplace en partie : 2026-12-05-membre-formulaire-servi.md (le téléphone et l'e-mail en liens)

# `2026-12-05` — Panneau d'un membre : téléphone et e-mail à lire, sans les ouvrir

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « ne pas ouvrir telephone et email ».
- **Ce qui est retenu** : dans le formulaire `partner.member`, le téléphone et l'e-mail sont deux champs texte en
  lecture seule, « Téléphone » et « E-mail », avec leurs valeurs masquées (comme le formulaire qui vérifie un e-mail ou
  un téléphone) ; plus de liens `tel:` ni `mailto:`. Sans l'un ou l'autre, pas de champ. Les actions sous le formulaire
  ne gardent que « Faire administrateur » ou « Retirer l'administrateur » et « Retirer du groupe ».
- **Corollaires** : l'app garde la capacité générique d'ouvrir une action `tel:` ou `mailto:`, inutilisée ici.
- **Portée** : `PartnerMemberForm`, tests ; aucun changement de l'app.
- **Tranché par** : humain

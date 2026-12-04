Remplacée par : 2026-12-04-encadre-ligne-compacte.md

# `2026-12-04` — Le récapitulatif d'une demande, en tête de sa page : centré, sans bordure

- **Type** : décision
- **Complète** : 2026-12-02-recapitulatif-demande.md
- **Question posée** : l'humain, dans le chat, le 2026-12-04, devant la page d'une demande de séjour : « centrer
  l'encadré et enlever les bordures ».
- **Ce qui est retenu** : un encadré servi peut être `centered` (sa pastille, son titre et son texte centrés) et
  `bordered: false` (sans bordure) ; par défaut, à gauche et bordé. Le récapitulatif d'une demande (statut, dates,
  voyageurs et prix) est servi centré, sans bordure. Les autres encadrés (l'avis du membre, la gestion d'un partenaire)
  ne changent pas. Sans bordure, pas de marge intérieure en haut : moins d'espace sous la barre du haut (demande du
  chat : « diminuer l'espace entre l'encadré et la barre du haut »).
- **Motif** : la demande ; le style servi par le serveur, l'app n'ayant que la capacité (règle serveur-d-abord).
- **Portée** : web : `BookingThreadDetailsService` ; test `BookingThreadTest`. App : `NotificationBox` (`centered`,
  `bordered`), `DetailBoxes` ; test `DetailBoxes.test`. Une app pas encore redéployée garde l'encadré bordé, à gauche.
- **Tranché par** : l'humain (demande dans le chat) ; la forme servie par Claude.

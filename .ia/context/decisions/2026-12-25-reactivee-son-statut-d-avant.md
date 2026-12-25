# `2026-12-25` — « Réactiver » rend à une annonce son statut d'avant

Remplace (en partie) : 2026-12-21-mesures-d-un-signalement-contrat.md (« Réactiver » vers publiée)

- **Type** : décision
- **Question posée** : « Rendre à l'annonce réactivée son statut d'avant ? » ; l'humain : « Corriger ».
- **Ce qui est retenu** : la désactivation retient le statut (`offers.status_before_deactivation`), la réactivation le rend :
  publiée, brouillon ou archivée. La fenêtre « Réactiver » et le message à l'annonceur le disent.
- **Annonces déjà désactivées** : leur statut d'avant n'est pas connu, elles reviennent en brouillon, comme une annonce restaurée.
- **Motif** : un brouillon ou une annonce archivée était mis en ligne sans l'accord de son annonceur, surtout après la suppression
  d'un compte, qui désactive toutes ses annonces.
- **Portée** : web seulement ; une migration additive. Rien dans l'app.
- **Tranché par** : l'humain (dans le chat)

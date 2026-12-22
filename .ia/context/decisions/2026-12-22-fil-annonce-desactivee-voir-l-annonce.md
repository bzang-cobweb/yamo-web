# `2026-12-22` — Fil d'une annonce désactivée : « Voir l'annonce » dans le menu ⋮

- **Tranché par** : l'humain (chat du 2026-12-22 : « dans le fil messages pour une annonce désactivée, mettre voir
  l'annonce dans le menu 3 petits points », puis « le lien vers l'annonce qui est dans mes annonces »).
- **Décision** : le menu ⋮ du fil « Annonce désactivée » a une entrée, « Voir l'annonce », qui ouvre la page de l'annonce
  dans « Mes annonces » (`OfferSpaceMenu::link`), comme sa carte ; pas sa fiche publique.
- **Motif** : depuis le fil, l'annonceur retrouve l'annonce dont il est question, là où il la corrige.
- **Portée** : ce fil seulement ; l'avertissement, la suspension et la fermeture restent sans menu.
- **Corollaires** : annonce supprimée, pas de menu ; un autre lecteur que l'annonceur non plus. Servi par le serveur, rien ne change
  dans l'app.

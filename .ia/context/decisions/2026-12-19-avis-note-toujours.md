# 2026-12-19 — La note en chiffre après les étoiles, dans tout avis

Tranché par : l'humain, chat du 2026-12-19 (« garder la note après les étoiles », puis « mettre toujours la note »).

- Toute carte d'avis (`ListItem::reviewLayout()`), avec ou sans cadre, sur la fiche d'une offre comme dans les listes
  d'avis d'un profil, montre la note en chiffre après les étoiles : « ★★★★★ (5) ».
- Le serveur la demande (`rating.show_value: true`) ; l'app ne la lie plus au cadre. D'un serveur plus ancien, sans
  `show_value`, l'app garde l'ancienne règle (cadre → chiffre).
- Remplace, pour la fiche d'une offre, « pas de chiffre sur la fiche » de la décision 2026-12-10-avis-note-chiffre.
- Changement d'app accepté par l'humain (règle serveur-d-abord).

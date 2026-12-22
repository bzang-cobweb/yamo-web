# Sous l'en-tête d'un formulaire de réservation ou d'avis, tout à gauche

- **Date** : 2026-12-22
- **Tranché par** : l'humain (« non tout sauf la photo et le nom », puis « oui, aligne aussi Refuser à gauche pareil sur
  tous les formulaires sur les avis »)
- **Décision** : aux formulaires « Accepter », « Refuser », « Donner / Laisser / Modifier votre avis », « Inviter à donner un
  avis » et à la lecture d'un avis, seuls la photo et le nom restent centrés ; les dates, les voyageurs, le total, la note et
  la règle sont à gauche.
- **« Accepter » et « Refuser »** : la ligne du client (note, identifié, membre depuis ; plus le nombre de séjours) est centrée sous son nom ; puis, à
  gauche, les dates, les voyageurs et le total (« les infos du membre doivent juste être sous la ligne du nom du membre
  avec le même alignement »).
- **Sa note** : toujours dite pour un client, « Note 4,8 (1) », « Note 5 (1) » ou « Pas encore de note » (« comme j'ai enlevé le
  nombre de séjours, mettre la note du client qui réserve »).
- **Avis** : la même ligne sous le nom, quand une personne est en tête (« faire pareil pour les formulaires sur les avis en
  mettant les infos du membre après le nom ») ; un annonceur y a sa note d'annonceur, pas celle de client.
- **Motif** : ces lignes se parcourent pour décider, et tombent au même endroit que les champs dessous.
- **Portée** : ces formulaires seulement ; l'alignement est servi (`title_align`) ; dans l'app, le nom et sa ligne sont
  rapprochés (`FormAvatarHeader`).
- **Corollaires** : `ReviewPanel::personAvatar()` porte la ligne du membre, plus le séjour, qui est le sous-titre du formulaire. Remplace le
  centrage de 2026-11-22-formulaire-logement-en-sous-titre pour ces formulaires.

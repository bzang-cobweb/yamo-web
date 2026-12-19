# 2026-12-19 — Le serveur dit comment s'ouvre chaque lien : livré

Tranché par : l'humain (contrat validé le 2026-12-19, « garder les trois, je valide le contrat » ; « termine le chantier
ouverture servie partout »).

- L'app ouvre tout ce que sert le serveur par un seul geste, `openServed`, et montre les panneaux dans un hôte posé à la
  racine (formulaire, liste servie, page servie, profil). `opens_in` : `page`, `sheet`, `modal` ; un écran de l'app
  toujours en page. Sans `opens_in`, chaque endroit garde sa façon d'avant.
- Le serveur fabrique et lit les cibles par `AppScreen` (`form`, `list`, `page`, `member`, `kind`, `opensIn`) et sert un
  `opens_in` explicite là où il a été ajouté (fils de messages, liens sous un formulaire, lien de création d'une liste,
  liens d'une carte, calendrier, « Récemment consultés ») ; les constructeurs d'actions génériques gardent l'absence
  comme défaut (voir le contrat, « Ce que j'ai décidé seul »).
- Guide : skill `serveur-d-abord`, section « Servir un lien ».

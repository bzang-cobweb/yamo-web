# `2027-01-01` — Le drapeau plein ouvre « Mon signalement » dans un panneau

- **Type** : décision
- **Demande de l'humain** : « quand un avis a été signalé, le clic du drapeau ouvre une page du fil alors que les avis sont dans un panel. que faire ? », puis « Oui, en panneau ».
- **Ce qui est retenu** : vide ou plein, le drapeau ouvre un panneau par-dessus l'avis ; plein, « Mon signalement », à lire seulement : son statut, le texte tel qu'il était, le motif, le message ; en bas, « Ouvrir la discussion », qui ferme les panneaux et ouvre la page du fil.
- **Motif** : on veut d'abord savoir où en est son signalement ; l'avis reste ouvert dessous.
- **Corollaires** : traité, la phrase du fil s'y lit, jamais la mesure prise ; pour une annonce ou un membre, dont la page n'est pas un panneau, « Voir mon signalement » ouvre toujours le fil.
- **Portée** : `ReviewReport::icon()`, `ReviewReportForm`, `Form::footerAction()`, `FooterAction` (app).
- **Tranché par** : l'humain.

# `2026-12-22` — Un message lu par l'équipe au back-office est « lu » dans le fil du membre

- **Tranché par** : l'humain (chat du 2026-12-22 : « quand l'équipe lit les messages, les membres n'ont pas la double barre
  verte dans le fil »).
- **Décision** : ouvrir un panneau « Messages » du back-office marque lus les fils qu'il montre, pour le compte de l'équipe
  (`MessageService::markReadByTeam`, rôle `team`), quel que soit le membre de l'équipe ; le membre voit la double coche
  « lu ». « Traiter » un signalement le marque lu aussi.
- **Motif** : le back-office affichait les fils sans jamais le noter ; seul le compte de l'équipe les ouvrant dans l'app
  comptait.
- **Portée** : tous les fils avec l'équipe : signalement, avertissement, annonce désactivée, abonnement, partenaire. Le
  geste est dans `App\Filament\TeamMessages::configure()`, que tout nouveau panneau « Messages » utilise.
- **Corollaires** : les non lus du compte de l'équipe, dans l'app, tombent aussi à zéro ; « Messages (2) » au back-office
  compte toujours les messages sans réponse. Le fil d'un abonnement est commun à tous ceux d'une même annonce, d'un même
  pack ou partenaire : ouvrir les messages de l'un marque tout le fil lu. Les conversations entre membres, lues par
  l'équipe depuis un signalement, ne sont jamais marquées lues.

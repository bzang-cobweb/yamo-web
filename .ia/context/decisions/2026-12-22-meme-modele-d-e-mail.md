# `2026-12-22` — Le même modèle pour tous les e-mails

- **Type** : décision
- **Question posée** : aucune ; demande « utliser le même template de mail pour tous les mails » (humain, chat du 2026-12-22).
- **Décision** : tous les e-mails utilisent le modèle des notifications (en-tête, « Bonjour », paragraphes, bouton s'il y en a
  un, « L'équipe Stay », pied). Les quatre e-mails du compte (code de vérification, adresse changée, numéro retiré, données
  personnelles) partaient en texte brut : ils passent par `App\Support\SharedMail`. Leurs objets et leurs textes ne changent pas.
- **Motif** : un membre recevait deux présentations différentes selon le message.
- **Portée** : tout nouvel e-mail, notification ou non ; un test refuse une vue à part (`SharedMailTest`).
- **Corollaires** : changer l'apparence des e-mails se fait à un seul endroit. Le code reste seul sur sa ligne en texte brut.
- **Tranché par** : humain.

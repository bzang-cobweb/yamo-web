Remplacée en partie par : 2026-12-08-conversations-nettoyage.md (une demande sans conversation : « Aucun message dans cette demande. » ; plus de suppression du fil)

# `2026-12-08` — Page d'une demande : la discussion devient une icône dans la barre du haut

Remplace (en partie) : 2026-12-08-avis-avant-discussion.md et 2026-12-08-discussion-en-dernier.md (le bloc
« Discussion » en bas de la page)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-08 : « proposer un meilleur moyen de mettre en avant la
  discussion » ; parmi trois propositions (bloc en haut avec aperçu, lien dans l'en-tête, icône dans la barre), il a
  choisi « C, icône dans la barre ».
- **Ce qui est retenu** :
  - Serveur : la page d'une demande sert `bar_action` : « Discussion », l'icône des bulles, le lien vers la dernière
    notification visible du fil, `badge` : ses non lues (rien à zéro). Le bloc « Discussion » disparaît ; le fil
    supprimé (`booking:prune-threads`), pas d'icône et la ligne « L'historique et la conversation … ne sont plus
    conservés. » reste.
  - App (capacité générique) : un sous-menu peut servir `bar_action`, une pastille ronde comme le menu ⋮ en haut à
    droite, qui ouvre son lien, le nombre en pastille de couleur ; à côté du ⋮ s'il y en a un.
- **Motif** : la demande ; l'usage des applications de messagerie et de location.
- **Portée** : web (`BookingSpaceMenu`) ; app (`ProfileSubMenuScreen`, types) : une nouvelle version, accord donné.
- **Tranché par** : l'humain

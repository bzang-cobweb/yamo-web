# `2026-12-07` — Visibilité du profil : celui qui fait le premier pas se montre, l'autre en répondant

Remplace (en partie) : 2026-11-27-confidentialite.md (les choix de « Visibilité du profil », la définition des
« contacts » et des « propriétaires »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 :
  - « appliquer la règle sur la visibilité du profil d'un utilisateur. Mais je ne sais pas à quoi correspond mes
    contacts » ;
  - puis « Remettre à plat les règles de visibilité », et « il suffit à un membre d'écrire à des propriétaires pour
    voir leur profil ».
- **Ce qui est retenu** (`Modules\Offer\Support\MemberVisibility`, garde `viewMember`) :

  | Qui voit mon profil | Quand |
  |---|---|
  | Moi | Toujours |
  | Un membre à qui j'ai écrit ou envoyé une demande | Dès mon envoi, quel que soit mon réglage |
  | Un membre qui m'a écrit ou envoyé une demande | Quand je lui ai répondu (message) ou que j'ai accepté sa demande (acceptée ou terminée) ; un refus ou un silence n'ouvre rien |
  | Les autres | Selon mon réglage |

  - **Le réglage** « Qui peut voir mon profil » n'a plus que trois choix :
    - « Tout le monde sur Stay » (défaut) ;
    - « Les membres identifiés » ;
    - « Seulement mes échanges » (valeur `connections`).
  - **« Les propriétaires » et « Les propriétaires et mes contacts » sont retirés.** La migration
    `2026_12_17_100000_move_owner_visibilities_to_connections` passe ces comptes à « Seulement mes échanges ». Une valeur
    `owners` envoyée répond 422.
  - **Le nom ne fait un lien vers la page que si le lecteur peut la voir** : qui agit dans une notification (et son
    suivi), les noms dans le texte d'une notification, les membres d'un partenaire. Sinon : le nom, sans lien
    (`link` vide pour qui agit, le passage retiré des `text_links`).
- **Motif** : un propriétaire doit voir qui le demande, pour décider. Mais envoyer une demande ou un message ne coûte
  rien : ce geste ne doit pas suffire à voir le profil de celui qu'on contacte.
- **Décidé seul** :
  - **Une réponse** : un message de l'éditeur au membre dans le fil de l'offre. Une demande acceptée vaut réponse,
    une demande terminée aussi.
  - **Un message vers un membre qui n'existe plus** : retiré des liens, puisque sa page répondrait 404.
  - **La ligne « Membre » du détail d'une demande et les cartes « Demandes »** gardent leur lien : le propriétaire
    qui les lit voit toujours le membre qui l'a demandé.
  - **La migration n'a pas de retour** : l'ancien choix de chaque compte n'est pas gardé.
- **Portée** : web (`PrivacySettings`, `MemberVisibility`, `ActorData`, `NotificationResource`, `PartnerResource`,
  textes fr/en/de, migration). Rien dans l'app.
- **Tranché par** : l'humain (règles proposées et acceptées dans le chat)

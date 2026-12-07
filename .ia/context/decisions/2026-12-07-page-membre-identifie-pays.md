# `2026-12-07` — Page d'un membre : flèche dès 3 biens, « Biens », son pays et s'il est identifié

Remplace (en partie) : 2026-12-07-afficher-mes-biens.md (la flèche au-delà de 10 biens, le titre « Ses biens »)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-07 : « mettre la flèche si plus de 2 biens, renommer ses biens
  par biens / mettre si un membre est identifié ou pas / ajouter la description à demo.visiteur1 / rajouter pays ».
- **Ce qui est retenu** :
  - **La flèche du carrousel** (`MemberOffersListing::ARROW_AFTER`) : dès 3 biens, plus que les deux cartes à l'écran.
    Le carrousel garde ses 10 biens au plus.
  - **Le titre** : « Biens » (en « Properties », de « Objekte »).
  - **Les informations de la page** (`MemberProfile`) :
    - la ville ;
    - « Pays » : le pays du compte, traduit (`offer::member.country`, fr/en/de) ;
    - « Séjours » ;
    - « Identifié » : « Oui » ou « Non », les libellés de « Publié par » sur la fiche.
  - **Démo** : demo.visiteur1 a une présentation (`DemoSeeder::VISITOR_DESCRIPTIONS`), posée aussi en base locale :
    « Ingénieur installé à Douala, je me rends souvent à Yaoundé, où je loue et vends aussi quelques biens.
    N'hésitez pas à m'écrire. »
- **Motif** : la demande.
- **Décidé seul** :
  - **L'ordre des informations** : ville, pays, séjours, identifié.
  - **Sans pays** : pas de ligne.
  - **La présentation** colle à ses données : sa ville est Douala, ses biens sont à Yaoundé.
- **Portée** : web seulement (`MemberOffersListing`, `MemberProfile`, textes, `DemoSeeder`). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat)

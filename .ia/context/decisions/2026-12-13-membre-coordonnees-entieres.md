# `2026-12-13` — Panneau d'un membre : e-mail et téléphone en entier, qui ouvrent l'e-mail et l'appel

Remplace : 2026-12-05-membre-coordonnees-lecture-seule.md
Remplace (en partie) : 2026-11-27-email-telephone-masques.md (pour le panneau d'un membre d'un partenaire)

- **Type** : décision
- **Question posée** : « pourquoi l'email et le téléphone sont cachés ? » puis « oui en entier et les ouvrir pour
  appeler et écrire » (humain, chat du 2026-12-13).
- **Décision** : dans le panneau d'un membre (formulaire servi `partner.member`), entre comptes d'un même partenaire,
  son téléphone (au format international) et son e-mail s'affichent en entier, chacun en lien, sans libellé devant (« sans label », même chat) :
  le téléphone ouvre l'appel (`tel:`), l'e-mail ouvre l'e-mail (`mailto:`). Plus de champs en lecture seule. Sans l'un
  ou l'autre, pas de lien.
- **Mécanisme** : les liens `FormAction::link` déjà servis avant le 2026-12-05 ; l'app sait les ouvrir. Aucun
  changement d'app.
- **Hors portée** : les autres endroits où l'e-mail et le téléphone restent masqués (décision 2026-11-27).
- **Portée** : `PartnerMemberForm`, test `PartnerSpaceApiTest`.
- **Tranché par** : humain.

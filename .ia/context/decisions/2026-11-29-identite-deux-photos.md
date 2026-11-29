# `2026-11-29` — Identification : deux photos au plus, l'aide sans nombre

Remplacée en partie par : 2026-11-29-identite-revalidee-et-archivee.md (les photos archivées ne comptent plus)

Remplace en partie : 2026-11-25-identite-plusieurs-photos.md (au plus cinq photos)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « identification limiter à 2 photos », puis « helper champ
  pièce d'identité enlever jusqu'à x ».
- **Ce qui est retenu** :
  - `IdentityDocumentService::MAX_FILES` passe de 5 à 2, pour le recto et le verso. Le champ sert `max_files: 2`, et
    l'app empêche d'en choisir plus.
  - Le serveur refuse plus de deux photos au total (422 sur `documents`). Un compte identifié garde ses photos validées
    même retirées du champ : elles comptent avec les nouvelles, donc avec deux photos validées, une troisième est
    refusée.
  - L'aide du champ ne dit plus « jusqu'à :max » : « Des photos lisibles de votre carte d'identité, de votre passeport
    ou de votre permis de conduire (recto et verso). Seule l'équipe les voit. » (fr, en, de).
- **Motif** : la demande.
- **Décidé seul** : le contrôle du total côté serveur. Sans lui, un compte identifié aurait pu dépasser deux photos.
- **Portée** : serveur (`IdentityDocumentService`, `IdentityForm`, `lang/*/identity.php`).
- **Corollaires** : un compte qui a déjà plus de deux photos (envoyées avant) ne peut plus en ajouter. S'il n'est pas
  identifié, il doit en retirer pour n'en garder que deux.
- **Tranché par** : l'humain (demande dans le chat)

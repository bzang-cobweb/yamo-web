# `2027-01-01` — Un avis ouvert porte la même date que sa carte, l'heure comprise

- **Type** : décision
- **Demande de l'humain** : « le format des dates n'est pas bon dans votre avis ».
- **Ce qui est retenu** : le panneau d'un avis (« Votre avis », « Avis du client », « Avis de l'annonceur », un avis ouvert depuis une liste) dit la date comme les cartes : « il y a 5 min », « hier à 10:30 », puis « 17 déc. 2026 17:01 ».
- **Motif** : le même avis ne change pas de date d'un écran à l'autre. Lève le corollaire de 2027-01-01-cartes-avis-date-comme-la-liste (« date seule dans un panneau »).
- **Corollaires** : c'est toujours la date où l'avis a été donné ; la carte « Vos avis » prenait celle de sa dernière modification.
- **Portée** : `ReviewCard::date()`.
- **Tranché par** : l'humain (le format) ; session (la date où il a été donné, partout).

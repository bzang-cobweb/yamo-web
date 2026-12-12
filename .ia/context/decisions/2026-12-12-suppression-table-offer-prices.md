# `2026-12-12` — Suppression de la table `offer_prices`

Complète : 2026-12-12-retrait-prix-par-periode.md (qui gardait la table).

- **Type** : décision
- **Question posée** : « supprimer la table offer_prices » (humain, chat du 2026-12-12).
- **Décision** : la migration `2026_12_23_100100_drop_offer_prices_table` supprime la table des prix par période ;
  son retour arrière la recrée, vide (les lignes supprimées ne reviennent pas).
- **Constat** : en local, une ligne d'essai ; aucune donnée en production (l'app n'est pas déployée).
- **Portée** : migration seule.
- **Tranché par** : humain.

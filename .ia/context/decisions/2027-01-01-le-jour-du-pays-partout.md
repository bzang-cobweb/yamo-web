# `2027-01-01` — « Aujourd'hui » est partout le jour du pays

- **Type** : décision
- **Demande de l'humain** : « corriger l'heure UTC », puis « Valider le contrat » (`specs/2027-01-01-le-jour-du-pays.md`).
- **Ce qui est retenu** : le jour du pays de la réservation, de l'annonce, du partenaire ou du pack, pour les modèles (`HasLocalDay`), les requêtes et les tâches (`CountryDay`). Les heures restent enregistrées en UTC.
- **Motif** : au Cameroun, entre minuit et 1 h, l'app se croyait encore la veille ; l'écart serait de plusieurs heures dans un autre pays.
- **Corollaires** : `today()` est interdit dans ces modules, un test le vérifie (`CountryDayTest`). Une tâche du matin passe chaque heure, avec `--hour=10` ; sans `--hour`, elle traite tous les pays. Régler le serveur sur Douala a été écarté.
- **Complète** : 2026-11-25-fuseau-par-pays.md, dont « Ce qui ne change pas encore » ne vaut plus.
- **Tranché par** : l'humain.

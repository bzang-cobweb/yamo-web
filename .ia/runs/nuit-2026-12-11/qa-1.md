RAPPORT QA — 2026-12-11-mes-offres-ameliorations, points 8, 1, 9, 2 (94a7301e, 67e649ad, f73ef769, 987fc7d5)
Go : oui

Base du verdict : j'ai lu les 4 diffs (`git show`). J'ai rejoué la suite complète `ddev artisan test --compact` : 1249 passés, 9558 assertions, 119 s. J'ai rejoué `vendor/bin/pint --test` sur les fichiers PHP modifiés : passed. J'ai relu les textes fr/en/de : les clés sont présentes dans les trois langues, avec les mêmes clés et les mêmes pluriels.
Ne couvre pas : aucun rejeu manuel sur MariaDB ni de rendu dans l'app (aucun script jetable). Je n'ai pas contrôlé que la route du menu `offer.{id}` n'est servie qu'au propriétaire, ni que la conversion des photos copiées se génère (file d'attente). Je n'ai pas relu les points 4 à 10, hors périmètre.

Bloquants : 0

Majeurs : 0

Mineurs : 4
- Duplication : le titre devient « titre (copie) », qui dépasse TITLE_MAX_LENGTH (50) quand l'original fait 43 caractères ou plus. La base accepte 255. En revanche, le formulaire de la copie refusera ce titre tant qu'il n'est pas raccourci.
- Duplication : les tests ne couvrent ni l'adresse et l'indication, ni les blocs d'informations, ni les textes dans les autres langues (description). Le code les copie : `offerAddress` et `informations` sont répliqués, et `replicate` garde les traductions. Mais rien ne le prouve par un test. L'`Address` partagée entre l'original et la copie correspond au contrat de OfferAddress.
- Docblocks déplacés par insertion : le docblock de `publish()` (OfferController) surmonte maintenant `duplicate()`. Le docblock de `name()` (OfferSpaceMenu) surmonte `shareLink()`. Ce n'est pas un défaut de comportement, mais ça trompe à la lecture.
- Le lien du .ics est signé sans échéance. Dès qu'il est partagé, il ne se révoque pas. C'est la décision 2026-12-11-exporter-le-calendrier, et le .ics ne contient aucun nom ni donnée du client (vérifié par le test : « Zéphyrin » absent). Je le signale comme risque accepté, pas comme défaut.

Vérifié conforme : « Dupliquer » est dans le menu, gardé par la policy (propriétaire + droit de créer, 403 pour un autre membre testé), en brouillon, avec compteurs, dates d'affichage et `url` exclus. « Partager sur WhatsApp » n'apparaît que si `isViewableByOthers()`. Le .ics ne garde que les réservations acceptées ou terminées et les jours bloqués depuis 30 jours. L'accès sans signature est refusé (403 testé). `Support\Ics` est extrait, et les tests existants du calendrier de réservation passent. La qualité s'affiche à la page (« Annonce complète à N % · … ») et par étape dans `.info`. Le terrain et la vente sont traités (surface et équipements seulement pour un bien bâti).

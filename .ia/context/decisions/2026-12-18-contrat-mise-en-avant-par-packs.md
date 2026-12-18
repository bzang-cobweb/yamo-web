# `2026-12-18` — Contrat « Mise en avant des annonces par packs », validé

- **Type** : décision
- **Question posée** : valider le contrat `specs/2026-12-18-mise-en-avant-par-packs.md` et ses quatre points à trancher.
- **Réponse de l'humain** : « Je valide » (défauts retenus). Avant : « pourquoi ne pas faire un pack à la volée à chaque
  demande ? », « garder 1 mois la mise en avant et boosted. supprimer les colonnes dans offers les dates du pack font
  foi », « dans filtres mes annonces ajouter ces 2 filtres ».
- **Ce qui est retenu** :
  - deux sortes de packs, `offer_featured` (« À la une ») et `offer_boosted` (« En vedette dans la région »), achetées, payées,
    validées et prolongées comme un pack de publication ; formules en mois ; aucune colonne ajoutée à `subscription_packs` ni à `subscriptions` : la colonne
    `type` existante suffit (« ne pas rajouter une nouvelle colonne dans les packs et subscriptions le type est
    suffisant ») ; le type porte le préfixe `offer_` (« ajouter offer_ dans le nom du type ») ;
  - une annonce y est par `offers.featured_pack_id` et `offers.boosted_pack_id` ; `subscription_pack_id` reste le pack
    de publication et sa période d'affichage ;
  - une annonce est mise en avant tant que son pack court ; `offers.featured_until` et `offers.boosted_until` sont
    supprimées ;
  - « Mes annonces » : un filtre « Mise en avant » à deux puces ;
  - défauts : plus de saisie directe au back-office (une formule gratuite pour offrir) ; places réglées par formule ;
    une annonce publiée non affichée peut entrer ; aucun pack de mise en avant donné d'office.
- **Motif** : c'est le pack qu'on achète (contrat 2026-12-14-acheter-un-pack) ; tout le parcours d'achat existe.
- **Remplace** : la saisie à la main de « En vedette jusqu'au » et « En vedette dans la région jusqu'au » des offres
  (décisions 2026-11-25-vedette-en-dates, 2026-11-25-remontee-carrousel pour le champ). Les partenaires ne changent pas.
- **Tranché par** : humain

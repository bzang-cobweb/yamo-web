# `2026-12-03` — Cartes de « Mes partenaires » : les vues, et une pastille rouge avant la fin d'affichage

- **Type** : décision
- **Remplace en partie** : 2026-11-27-mes-partenaires-statistiques.md (ni vues sur la carte)
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « ajouter le tag nombre de vues et de clics sur les cards
  comme sur mes offres », puis « ajouter tag rouge quand le partenaire expire bientot ».
- **Ce qui est retenu** :
  - Ses vues, un œil et le nombre, en pastille comme « Mes offres » (`views`, `beside_rating`).
  - Les clics : pas encore. L'app ne sait montrer que l'œil (vues) et le cœur (favoris) ; une pastille de clics demande
    une icône de plus dans l'app, proposée à l'humain, sans réponse à ce jour. Ils restent dans l'encadré de la page de
    gestion.
  - Sa fin d'affichage (`expires_at`) dans 14 jours au plus (`MyPartnerListing::EXPIRING_DAYS`) : pastille rouge en
    bas de la carte, « Expire aujourd'hui », « Expire demain », « Expire dans 5 jours » (fr/en/de) ; sans fin, finie ou
    plus lointaine : rien.
- **Motif** : la demande.
- **Portée** : web (`MyPartnerListing`, textes `partner`, `MyPartnerApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (demande dans le chat) ; le seuil de 14 jours et les textes : décidés seuls.

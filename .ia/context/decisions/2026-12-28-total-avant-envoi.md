# `2026-12-28` — Réserver un séjour en deux étapes : la demande, puis le total

Remplace : 2026-12-10-prix-des-reserver.md

- **Type** : décision
- **Demande de l'humain** : « Préparer le contrat », « il faut une autre step pour afficher le calcul », « le bouton devient continuer »,
  « Valider le contrat » (chat du 2026-12-28), avec l'accord de modifier l'app.
- **Décision** :
  - Un séjour : les dates, les voyageurs et le message, « Continuer », puis « Récapitulatif » (voyageurs, arrivée, départ, jours × prix, réduction, caution, total) et
    « Envoyer la réservation ». « Modifier » : pareil, puis « Enregistrer », au prix et à la caution gardés par la réservation.
  - Une visite, ou une annonce sans prix : une seule étape. Pas de « Étape 1 sur 2 ».
  - Des dates prises ou bloquées sont refusées dès « Continuer » ; l'envoi le vérifie encore.
  - Sous le départ : « 25 000 FCFA / jour · Caution : 100 000 FCFA. », sans la formule du total.
- **Motif** : le client ne lisait le total qu'une fois la réservation envoyée.
- **Portée** : capacité générique, `Form::stepSummary()` et `StepSummary` (la réponse d'une étape valable porte un texte et des lignes à lire
  en tête de la suivante ; 204 sans rien), `FormStepSummary.tsx` dans l'app ; `StaySummary`, `StayPricing::deposit()`, `OfferBookingForm`.
- **Reste vrai de l'ancienne décision** : la visite d'une location au mois dit ce qu'il faudra payer à l'entrée.
- **Corollaires** : un autre formulaire à étapes peut servir un résumé sans toucher à l'app. Quand un annonceur cache ses dates occupées,
  « Continuer » dit qu'elles sont prises sans qu'une réservation parte ; avant, il fallait l'envoyer pour le savoir.
- **Tranché par** : l'humain.

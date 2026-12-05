Remplacée par : 2026-12-05-sans-abonnement-gratuit.md

# `2026-12-03` — La publication pose la période d'affichage ; une date vide la rend invalide ; plus de réglage du paiement

- **Type** : décision
- **Complète** : 2026-12-03-periode-affichage-toujours.md, 2026-12-03-offre-hors-periode-fiche.md
- **Remplace** : 2026-11-19-contrat-paiement-visibilite-avis.md, pour le réglage « Appliquer le paiement pour les
  propriétaires »
- **Question posée** : l'humain, dans le chat, le 2026-12-03 : « j'ai décidé d'enlever la contrainte paiement activé
  parce que je veux imaginer un système où je n'aurais rien à changer quand je vais activer les paiements » ;
  proposition : la publication pose toujours une période (durée gratuite réglable) et le réglage du paiement, devenu
  inutile, est retiré ; réponse : « Oui, fais les deux. si les dates sont vides ignorer ces enregistrements comme si les
  dates n'étaient pas valides ».
- **Ce qui est retenu** :
  - Une offre ou un partenaire sans date de début ou sans date de fin n'est pas affiché : sa période est invalide (avant :
    sans début, commencée ; sans fin, sans limite). Pour les autres, comme hors de sa période : hors des listes, sa
    fiche sans réservation. « Mes offres » : « Pas affichée » en gris ; « Mes partenaires » : « Pas affiché ».
  - À chaque enregistrement qui publie (créé publié, ou statut changé pour publié : app, back-office, validation), s'il
    manque une date, la période est posée : de son début s'il est posé, d'aujourd'hui sinon, pour la durée du réglage,
    bornes comprises. Deux dates déjà posées sont gardées, même finies : republier ne donne pas une nouvelle période.
  - Réglages de la page Application, onglet « Affichage » : « Durée d'affichage d'une offre » et « … d'un partenaire »
    (`offer_display_days`, `partner_display_days`), 90 jours sans réglage. Plus d'onglet « Paiement » : colonne
    `settings.payment_required` supprimée, `Setting::paymentRequired()` retiré.
  - Le jour des paiements : payer posera ou prolongera ces dates ; la durée gratuite pourra être réduite. Les règles
    d'affichage n'auront pas à changer.
- **Défaut retenu sans question** : 90 jours ; une migration donne aux offres et partenaires publiés sans l'une de leurs
  dates une période d'aujourd'hui pour 90 jours (début gardé s'il est posé), pour qu'ils ne disparaissent pas à la mise
  en production.
- **Motif** : n'avoir rien à changer à l'activation des paiements.
- **Portée** : web (`HasDisplayPeriod` : `isPublishedForDisplay()`, `displayDays()`, `fillDisplayPeriodOnPublish()`,
  `hasDisplayPeriod()`, scopes sans dates vides ; `Offer`, `Partner`, `OfferListing::statusTag`, `Setting`,
  `SettingResource`, traductions ; migration `2026_12_10_110000_display_period_at_publication` ; tests
  `CountryAndDisplayPeriodTest`, `ApplicationTest`, `OfferVisibilityApiTest`, `OfferApiTest`, `HomeApiTest`,
  `MyPartnerApiTest`, `PartnerThreadTest`). Rien dans l'app. Migration jouée en local ; à jouer en production.
- **Reste à faire** : une action « Prolonger » pour l'auteur, à l'approche de la fin (le compte à rebours la signale
  déjà) ; d'ici là, les dates se changent au back-office.
- **Tranché par** : l'humain (accord dans le chat).

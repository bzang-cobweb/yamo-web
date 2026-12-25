# `2026-12-25` — Désactiver une annonce : l'équipe garde ou annule ses réservations

- **Décision** : contrat `specs/2026-12-25-reservations-d-une-annonce-desactivee.md` validé. En désactivant une annonce (sa fiche ou un
  signalement), l'équipe garde ses réservations (par défaut) ou annule celles qui n'ont pas commencé. Sur une annonce déjà désactivée,
  le bouton « Annuler ses réservations » fait la même chose plus tard.
- **Motif** : pour une annonce frauduleuse, le client pouvait se présenter à un logement qui n'existe pas ; suspendre le compte
  annulait aussi les réservations de ses autres annonces. Une fraude se confirme souvent après coup, d'où le bouton.
- **Portée** : remplace, pour ce seul point, « Annonce désactivée seule : ses réservations continuent » du contrat
  `2026-12-22-suspension-et-reservations`. Un séjour commencé (le jour même compte) n'est jamais annulé.
- **Corollaires** : « Compte suspendu » et « Compte supprimé » gardent leur propre règle ; changer le statut à la main ne touche à
  aucune réservation.
- **Tranché par** : l'humain, dans le chat du 2026-12-25 (« avec le bouton »).

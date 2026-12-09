# `2026-12-09` — Un échange sur une offre : « Voir l'offre » au lieu de « Info »

Remplace : 2026-12-09-info-caution-avance.md ; Remplace (en partie) : 2026-12-04-info-lignes-message.md,
2026-12-06-info-message-lien-offre.md (les lignes de « Info » d'un échange sur une offre)

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-09 : « pour offer_messages enlever le lien info et mettre un
  lien qui dirige vers l'offre. est-ce une bonne idée ? », puis « Yes, do it » après la recommandation (oui, sauf quand
  l'offre n'est plus visible).
- **Ce qui est retenu** : sur la page d'une conversation `offer_message`, le menu ⋮ n'a plus « Info » (le prix, la
  caution et l'avance, l'adresse, la disponibilité) mais « Voir l'offre », qui ouvre sa fiche : tout y est, avec les
  photos. Le lien n'est servi que si le lecteur peut ouvrir la fiche (la règle `show`, comme la ligne « Offre » ailleurs) :
  une offre dépubliée ou supprimée, pas de lien pour le membre ; son éditeur le garde tant qu'elle existe. L'en-tête
  (titre, titre composé) et « Écrire » restent.
- **Décidé seul** : `info_lines` n'est plus servi pour ces pages ; le libellé « Voir l'offre » (`offer::message.notify
  .view_offer`, fr/en/de) ; même forme d'entrée que le lien vers la réservation d'une demande.
- **Portée** : web (module Offer). App : aucun changement.
- **Tranché par** : l'humain

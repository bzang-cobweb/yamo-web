# `2026-12-22` — Changer le statut d'une annonce ne touche pas à ses packs

- **Type** : décision
- **Question posée** : « si on a les brouillons dans les packs annonce pourquoi pas les désactivées ? », puis « même archivée,
  aucun changement de statut ne touche aux packs » (humain, chat du 2026-12-22) ; contrat
  `specs/2026-12-22-statut-sans-effet-sur-les-packs.md`, validé le même jour.
- **Décision** :
  - En brouillon, archivée ou désactivée par l'équipe, une annonce garde sa place dans son pack « Annonce » et ses mises en
    avant ; elle n'est montrée que publiée, et reprend tout à son retour si ses packs courent encore.
  - Rester n'est pas entrer : seule une annonce publiée ou en brouillon entre dans un pack.
  - Une mise en avant ne passe jamais à une autre annonce, le serveur le refuse.
  - Le propriétaire et le pays d'une annonce ne changent plus une fois créée, même par un super administrateur.
- **Motif** : une désactivation par erreur faisait perdre au membre ce qu'il avait payé ; il peut déjà libérer une place
  lui-même.
- **Portée** : annonces. Remplace la sortie des packs d'une annonce désactivée (contrat 2026-12-21-mesures-d-un-signalement) et
  archivée (2026-12-14-brouillon-dans-un-pack, 2026-12-18-mise-en-avant-comme-abonnement-partenaire).
- **Corollaires** : la durée court pendant l'absence ; une annonce archivée occupe sa place jusqu'à ce que le membre la retire.
- **Tranché par** : humain.

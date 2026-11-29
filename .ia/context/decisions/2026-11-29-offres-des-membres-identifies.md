# `2026-11-29` — Seul un membre identifié ajoute une offre ; seules ses offres sont visibles des autres

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « seul un membre identifié peut ajouter une offre. seules
  les offres des membres identifiés sont visibles (les offres des membres non identifiés apparaissent uniquement mes
  logements) ».
- **Ce qui est retenu** :
  - **Création** : `OfferPolicy::create` refuse un membre non identifié (403), hors back-office.
  - **Mes logements** : pour un membre non identifié, le bouton du bas devient « Identifiez-vous pour ajouter » et
    ouvre le formulaire d'identification (`OfferListing::footer`).
  - **Visibilité** : `Offer::scopeVisibleToOthers()` et `isVisibleToOthers()` demandent en plus un auteur identifié.
    L'accueil, la recherche, la fiche, les favoris et les avis suivent. L'auteur voit toujours ses offres dans « Mes
    logements ».
  - **Identification retirée** (par l'équipe, ou après un changement de pièce) : ses offres disparaissent pour les
    autres jusqu'à la nouvelle validation.
- **Motif** : la demande. La confiance des voyageurs, et pas de travail en plus : la validation d'identité suffit.
- **Décidé seul** :
  - **Démo** : les propriétaires de démonstration (`DemoSeeder`) sont identifiés.
  - **Tests** : une offre fabriquée (`OfferFactory`) a par défaut un auteur identifié ; `withUnidentifiedOwner()` pour
    le contraire.
  - **Base locale** : à la demande de l'humain (« faire une requête pour identifier tout le monde »), les 5 comptes non
    identifiés ont été identifiés. Cela ne vaut que pour la base locale.
- **Portée** : `Modules/Offer/app/Models/Offer.php`, `Policies/OfferPolicy.php`, `Lists/OfferListing.php`,
  `lang/*/offer.php`, `database/seeders/DemoSeeder.php`, `database/factories/OfferFactory.php`.
- **Corollaires** :
  - **Filtre « Membre identifié »** de la recherche : « Non » ne trouve plus rien. Le filtre est désormais inutile, à
    retirer si l'humain le veut.
  - **Fiche** : la ligne « Identifié » vaut toujours « Oui » pour les autres.
  - **« Propriétaires »** de la visibilité du profil : ce sont toujours les membres qui ont au moins une offre, quel que
    soit son état.
- **Tranché par** : l'humain (demande dans le chat)

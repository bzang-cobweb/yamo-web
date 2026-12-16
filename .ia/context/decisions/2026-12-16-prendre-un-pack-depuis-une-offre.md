# `2026-12-16` — « Prendre un pack » depuis la page d'une offre, en étapes dans un panneau

- **Type** : décision
- **Question posée** : « page offre -> pack : si l'utilisateur n'a encore créé aucun pack, formulaire dans un panel qui
  reprend le texte qui est dans packs […] si l'utilisateur a déjà au moins un pack : il y a de la place dans un pack
  existant ou l'offre est déjà dans un pack → formulaire actuel ; il n'y a pas de place → formulaire dans un panel avec
  un texte qui indique qu'il n'y a pas de place […] » (humain, chat du 2026-12-16). Deux ajouts à l'app présentés et
  acceptés (« Ajouter les deux à l'app ») ; packs listés : « En cours et en attente ».
- **Décision** : le lien « Pack » de la page d'une offre :
  - dans un pack, ou un pack du compte a une place : « Choisir un pack », inchangé ;
  - sinon : « Prendre un pack » (`subscription.pack.take`) dans un panneau, le nom de l'offre sous son titre. Étapes :
    1. seulement si le compte a des packs ouverts (en cours ou en attente de paiement), tous pleins : le bouton
       « Prendre un nouveau pack » seul, dans le contenu (les autres étapes gardent le bouton fixé en bas) ; « 2 packs
       disponibles » en sous-titre du formulaire et « Aucun de vos packs n'a de place pour cette offre. » en description
       — à cette étape seulement (« seulement la première ») ;
    2. les formules proposées au compte (comme « Packs »), sans recherche, une seule, la gratuite cochée d'office si elle
       est proposée ; au-dessus, toujours le texte de « Packs » (à quoi sert un pack, son paiement : « à chaque étape où on
       affiche les packs de base il faut mettre le texte qui est dans packs ») ; pas sur l'étape des packs pleins ;
       bouton « Prendre ce pack » ;
    3. le nom du pack, obligatoire, avec au-dessus à quoi il sert (« Donnez un nom à votre pack pour le retrouver
       facilement parmi vos packs. Vous pourrez le changer depuis sa page. », sans exemple) ;
       « Enregistrer » prend le pack et y met l'offre : gratuit, il démarre et l'offre est affichée ; payant, l'offre y a
       sa place sans dates jusqu'au paiement. Le panneau se ferme sur « Pack pris, l'offre y est ajoutée. S'il est
       payant, sa référence et le paiement sont dans « Mes packs ». ».
  - aucune formule proposée : « Packs », comme avant.
  Textes à gauche (« ne pas centrer les textes »), sans « Étape x sur y » (« ne pas afficher l'étape x/y ») ; dans le
  panneau, la flèche de l'en-tête revient à l'étape précédente dès la deuxième (« il n'y a pas de flèche retour sur le
  header »), la croix ferme.
  Packs terminés ou refusés seulement : comme sans pack (deux étapes). Le bouton du bas « Prendre un pack » mène toujours
  à « Tarifs ».
- **Mécanisme** : serveur — `PackTakeForm`, `POST /api/v1/subscription-packs/take/{type}/{id}`
  (`SubscriptionPackController::take`, règle `extend` de la cible), `SubscriptionService::openPacksFor()`,
  `plansToBuyFor()`, `buyPackFor()` ; `OfferSpaceMenu` ; `Step::nextLabel()` et `Form::showsStepProgress()` (paquet form, `next_label`, `step_progress`).
  App — capacités génériques : le bouton d'une étape affiche `next_label` servi (sinon « Suivant ») ; une liste (`display:
  list`) en `readonly` sans coche (retirée depuis) ; `step_progress: false` masque
  « Étape x sur y » ; un formulaire à étapes en panneau (`FormSheet`) a ses propres retours d'étape et la flèche de
  l'en-tête du panneau.
- **Portée** : serveur et app ; tests `PackPurchaseTest`, `OfferSpaceApiTest`, `FieldTest` ; app `FormSteps`,
  `OptionalChoice`, `FormSheet`. Nouvelle version de l'app nécessaire.
- **Révisions** (même jour) : textes à gauche, sans « Étape x sur y », flèche de retour dans le panneau ; puis le texte
  de « Packs » retiré quand les packs sont pleins, « Prendre un nouveau pack », le texte sur le nom à l'étape du nom ; puis le texte de « Packs » sur l'étape des formules
  dans tous les cas, le nom de l'offre en sous-titre du panneau, le texte du nom sans exemple ; puis l'étape « pas de
  place » complétée par « Prenez un nouveau pack pour l'afficher. » et sans la liste des packs (« enlever le champ qui
  affiche les packs existants ») : la liste en lecture seule de l'app n'y sert plus, puis retirée de l'app (« retirer la
  liste en lecture seule de l'app ») ; puis son bouton dans le contenu
  (« mettre le bouton prendre un nouveau pack dans la zone de contenu ») : une capacité d'app de plus, acceptée
  (« Seulement cette étape (app) »), `Step::inlineSubmit()` / `inline_submit` ; puis « Vous avez 2 packs » en titre de cette étape (« mettre un sous-titre
  qui indique quand même combien de packs l'utilisateur a ») et plus « Prenez un nouveau pack pour l'afficher. » ; puis
  « x packs disponibles » en sous-titre du formulaire et le texte en description (« le style est trop grand, utiliser
  plutôt le sous-titre et le texte dans la description du formulaire »), à la première étape seulement : une capacité
  d'app de plus, acceptée (« Seulement la première »), `Form::introOnFirstStepOnly()` / `intro_first_step`.
- **Tranché par** : humain.

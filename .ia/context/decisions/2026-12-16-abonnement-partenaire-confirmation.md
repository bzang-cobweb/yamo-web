# `2026-12-16` — Abonnement d'un partenaire : une étape de confirmation avec la référence et le paiement

- **Type** : décision
- **Question posée** : « je veux qu'une fois l'abonnement choisi, on affiche les informations de paiement et la
  référence comme une étape de confirmation » (humain, chat du 2026-12-16).
- **Décision** : après « Choisir cet abonnement », le panneau « Abonnement » ne se ferme plus : il affiche « Abonnement
  choisi. » et se recharge sur l'abonnement pris, en lecture seule — sa formule et son prix (« 12 mois · 90 000
  FCFA »), sa référence, son statut (« Paiement en attente ») — avec dessous les indications de paiement de son pays,
  sans bouton ; la croix ferme. Une formule gratuite, validée aussitôt : la même étape, « Validé », sans indications.
  Pour ses administrateurs ; tant qu'un abonnement attend son paiement, le formulaire s'ouvre sur cette étape.
- **Mécanisme** : `SubscriptionExtendForm` pour un partenaire : envoi en `reload` (`form.chosen`) ; `forRecord` ouvre
  l'étape de confirmation à ses administrateurs même quand la règle `extend` refuse (abonnement en attente) ; champs en
  lecture seule, `description` = `Setting::paymentInstructions`, `hidesSubmit`. Serveur seulement (`reload` déjà connu
  de l'app, dans un panneau aussi). « Prolonger ce pack » inchangé.
- **Portée** : serveur seulement ; test `SubscriptionTest`.
- **Révision** (2026-12-17) : « le but est de faire une step supplémentaire du formulaire qui affiche le message de
  succès et ensuite les informations de paiement » : l'étape montre d'abord le succès — « Abonnement choisi » en titre,
  puis « Votre demande est enregistrée. Réglez-la avec sa référence ci-dessous : l'affichage démarre ou se prolonge dès
  réception du paiement. Vous retrouverez ces informations dans le fil de l'abonnement. » — ensuite les informations de
  paiement : formule et prix, référence, statut, et « Paiement » (les indications du pays, en lecture seule). Gratuit :
  « Abonnement validé », « Votre partenaire est affiché sur l'application pendant sa durée. » ; clés `confirm.*`.
- **Révision** (2026-12-17) : « je vais changer le rendu de la page abonnement quand elle a un abonnement », puis « 2 » :
  l'étape n'est plus le formulaire « Abonnement » rechargé mais un formulaire à elle, `subscription.confirmation`
  (`?record={achat}`), que l'envoi désigne (`POST /api/v1/partners/{partner}/extend` répond `{"next": …}`) et que l'app
  ouvre à sa place dans le même panneau (suite `next`, décision 2026-12-17-etape-apres-envoi). Elle montre cet achat-là,
  quoi que devienne le rendu du formulaire « Abonnement » ; pour ceux qui gèrent son pack. Le formulaire « Abonnement »
  redevient celui des formules seulement.
- **Révision** (2026-12-17) : « le panneau de confirmation n'est pas le même » (sa hauteur) : le formulaire des formules
  d'un partenaire et sa confirmation sont servis à la hauteur maximale (`fitsContent()` faux), le panneau ne change
  plus de hauteur.
- **Révision** (2026-12-17) : « changer le titre abonnement choisi par confirmation » : le titre de l'étape est
  « Confirmation » (validé compris) ; « la notification success apparaît seulement à la fermeture du panel » : le message
  paraît en passant à l'étape, la fermeture relit seulement l'écran dessous (app, `FormSheet`).
- **Tranché par** : humain.

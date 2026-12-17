# `2026-12-17` — Une étape servie après l'envoi : la suite `next`

- **Type** : décision (capacité d'app)
- **Question posée** : « je vais changer le rendu de la page abonnement quand elle a un abonnement […] cette solution va
  fonctionner comment dans ce cas ? » ; deux voies présentées (un repère côté serveur, ou une vraie étape servie après
  l'envoi, avec un changement d'app) ; réponse : « 2 » (humain, chat du 2026-12-17).
- **Décision** : une nouvelle suite d'envoi, `next` (`SuccessAction::NEXT`) : la réponse de l'envoi donne `next`, le
  lien de l'app d'un formulaire (`/profile/subscription.confirmation?record=12`), que l'app ouvre à la place du
  formulaire envoyé — dans le même panneau, qui reste ouvert, sinon en remplaçant l'écran. Le message est porté par ce
  formulaire suivant. Sans lien dans la réponse : comme `close` (sinon retour). Une fois passé à l'étape suivante, fermer le panneau compte
  comme la fin de l'envoi : l'écran dessous se relit (la page du partenaire montre « Paiement en attente »). L'étape dépend de ce que l'envoi a fait,
  pas de l'état de la cible.
- **Mécanisme** : web — `SuccessAction::NEXT`. App — `ProfileFormService` (résultat `next` quand la réponse a un lien
  `/profile/…`), `afterSuccess` et `SuccessHandlers.next` (par défaut `router.replace`), `ProfileForm`, `FormSheet`
  (le formulaire montré change sur place). Premier usage : l'abonnement d'un partenaire (décision
  2026-12-16-abonnement-partenaire-confirmation).
- **Portée** : web et app ; tests `SubscriptionTest` ; app `after-success`, `profile-services`, `FormSheet`. Nouvelle
  version de l'app nécessaire.
- **Tranché par** : humain.

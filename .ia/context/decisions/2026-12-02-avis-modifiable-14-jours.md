Remplacée par : 2026-12-25-contrat-moderation-et-delai-des-avis.md

# `2026-12-02` — Un avis se modifie pendant 14 jours, puis il est figé

- **Type** : décision
- **Remplace en partie** : 2026-11-22-avis-apres-demande-terminee.md (« un avis déjà donné reste modifiable »)
- **Question posée** : l'humain, dans le chat, le 2026-12-02 : « jusqu'à quel moment on peut modifier un avis » ;
  constat : sans limite ; proposition : 14 jours après sa publication, réglable ; réponse : « Oui, 14 jours ».
- **Ce qui est retenu** :
  - Réglage du back-office « Délai de modification d'un avis » (`settings.review_edit_days`, vide : 14,
    `Setting::reviewEditDays()`), migration `2026_12_02_190000`.
  - `OfferReview::isEditable()` : jusqu'à `created_at` + délai. Après, `OfferPolicy::review` refuse (« Le délai pour
    modifier votre avis est passé. », fr/en/de) : ni formulaire, ni enregistrement ; la fiche sert `can_review: false`
    et la page de la demande n'a plus de bouton (l'avis reste dans « Info »).
  - Le retirer reste permis côté serveur (`OfferPolicy::deleteReview`, route `review.destroy`). L'app ne montre
    « Retirer » qu'avec `can_review` : après le délai, elle ne le propose pas (le changer demande l'app).
  - Le délai court depuis la publication de l'avis, pas depuis sa dernière modification (sinon chaque modification le
    prolongerait).
- **Motif** : un avis reste un témoignage daté et ne sert pas de moyen de pression.
- **Portée** : web (`Setting`, `SettingResource`, migration, `OfferReview`, `OfferPolicy`, routes,
  `BookingThreadDetailsService`, textes, `OfferReviewApiTest`). Rien dans l'app.
- **Tranché par** : l'humain (choix dans le chat) ; le point de départ du délai et la suppression permise côté
  serveur : décidé seul.

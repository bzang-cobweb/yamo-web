RAPPORT QA — page de l'offre (2026-12-05-mes-offres-comme-mes-partenaires)
Go : oui
Base du verdict : rejoué moi-même — `ddev exec php artisan test` : 1163 passés (8660 assertions), 0 échec, 82 s ; pint --test sur les 13 fichiers PHP du commit : PASS ; git status web : seuls 2 fichiers .ia non suivis (pas de code), mobile : aucun changement ; diff de PartnerSpaceMenu et ExtendAction relu (pageTarget reprend à l'identique la logique de l'ancien bloc : publiée seulement, fil, formules, page Abonnement, sinon info ; ExtendAction::apply n'a plus d'appelant) ; test jetable (supprimé) : stats avec note 4,5 / 3 avis -> « 4,5 · 3 avis », vues 12, clics 3 ; sous-page inconnue `.foo` -> 404 ; sans domaine actif -> 404 ; menu d'une offre publiée = Voir / Dépublier / Supprimer (DELETE, confirm, destructive, back) ; routes publish, unpublish, destroy, extend existent ; mobile : useServedEntry / profileSubmission jouent method+endpoint+success reload|back, form, link, footer.
Ne couvre pas : exécution réelle sur appareil ou simulateur (rendu des lignes `info`, de l'en-tête, du menu ⋮) ; HomeApiTest « boosted offers » (n'a pas échoué) ; contenu des décisions .ia/context ; traductions de/en (non relues) ; autre compte -> 404 relu dans le test du commit (passe), non rejoué à part.

Bloquants : 0

Majeurs : 0

Mineurs : 2
- Modules/Offer/app/Support/OfferSpaceMenu.php (statistics) : la note est affichée même si l'offre ne montre pas ses avis (la carte garde `showsReviews()` : OfferListing.php:305). Écart d'affichage pour le propriétaire seulement, sans conséquence si showsReviews ne concerne que le public.
- Libellé « Retirer » devenu « Supprimer » (lang offer.space.remove) : changement de texte non demandé par le contrat ; le test OfferApiTest a été mis à jour en conséquence. Le test OfferSpaceApiTest ne couvre ni « sans domaine actif -> 404 » ni la note / les favoris non nuls (vérifiés ici à la main, sans test pérenne).

Tests réécrits (critère 6) : OfferApiTest (carte : link, actions vides, delete/edit nuls ; Voir, Supprimer, Publier/Dépublier/rien pour verrouillée et archivée, endpoint et message de Publier conservés), OfferCalendarApiTest (lien Calendrier et jour à traiter, même assertion transposée ; l'assertion « pas de Demandes reçues » retirée, sans objet sur la page), OfferVisibilityApiTest (Prolonger = footer non nul), SubscriptionTest (Prolonger/footer, Abonnement brouillon null, liste et fil identiques) : aucune règle métier affaiblie.

RAPPORT QA — 2026-12-25-moderation-et-delai-des-avis (contrat specs/2026-12-25-moderation-et-delai-des-avis.md + filtre « Concerne »)
Go : oui (0 bloquant), avec 1 majeur à corriger avant livraison

Base du verdict (rejoué par la QA, arbre non commité du 2026-12-25) :
- `ddev exec php artisan test --compact` sur ReviewRemovalAndDeadlineTest, OfferReviewApiTest, GuestReviewApiTest, ReviewResourceTest, OfferReviewsAndAccessTest : 38 passés (525 assertions).
- Idem sur Modules/Auth/tests, ConversationFiltersTest, tests/Feature/ApplicationTest : 452 passés (3594 assertions).
- Essais annulés sur MariaDB (scripts qa-*.php retirés) : clés fr/en/de de measure, review, guest_review, settings sans manque ; recherche accentuée dans `offer_title` correcte ; notes enregistrées des annonces égales aux avis publiés avant et après `review:refresh-summaries` ; scénario « avis de l'annonceur retiré avant que le client note » (mineur 1).
- Lecture du diff et des lectures d'avis (app, API, listes, fiche, fil, profil, résumé du client, commandes, back-office) : la règle « à l'aveugle » et l'exclusion des avis retirés tiennent sur les chemins lus ; aucune fuite de note ou de commentaire trouvée.

Ne couvre pas :
- Critère « les écrans sont vus dans l'app et au back-office » : NON vérifié (ni simulateur ni navigateur, sur consigne). Il reste à prouver.
- Suite complète, envoi réel d'e-mails et de SMS, files réelles, concurrence réelle, `down()` de la migration.
- Qualité linguistique en/de, contenu des conditions au plan juridique.
- Grille `bza-dev:documentation` : fichier introuvable sur ce poste, non appliquée ; la documentation n'a été comparée qu'au code.
- Exclus sur consigne : AddPartnerToConversation.php, storage/junit.xml, .claude/skills/une-seule-fois.

Bloquants : 0

Majeurs : 1
1. La fiche d'un membre ne montre pas ses avis retirés dans « Mesures », contrairement à la documentation.
   - Modules/Auth/app/Filament/Resources/UserResource/Schemas/UserForm.php, getMeasuresTab() (~l. 215-245) : l'onglet n'est visible que pour avertissements, annonces désactivées ou supprimées, ou compte fermé ; aucune entrée pour `REVIEW_REMOVED`.
   - docs/blocage-et-suspension.md (fin de « La suite d'un signalement ») affirme : « La fiche d'un membre a un onglet « Mesures » : ..., ses avis retirés, sa fermeture. »
   - Scénario : retirer l'avis d'un membre sans autre mesure, ouvrir sa fiche : pas d'onglet « Mesures » (le fil reste accessible par le bouton de messages, EditUser.php:109). Corriger l'onglet ou la phrase.

Mineurs : 5
1. Message faux après retrait. Modules/Offer/app/Forms/OfferReviewForm.php:132 et BookingReviewGuestForm.php:127 testent l'avis « donné », retiré compris. Reproduit (formulaire client) : l'annonceur note, l'équipe retire, le client ouvre son formulaire : « L'annonceur a déjà donné son avis : vous le lirez une fois le vôtre envoyé. » Il ne le lira jamais (et « ne voit plus l'avis retiré », contrat §3). Formulaire annonceur : même code, lu seulement.
2. Notes enregistrées non recalculées dans deux cas (lu dans le code, non reproduit). RefreshReviewSummariesCommand.php:24-26 ne prend que les séjours dont la date limite vient de passer (4 jours). a) Au déploiement : un avis seul écrit sous l'ancienne règle, récent, sur un séjour fini depuis plus de 18 jours, devient public en direct sans que la note de l'annonce suive : lancer `review:refresh-summaries --all` au déploiement (non documenté). b) Changer le délai au back-office : même décalage ; l'allonger recache en outre des avis déjà publics, que la note enregistrée compte encore.
3. Auteur suspendu : aucun e-mail au retrait ni à la remise (MemberMeasureService.php, reviewRemoved : `if (! $author->isSuspended())`), et pas d'alerte à son retour. Le contrat §4 dit « E-mail obligatoire, quels que soient ses réglages » ; docs/avis.md dit qu'il lit le fil à son retour. À trancher.
4. Retirer, remettre, retirer de nouveau le même avis ouvre un second fil (reviewRemoved crée toujours une mesure), alors que le contrat dit « Un fil par avis retiré ». Lu, non rejoué.
5. database/seeders/DemoSeeder.php (~l. 315-330 et 475) : firstOrCreate/updateOrCreate ignorent les avis retirés ; rejouer le seeder après un retrait sur un séjour de démonstration heurterait l'unicité de `booking_id`. Développement seulement ; lu, non rejoué.

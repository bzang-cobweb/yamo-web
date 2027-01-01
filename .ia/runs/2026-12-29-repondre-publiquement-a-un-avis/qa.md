RAPPORT QA — 2026-12-29-repondre-publiquement-a-un-avis (arbre non commité, 2027-01-01)
Go : oui, borné (critères 1 à 8, textes du critère 9, critère ajouté composed_title). La partie « vu dans le simulateur » du critère 9 n'est pas vérifiée.

Base du verdict (rejoué moi-même) :
- web, `ddev exec php artisan test --compact` : 1618 tests passés, 14504 assertions (SQLite en mémoire)
- mobile, `npx jest` : 95 suites, 806 tests passés ; `npx tsc --noEmit` : aucune erreur
- 6 tests d'attaque jetables, dans /tmp du conteneur (supprimés) : listes anonymes, fuite (page d'annonce, /offers/{id}/reviews, recherche : aucune), panneau d'un tiers (404), avis caché de nouveau, avis retiré avant l'envoi de l'e-mail, suppression par le client d'un avis public (réponse supprimée), e-mail en/de, une seule requête sur les réponses pour la liste d'un annonceur, fil « Réponse retirée » (menu « Voir la réservation », filtre), réponse toujours retirée après remise de l'avis
- lecture du diff web et mobile

Critère par critère : 1 oui (voir mineur 5) ; 2 oui ; 3 oui ; 4 oui ; 5 oui ; 6 oui ; 7 oui ; 8 oui ; 9 textes fr/en/de présents, simulateur non vérifié ; composed_title sans adresse : oui (OfferDetailApiTest, adresse montrée et cachée).

Ne couvre pas :
- rendu réel dans l'app (simulateur interdit pendant cette passe) : réponse longue, clavier sur le panneau ajusté au contenu, rafraîchissement après publication
- MariaDB : aucun test ni écriture sur la base locale (la migration y apparaît déjà passée)
- concurrence : lue dans le code, non rejouée
- envoi réel des e-mails par la file ; openapi.json
- fichiers exclus : AddPartnerToConversation.php, storage/junit.xml, .claude/skills/une-seule-fois

Bloquants : 0

Majeurs : 0

Mineurs : 6
1. Avis caché de nouveau : le client lit encore la réponse dans le panneau de son propre avis. `Modules/Offer/app/Forms/ReviewShowForm.php:126-136` ne teste pas `isRevealed()`. Rejoué : avis public et répondu, puis séjour « rétabli » aujourd'hui (`no_stay_decision = restored`) : liste vide, annonceur 404, mais `GET forms/offer.review.show?record={id}.given` sert la réponse. Le contrat §3 dit « caché de nouveau, elle se cache ». Même effet attendu si le délai des avis est allongé au back-office (non rejoué).
2. E-mail en file quand l'avis n'est plus public : `Modules/Offer/app/Notifications/ReviewReplied.php:37-40` ne regarde que la réponse. Rejoué : avis retiré par l'équipe (ou caché de nouveau) avant l'envoi, `shouldSend` = true ; le message dit « Sa réponse est publique, sous votre avis ». À l'inverse, par lecture : réponse publiée puis supprimée avant l'envoi, puis republiée, le client n'est jamais prévenu.
3. Concurrence (lecture du code) : `Modules/Offer/app/Services/ReviewReplyService.php:23-31` verrouille l'avis, pas la réponse, et lit celle-ci sans verrou, alors que le retrait par l'équipe verrouille la ligne de la réponse. Un retrait validé entre la ligne 24 et la ligne 31 n'est pas vu : le texte est modifié après retrait, et c'est ce nouveau texte que « Remettre » republierait. De même, une suppression concurrente (`delete`, l.43-46, sans verrou sur l'avis) peut laisser le texte réécrit dans la ligne supprimée. Fenêtre très étroite.
4. Conditions : « une seule fois par avis » (`resources/legal/fr/terms.md:138`, « once per review » en, « einmal pro Bewertung » de) ne dit pas le comportement : une réponse à la fois, qu'il peut supprimer puis republier. Le contrat dit « Une réponse par avis ».
5. Formulation du critère 1, à signaler à l'humain : un visiteur non connecté lit la réponse sur l'annonce, mais la liste des avis de la page de l'annonceur (`offer.member.advertiser_reviews`) répond 401 sans compte. C'est la règle d'accès existante de la page d'un membre (l'avis n'y est pas lisible non plus) ; le test de l'auteur la lit avec un compte connecté.
6. `docs/reservations-rappels.md` (tableau des messages, qui liste « Nouvel avis sur votre annonce ») ne mentionne pas l'e-mail « a répondu à votre avis » au client. Hors des deux docs demandées par le contrat.

RAPPORT QA — nuit 2026-11-28 (deuxième) : panneau de connexion et profil
Go : oui
Base du verdict : rejoué moi-même — web `ddev artisan test --compact` : 1044 passed (7093 assertions) ; `pint --test --dirty` : PASS ; mobile `npx tsc --noEmit` : sans erreur ; `npx jest` : Test Suites 76 passed / 76, Tests 500 passed / 500. Code lu : CodeForm, UserPhoneListing, ProfileMenuKey::descriptionFor, ProfileMenuService, routes, EmailChangeController, PersonalDataService, FormResource, ListingResource, lang fr ; app AuthFlow, AuthSheet, AuthCodeStep, WelcomeBackStep, CodeSheet, BottomSheet, DynamicForm, ProfileMenuLink(s), useItemActions, ProfileListScreen. Clés d'API cohérentes : submit.hidden (FormResource -> FormSubmit.hidden -> DynamicForm), description (ProfileMenuService -> ProfileMenuLinks), header_actions (ListingResource -> ProfileListScreen:226), auth.code?challenge= (AuthCodeStep, CodeSheet), auth.panel.signIn/signUp (mobile.php fr -> AuthFlow).
Ne couvre pas : rendu réel (simulateur/navigateur, centrage visuel, flèche de retour, menu trois points), auto-envoi du code sur appareil, textes en/de relus, libellés masqués PII (renommages « identification », « phone numbers ») non vérifiables, envoi réel d'e-mails/SMS, mobile non testé avec le serveur réel (API simulée côté Jest).

Bloquants : 0

Majeurs : 0

Mineurs : 2
- Modules/Auth/app/Forms/UserPhoneForm.php:42 : « Ajouter un numéro » garde un titre (non demandé vide par la demande ; cohérent avec le contrat, à confirmer par le produit).
- mobile : la clé `auth.previousStep` (« Étape précédente ») reste dans mobile.php fr:24 alors que le lien est remplacé par la flèche ; code mort probable.

Couverture de la demande d'origine : panneau (titres par étape, code sans libellé/bouton, retour en en-tête, accueil après connexion), lignes grises, formulaires e-mail/téléphone/mot de passe/résidence/contact d'urgence, « Mes données » par code, suppression du compte, actions des cartes de numéros : couverts. Écarts annoncés au contrat (contact d'urgence sans champs d'adresse, menu « ⋮ » à un seul lien, pseudonyme = colonne name) : acceptés, aucun écart non annoncé constaté.

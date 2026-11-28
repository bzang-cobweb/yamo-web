RAPPORT QA — nuit 2026-11-28 (3), pages du profil
Go : oui

Base du verdict : rejoué moi-même. web : `ddev artisan test --compact` = 1052 passed (7185 assertions) ; Pint `--dirty` PASS (3 files). mobile : `npx tsc --noEmit` sans erreur ; Jest : Test Suites 76 passed / 76, Tests 505 passed / 505. Code lu : formulaires Auth, ProfileMenuService, PhoneChangeService, UserPhoneService, PhoneOwnership, UniquePhone, ContactVerificationService, Country, CodeScreen, code-page, ChallengeFlow, useItemActions, BackHeader.
Ne couvre pas : rendu réel dans le simulateur (croix à droite, absence de bouton, geste retour) ; réponses HTTP de l'API locale en direct ; en/de hors clé confirmationCode ; concurrence réelle (courses) ; mise en base de données de production.

Bloquants : 0

Majeurs : 0

Mineurs : 3
- Écart déclaré, jugé légitime : PhoneChangeService.php:~44 (branche `change_phone`) : si un autre compte porte le numéro comme principal (non vérifié ou inactif), le numéro n'est pas enregistré avant le code (index unique de users.phone). Le critère « apparaît dans la liste avant le code » n'est donc pas tenu dans ce seul cas ; c'est le prix de la règle `numero-non-verifie` (rien n'est retiré à quelqu'un sans preuve). Sécurité : correcte.
- Un compte authentifié peut désormais « réserver » un numéro libre non vérifié (PhoneChangeService, UserPhoneService) : le vrai titulaire s'inscrit par SMS (release) sans gêne, mais ne peut plus le saisir comme autre contact d'une inscription par e-mail (`UniquePhone(proven:false)` / `isHeld`). Cohérent avec la décision, surface un peu élargie. Un numéro vérifié d'un autre compte reste inatteignable (isTaken + isTakenAsExtra contrôlés, 422).
- PhoneChangeService.php (~l.68-75) : un numéro supplémentaire vérifié promu principal par POST me/phone perd sa vérification (supprimé puis recréé non vérifié) ; ContactVerificationService::complete ne revérifie pas isTakenAsExtra au code (fenêtre étroite, le SMS part au numéro).

Couverture de la demande d'origine : tous les points sont servis (icônes du sous-menu, champ pseudonyme retiré, titres e-mail/numéro/mot de passe/identité/suppression, sous-titre du numéro retiré, aide conservée, select du type de pièce, pays tous pays sans toucher country_id, note « non partagé » retirée, suppression : titre et sous-titre vides + notice entière). Page du code : titre « Code de confirmation », croix à droite sans flèche, sans bouton, pour formulaires et actions de liste ; CodeSheet supprimé, aucun usage restant. Aucun écart non annoncé trouvé.

RAPPORT QA — 2026-12-05-invitations-partenaire (commit faf59efa)
Go : oui
Base du verdict : rejoué moi-même
- `ddev exec php artisan test` : 1157 passés, 8581 assertions, 0 échec (86 s).
- `ddev exec vendor/bin/pint --test` sur les 24 fichiers PHP du commit : PASS.
- `git status` web : seuls 2 fichiers .ia non suivis, étrangers au commit ; `git status` mobile : vide.
- Relecture du code (service, formulaire, requête, contrôleur, routes, policy, NotificationThreads, filtre, listener, migration).
- Sondes jetables (supprimées) : chemin téléphone/SMS avec 4 cas (compte vérifié, inconnu, membre, répété) : 4 réponses
  identiques (204, corps vide) ; SMS bien envoyé au contact sans compte, invitation rattachée au compte vérifié ; numéro
  invalide et e-mail invalide : 422 indépendant de l'existence d'un compte ; rattachement à la vérification d'un
  téléphone (0 avant, 1 notification après) ; autre compte qui répond : 404 ; réponse inconnue : 422, statut inchangé.
- Les 6 tests de PartnerInvitationTest couvrent les critères 1 à 5 (existence, non vérifié, fil de l'invité, membres,
  accepter/refuser/expirée, e-mail sans compte, liste masquée, annulation, 403 non-admin, 404 étranger).

Critères : 1 OK (réponses identiques, 204 vide ; validation indépendante du compte ; 403 membre non admin, 404 étranger) ;
2 OK (notification sans user_id, donc non visible via « actions propres » ; exclue du fil de groupe par type) ;
3 OK ; 4 OK (seul un contact vérifié rattache : verifiedAccount() et claimFor()) ; 5 OK ; 6 OK ; 7 OK (le NOT IN ne
s'applique que si un type est inscrit, les autres types gardent le fil ; migration create/dropIfExists, additive).

Ne couvre pas : timing réel en production (les envois sont en file ; en test la file est synchrone, donc aucune mesure de
latence) ; envoi réel d'e-mail ou de SMS ; l'accès non authentifié à /partner-invitations/{id}/answer (ma sonde était
faussée par le jeton persistant du test ; la route déclare auth:sanctum, lu mais non rejoué) ; `migrate:rollback` non
exécuté sur la base (lecture du down() seulement) ; rendu côté app mobile ; concurrence (double acceptation simultanée) ;
le test instable HomeApiTest n'a pas échoué.

Bloquants : 0

Majeurs : 0

Mineurs : 2
- Modules/Partner/app/Services/PartnerInvitationService.php (answer) : le test d'ouverture se fait hors transaction, sans
  verrou ; deux réponses simultanées peuvent passer toutes deux (attach en double possible sur la table pivot).
  Peu probable, non bloquant.
- Modules/Partner/app/Services/PartnerInvitationService.php (invite) : l'expiration d'une invitation ouverte est
  repoussée sans message, mais l'e-mail reste envoyé en file pour une création : écart de latence possible entre un
  compte existant (notify en file avec DB) et un contact inconnu ; différence de timing théorique, non mesurée.

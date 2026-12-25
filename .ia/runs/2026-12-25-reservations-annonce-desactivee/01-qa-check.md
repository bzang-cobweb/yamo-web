RAPPORT QA — réservations d'une annonce désactivée (travail non commité, 2026-12-25)
Go : non

Motif unique du no-go : un critère de succès reste sans preuve (les deux fenêtres vues à l'écran). Aucun défaut bloquant trouvé dans le code, les textes ou la documentation. Le go est acquis sur ces trois points dès que la preuve d'écran est fournie et rejouable.

Base du verdict (rejoué moi-même)
- Tests nouveaux (BookingCancellationSinglePlaceTest, OfferDeactivationBookingsTest, BookingListenersTest) : 14 passés, 127 assertions.
- 21 fichiers de tests existants touchant annulation, suspension, fermeture et suppression de compte, signalements : 202 passés, 2397 assertions.
- Essai sur MariaDB 11.8.6 (services, tinker, transaction annulée, Notification/Mail/Queue fake) :
  - avant : 1 acceptée pas commencée, 1 en attente, 1 commencée le jour même ; « Les garder » ne change rien ;
  - annulation ensuite : 2 annulées, le séjour du jour gardé ; un seul avis par client, aucun pour le séjour gardé ; l'annonceur non compté en non lu dans ces fils ;
  - annonceur supprimé (soft delete) : la réservation est annulée et le client prévenu ;
  - nombres de réservations, mesures, messages et comptes identiques avant et après (48, 5, 275, 6).
- Textes des cas existants comparés à HEAD dans le code : mêmes clés, mêmes remplacements, mêmes destinataires pour suspension, compte fermé, compte supprimé et annulation par le client. Les fichiers lang/*/booking.php ne reçoivent que des ajouts.
- Double alerte ou alerte perdue : un seul listener, synchrone ; BookingCancelled a un seul point d'envoi ; rien trouvé.
- Textes fr/en/de ajoutés (booking, measure, conditions) lus : cohérents entre eux et avec le contrat. Version des conditions non modifiée.

Ne couvre pas
- L'affichage réel en navigateur des fenêtres « Désactiver », « Traiter » et « Annuler ses réservations » (mise en page, choix, confirmation). Les tests Livewire vérifient le texte, pas l'écran.
- La suite de tests complète (lancée ailleurs).
- Les pages Filament sur MariaDB (seuls les services y ont été essayés), la concurrence réelle entre deux connexions, l'envoi réel des e-mails et SMS.
- L'application mobile.
- Hors périmètre demandé : AddPartnerToConversation.php, storage/junit.xml, OfferResource.php, lang/*/offer.php, OfferReactivationTest.php, OfferTeamRemovalTest.php. Non examinés non plus : la skill « une-seule-fois » (non suivie) et storage/media-library/.
- Les fichiers bza:lois/preuve.md et bza-dev:preuve-navigateur n'ont pas été trouvés dans le dépôt : jugement fait sur la définition donnée dans mon rôle.

Bloquants : 1
- specs/2026-12-25-reservations-d-une-annonce-desactivee.md, « Critères de succès » : « les deux fenêtres sont vues à l'écran ». Aucune capture ni parcours rejouable ne m'a été transmis, et .ia/runs/ ne contenait aucun dossier pour ce travail. Critère non vérifié (et non constaté en échec).

Majeurs : 0

Mineurs : 4
- Modules/Auth/app/Services/MemberMeasureService.php:72-75 — « Annuler ses réservations » sur une annonce désactivée sans mesure ouverte (statut posé à la main : le bouton s'y affiche) : les clients sont prévenus, mais l'annonceur ne reçoit ni message dans un fil ni alerte. Le contrat dit qu'il « l'apprend dans le fil de la désactivation » ; ce fil n'existe pas dans ce cas. Constaté à la lecture, pas rejoué.
- Modules/Offer/app/Services/BookingService.php:385 — dans le fil de la réservation, l'annonceur lit le texte écrit pour le client, dans la langue du client (essai : annonceur en allemand, « Your stay booking … Do not pay anything »). Mécanisme déjà en place pour la suspension, mais ici l'annonceur est actif et le lit.
- Modules/Auth/app/Notifications/MemberNotice.php:32 — par SMS, le texte est coupé à 140 caractères : « Ne versez rien », exigé par le contrat §3 pour une réservation acceptée, n'y figure pas (il reste dans le fil et l'e-mail). Limite déjà en place avant ce travail. Constaté par la longueur du texte, pas par un envoi.
- docs/annonce-supprimer-archiver.md:23-24 — « donnent le nombre de réservations ouvertes, puis un choix » : sans réservation ouverte la fenêtre ne montre rien, et avec seulement un séjour commencé il n'y a pas de choix.

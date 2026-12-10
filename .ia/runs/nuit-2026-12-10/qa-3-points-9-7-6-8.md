RAPPORT QA — chantier 2026-12-10-reservations-ameliorations, points 9, 7, 6 et 8
Go : oui
Base du verdict : rejoué moi-même.
- `ddev artisan test --compact` : 1242 passed (9497 assertions), 0 échec.
- `git diff a5b1aec0 HEAD -- composer.json composer.lock` : vide, aucune dépendance ajoutée.
- Point 9, sur MariaDB locale (utilisateur de la réservation 1499, requête `/api/v1/forms/offer.booking?record=` passée par le noyau depuis tinker, sans écriture) :
  - offre 6 (séjour avec caution) : « 45 000 FCFA / jour · Caution : 50 000 FCFA. Total : prix × durée + caution, dans le détail une fois envoyée. »
  - offre 5 (location au mois, 2 mois de caution, 3 d'avance, charges) : « Loyer : 60 000 FCFA / mois · à l'entrée : 2 mois de caution et 3 mois d'avance, soit 300 000 FCFA (sans charges). » : 5 × 60 000 = 300 000, correct.
  - offre 39 (caution seule, sans charges) : « … 2 mois de caution, soit 200 000 FCFA. » Pas de « (sans charges) », correct.
  - offre 24 (séjour avec caution) : même forme que l'offre 6.
- Point 7 : lecture du code. Le champ `arrival_instructions` est dans l'étape « Localisation » juste après `indication` (RentalDomain:508). Il est dans `accessAttributes()`, donc dans l'onglet « Accès ». Il est retiré des faits publics (`unset($facts[...])`). Le test `test_the_arrival_instructions_show_once_the_booking_is_accepted` passe : absent de la fiche, `group-arrival` absent en attente, présent après acceptation chez le client et chez le propriétaire. Aucune offre locale n'a de texte d'arrivée, et je n'ai rien écrit en base : l'affichage du bloc n'est donc pas rejoué sur MariaDB, seulement par le test SQLite.
- Points 6 et 8, sur MariaDB via `curl -k https://yamo.ddev.site` avec des URL signées générées par tinker :
  - `.ics` des réservations 1499 (séjour) et 1507 (visite) : 200, `text/calendar; charset=utf-8`, fins de ligne CRLF (`^M$`), `DTSTART;VALUE=DATE:20261214` / `DTEND;VALUE=DATE:20261218` pour le séjour, `20261213` / `20261214` pour la visite, `\,` échappé dans LOCATION, UID, DTSTAMP UTC.
  - Reçu 1499 (`lang=en`) : 200 HTML, avec référence, dates, statut, invité, hôte, voyageurs et prix (45 000 + caution 50 000 = 230 000, cohérent).
  - Reçu 1525 (terminée) : 200.
  - Sans signature : 403 (reçu et .ics). `lang` modifié : 403. Identifiant de réservation modifié : 403. Signature expirée : 403.
  - Réservation en attente (1513) avec lien valide : 404.
  - `expires` du lien = maintenant + 2 592 000 s, soit 30 jours exacts.
- Les 2 routes sont déclarées dans `RouteGuardTest` avec leur motif. La parité des clés fr/en/de est vérifiée par un script sur tous les modules : 0 écart. Les valeurs en/de ajoutées sont traduites, pas copiées du français.
Ne couvre pas :
- Le rendu des aides de l'étape 9 en en/de en live : le locale d'un compte connecté prime sur Accept-Language (`SetLocale`), mon utilisateur de test est en fr. Les clés sont à parité et les valeurs relues dans le diff, mais je n'ai pas vu le rendu en/de.
- Le rendu visuel et l'impression du reçu (aucun navigateur utilisé) ; l'importation du .ics dans un vrai calendrier (Apple, Google) ; le rendu du bloc « Arrivée » dans l'app.
- Le back-office Filament : onglet « Accès » vérifié par lecture de code, pas ouvert.
- L'envoi de la réservation et les montants une fois envoyée (hors du chantier).

Bloquants : 0

Majeurs : 0

Mineurs : 3
- Sécurité des liens signés. La signature `signed:relative` tient lieu de garde, sans session : c'est conforme à la décision. Le reçu n'expose que les noms affichés (`display_name`), pas d'e-mail, de téléphone ni de message, et l'adresse ne figure que dans le .ics, et seulement si `show_address`. Le lien vaut 30 jours pour quiconque le détient (il peut être transféré ou conservé dans un historique de navigateur) et ne peut pas être révoqué avant expiration. C'est inhérent au choix, assumé par la décision, et le reçu est `noindex`. À garder à l'esprit si on ajoute un jour des données plus sensibles au reçu.
- Les routes web sont dans le groupe `web` : les réponses signées posent des cookies `XSRF-TOKEN` et `stay-session` (constaté au curl). Sans conséquence fonctionnelle, mais inutile sur un lien destiné à être partagé.
- Le .ics ne replie pas les lignes à 75 octets (RFC 5545 §3.1, « SHOULD »). Une description ou une adresse longue donne une ligne plus longue : les clients courants l'acceptent. Incohérence d'apostrophe dans les textes fr : « à l'entrée » (droite) contre « d’avance » (typographique, texte existant).

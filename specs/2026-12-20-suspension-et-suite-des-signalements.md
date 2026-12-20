# Contrat — Suspendre un compte, et la suite donnée à un signalement

- **Demande** : « quelles actions entreprendre au cas où c'est avéré ? », puis « Oui, les construire » (humain, chat du
  2026-12-20) : les deux briques recommandées, suspendre un compte et noter la mesure prise sur un signalement.
- **Validation** : validé par l'humain le 2026-12-20 (« Valider le contrat »).

## Ce que j'ai compris

1. **Suspendre un compte**, depuis sa fiche dans le back-office, avec un motif obligatoire (interne) ; **réactiver**
   ensuite. Réversible : rien n'est supprimé.
   - Le membre suspendu ne peut plus se connecter : ses sessions sont fermées, une nouvelle connexion est refusée avec
     « Votre compte est suspendu. Contactez-nous pour en savoir plus. ».
   - Ses annonces ne sont plus affichées aux autres (comme hors période) et ne se réservent plus ; sa page de membre
     ne s'ouvre plus pour les autres.
   - Ses réservations en cours, ses conversations et ses partenaires ne bougent pas : l'équipe les traite au cas par cas.
   - Réactivé, tout revient comme avant.
   - Dans la liste des comptes : une pastille « Suspendu » et un filtre.
2. **La suite donnée à un signalement** : « Marquer traité » ouvre un petit formulaire :
   - la mesure prise : aucune, avertissement, contenu retiré, compte suspendu, compte supprimé ;
   - une note interne, facultative.
   Le détail affiche la mesure, la note, qui l'a traité et quand ; la liste affiche la mesure. « Compte suspendu »
   propose de suspendre le membre au même moment (avec le motif du signalement en motif par défaut).
3. **Les autres signalements** du même membre : leur nombre et un lien vers eux, sur le détail.

## Découpage prévu

1. Migrations additives : `users.suspended_at`, `suspension_reason`, `suspended_by` ; `member_reports.action`,
   `member_reports.note`.
2. Modèle et service : `User::isSuspended()`, `UserService::suspend/reactivate` (fermeture des jetons).
3. Connexion : refus pour un compte suspendu (toutes les voies de connexion), message traduit.
4. Visibilité : `Offer::scopeVisibleToOthers` exclut les annonces d'un compte suspendu ; la page d'un membre suspendu
   ne s'ouvre plus (404) pour les autres.
5. Back-office : actions « Suspendre » / « Réactiver » sur la fiche d'un compte, pastille et filtre dans la liste ;
   formulaire de « Marquer traité » ; mesure et note au détail et dans la liste ; autres signalements du membre.
6. Textes fr, en, de ; tests.

## Critères de succès

- Un compte suspendu ne peut plus se connecter ni utiliser une session ouverte ; réactivé, il le peut de nouveau.
- Ses annonces disparaissent des listes et de la réservation pour les autres, et reviennent à la réactivation.
- Un signalement traité garde sa mesure et sa note, visibles au détail ; ses autres signalements sont à un clic.
- Le super administrateur peut tout faire ; les autres selon les permissions de comptes (modifier pour suspendre).
- L'app n'a pas besoin d'une nouvelle version.
- Les tests des modules Auth, Offer, Partner et Subscription passent.

## Questions ouvertes (défaut appliqué sans réponse)

- **Prévenir le membre suspendu** : non, pas de message automatique (défaut) ; il l'apprend à la connexion.
- **Répondre à celui qui a signalé** : pas dans ce chantier (défaut).
- **Bloquer le numéro après une suppression** : pas dans ce chantier (défaut).

## Ce que j'ai décidé seul

- **Fiche d'une annonce d'un compte suspendu** : elle s'ouvre encore (comme hors période, « Plus disponible »), sans se
  réserver ; seules les listes et la réservation la perdent. Sa page de membre, elle, répond 404.
- **Refus de connexion** à deux endroits : dès le mot de passe (erreur sur `password`, aucun code envoyé) et au point
  central qui crée les sessions (`Challenges::token`, erreur sur `code`), pour les voies par code et un compte suspendu
  entre l'envoi et la validation du code.
- **On ne suspend pas son propre compte** depuis le back-office.
- **Motif de suspension depuis un signalement** : la note interne si elle est remplie, sinon « Signalement : <motif> ».
- **Un onglet « Suspension »** sur la fiche du compte (date, auteur, motif), visible seulement quand il est suspendu ;
  dans la liste, « Suspendu » sous le pseudonyme plutôt qu'une colonne.

## Ce qui a été fait

Migration (appliquée en local) ; `User::isSuspended`, `scopeNotSuspended`, `suspender` ; `SuspensionService` ; refus de
connexion ; masquage des annonces et de la page ; back-office des comptes (actions, onglet, filtre) ; signalements
(mesure, note, autres signalements, filtre par membre) ; textes fr, en, de. Tests : Auth 405, Offer + Partner +
Subscription + Conversation 520, verts ; recherche et accueil vérifiés sur MariaDB locale.

## Ce que je n'ai pas vérifié

- Le back-office à l'écran (actions, onglet, détail d'un signalement).
- L'app face à un refus de connexion : le message s'affiche-t-il sous le bon champ dans chaque écran de connexion.
- Les partenaires administrés par un compte suspendu : ils restent affichés (choix du contrat), non vérifié à l'écran.

## Ce qui reste en suspens

- Prévenir le membre suspendu, répondre à qui signale, bloquer un numéro après suppression (hors de ce chantier).

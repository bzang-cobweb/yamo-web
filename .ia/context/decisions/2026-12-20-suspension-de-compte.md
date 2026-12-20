# `2026-12-20` — Suspendre un compte, et la suite donnée à un signalement

- **Type** : décision
- **Question posée** : contrat `specs/2026-12-20-suspension-et-suite-des-signalements.md`, validé par l'humain le
  2026-12-20 (décision 2026-12-20-suspension-contrat).
- **Décision** :
  - **Suspendre / Réactiver** sur la fiche d'un compte au back-office (motif interne obligatoire ; pas son propre
    compte) ; un onglet « Suspension » dit depuis quand, par qui et pourquoi ; « Suspendu » sous le pseudonyme dans la
    liste, et un filtre.
  - **Suspendu** : ses jetons partent (plus de session) ; toute nouvelle session est refusée (« Votre compte est
    suspendu. Contactez-nous pour en savoir plus. »), dès le mot de passe et à la validation d'un code ; ses annonces
    sortent des listes et ne se réservent plus, leur fiche s'ouvre comme hors période ; sa page de membre répond 404 aux
    autres. Ses réservations, conversations et partenaires ne bougent pas.
  - **Réactivé** : tout revient.
  - **Signalement traité** : « Marquer traité » demande la mesure prise (aucune, avertissement, contenu retiré, compte
    suspendu, compte supprimé) et une note interne facultative ; « Compte suspendu » suspend aussi le membre (la note en
    motif, sinon « Signalement : <motif> ») ; mesure et note au détail, mesure dans la liste ; « Autres signalements de
    ce membre », leur nombre, vers la liste filtrée sur lui.
- **Mécanisme** : migration additive (`users.suspended_at`, `suspension_reason`, `suspended_by` ;
  `member_reports.action`, `note`) ; `User::isSuspended()`, `scopeNotSuspended()` ; `SuspensionService` ;
  `Challenges::token()` et `LoginService::attempt()` ; `Offer::scopeVisibleToOthers()` et `isVisibleToOthers()` ;
  `MemberController` ; `MemberReportActionEnum`.
- **Portée** : serveur seulement (modules Auth et Offer, back-office) ; l'app n'a pas de nouvelle version.
- **Tranché par** : humain (contrat validé).

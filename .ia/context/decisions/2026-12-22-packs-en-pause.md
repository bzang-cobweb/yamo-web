Remplace : 2026-12-22-suspension-et-packs.md

# `2026-12-22` — Compte suspendu : ses packs sont en pause et reprennent à la réactivation

- **Type** : décision
- **Question posée** : « est-ce que le plus simple n'est pas d'arrêter un pack en cas de suspension ? on a les packs qui ont
  aussi commencé pendant la suspension » (humain, chat du 2026-12-22).
- **Décision** : aucun pack ne court pendant une suspension ; il reprend à la réactivation avec les jours qui lui restaient,
  sans choix de l'équipe. Validé pendant la suspension, il garde toute sa durée. L'abonnement et la mise en avant d'un
  partenaire continuent. Le membre suspendu lit ce que deviennent ses réservations.
  Aucun message de suspension ne parle des packs : « vu que la suspension peut-être définitive, ne rien mentionner sur les
  packs dans toutes les communications de suspension » (humain) ; seul celui de la réactivation le fait.
- **Motif** : une seule règle, sans exception ni case à oublier ; la suspension coûte déjà la visibilité et les réservations.
- **Écarté** : la case décochée « Rendre les jours de suspension à ses packs » (construite, puis retirée) ; le remboursement.
- **Écarté aussi** : un statut « en pause » enregistré sur le pack (« non, garde le calcul actuel », humain) : la pause se
  déduit de la suspension du compte. À rouvrir s'il faut mettre un pack en pause sans suspendre le compte.
- **Portée** : contrat `specs/2026-12-22-suspension-et-packs.md` ; `SubscriptionPack::pausedSince`, `SuspendedPackTime` ;
  conditions, section 11 ; `docs/blocage-et-suspension.md`.
- **Corollaires** : un fraudeur réactivé retrouve ses jours payés ; un cas grave se supprime. Un compte supprimé n'est pas
  remboursé automatiquement.
- **Tranché par** : humain.

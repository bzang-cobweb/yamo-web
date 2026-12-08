# `2026-12-08` — Conversations : `subject_type` garde la classe du sujet, pas de morph map

Remplace (en partie) : 2026-12-08-contrat-conversations.md (« Morph map pour les nouvelles tables »)

- **Type** : conséquence de conception
- **Constat** (étape 1 du chantier, MariaDB local) : `media.model_type` et `user_subscriptions.subscribable_type`
  stockent `Modules\Offer\Models\Offer` et `Modules\Partner\Models\Partner`. `Relation::morphMap()`, même sans
  `enforce`, change `getMorphClass()` de ces modèles pour tout le projet : leurs médias et leurs abonnements ne seraient
  plus retrouvés.
- **Ce qui est retenu** : `conversations.subject_type` garde la classe, comme ces tables ; aucun alias dans ce chantier.
  Passer tout le projet aux alias (morph map, migration des colonnes existantes) reste une tâche à part.
- **Motif** : ne rien casser hors du chantier.
- **Tranché par** : Claude (le contrat prévoyait un morph map « pour les nouvelles tables seulement », impossible sans
  toucher les autres)

# `2026-12-06` — Vente : arbitrages après l'audit

Complète : 2026-12-06-contrat-vente.md

- **Type** : décision
- **Question posée** : l'audit (`.ia/runs/2026-12-06-vente/01-auditor-audit.md`) a montré trois écarts entre le contrat et le code (avis après une visite, demandes en attente, heure de visite) et trois limites du moteur de formulaires.
- **Ce qui est retenu** :
  - **Avis** : pas d'avis après une vente ; la location garde l'avis après une visite ou un séjour terminé (comme aujourd'hui).
  - **Demandes en attente** : une seule visite en attente par offre et par membre, sans tenir compte de ses séjours ; les séjours comme aujourd'hui (plusieurs à des dates différentes, sans chevauchement).
  - **Heure de visite** : pas d'heure ; une visite n'a qu'une date, l'heure se convient par message.
  - **Moteur de formulaires** : étendu, côté serveur et côté app (capacités génériques) : condition d'affichage sur plusieurs champs, options dépendantes de plusieurs valeurs du parent, étapes conditionnelles.
- **Motif** : réponses de l'humain du 2026-12-06 ; l'app n'est pas encore publiée.
- **Tranché par** : humain, 2026-12-06

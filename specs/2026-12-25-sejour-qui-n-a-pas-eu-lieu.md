# 2026-12-25 — Dire qu'un séjour n'a pas eu lieu, et pouvoir le contester

Validation : oui, par l'humain le 2026-12-25 (« Valider le contrat »), avec les trois recommandations.

Demande (chat du 2026-12-25) : « autres choses sur les réservations ? », puis « Préparer le contrat », sur la proposition de prévoir le
cas d'un client qui ne vient pas, ou qui trouve porte close.

Complète `2026-12-25-annulation-tardive.md` (annuler jusqu'à la veille) et `2026-12-25-moderation-et-delai-des-avis.md` (la date limite
des avis). Aucun des deux ne change, sauf le point 6.

## Ce qui se passe aujourd'hui

- À partir du jour de l'arrivée, plus personne n'annule une réservation acceptée.
- Le client ne vient pas : ses nuits restent prises jusqu'à la fin, l'annonceur ne peut pas les relouer.
- La réservation passe ensuite à « Terminée ». Le client est invité à noter un logement où il n'est pas entré, et son avis compte dans la
  note de l'annonce.
- Le client trouve porte close : il ne peut que l'écrire dans le fil ou signaler l'annonce, et l'annonceur peut le noter.

## Ce que je propose

### 1. Qui peut le dire, et quand

| | L'annonceur | Le client |
|---|---|---|
| Le bouton, en bas de la page de la réservation | « Le client n'est pas venu » | « Je n'ai pas pu séjourner » |
| Quelles réservations | un séjour accepté, pas une visite | le même |
| À partir de | le jour de l'arrivée | le jour de l'arrivée |
| Jusqu'à | deux jours après l'arrivée, compris, et au plus tard le jour du départ | la même date |

- Le bouton prend la place de « Annuler », qui disparaît au plus tard la veille au soir ; pour le client, plus tôt si la règle
  d'annulation de l'annonce le dit (décision 2026-12-25-regle-d-annulation-en-jours).
- **Pourquoi deux jours** : une absence se voit tout de suite. Plus tard, le bouton servirait surtout à effacer un séjour qui s'est mal passé.
- **Un séjour d'une nuit** se déclare le jour de l'arrivée et le jour du départ. La nuit suivante, il passe à « Terminé » et c'est trop tard.
- Un séjour « Terminé » ne se déclare donc jamais : le bouton et les avis ne sont jamais proposés en même temps.
- Une visite n'occupe pas de nuit et ne donne pas d'avis : rien à corriger.

### 2. Le panneau

- Un message obligatoire, envoyé à l'autre.
- Il prévient : « C'est sans retour de votre part. Les nuits restantes se libèrent, aucun avis ne sera possible, et l'autre pourra
  contester auprès de l'équipe Stay. »
- Au client, en plus : « Si le logement ne correspond pas à l'annonce, vous pouvez aussi la signaler. »

### 3. Ce que cela change

- La réservation devient « Annulée », comme les autres annulations : mêmes listes et mêmes filtres. Sa page et son fil disent pourquoi :
  « Le client n'est pas venu » ou « Le client n'a pas pu séjourner ».
- Les nuits qui restent se réservent de nouveau tout de suite.
- Aucun avis n'est possible, ni invitation, ni rappel.
- Ce n'est jamais une annulation tardive.
- L'annonce peut être supprimée ou archivée, si aucune autre réservation acceptée ne l'empêche.
- Le fil de la réservation reste ouvert.
- Le client qui n'a pas pu séjourner a le bouton « Voir d'autres annonces », comme après une annulation par l'annonceur.

### 4. L'autre est prévenu

- Un e-mail et un SMS selon ses réglages, avec le message, et une étape dans le fil.
- Au client : « Paul a indiqué que vous n'êtes pas venu à « … » (…). Si c'est faux, contestez avant le 28 déc. 2026. »
- À l'annonceur : « Awa a indiqué ne pas avoir pu séjourner à « … » (…). Vos nuits sont de nouveau libres. Si c'est faux, contestez avant
  le 28 déc. 2026. »

### 5. Contester

- Le bouton « Contester », en bas de la page de la réservation, pour l'autre seulement, une fois, avec un message obligatoire.
- Jusqu'à la date limite des avis de ce séjour (14 jours après sa fin prévue).
- En attendant, rien ne change : les nuits restent libres, aucun avis n'est possible. La page dit « Contestée : l'équipe Stay examine ».
- Celui qui a déclaré est prévenu qu'il y a contestation, et peut répondre dans le fil de la réservation.

### 6. L'équipe tranche

Au back-office, dans « Réservations » : une pastille avec le nombre de contestations à traiter, un filtre « Contestées », et sur la page d'une
réservation, les deux messages et deux boutons.

| Bouton | Effet |
|---|---|
| **Confirmer** | le séjour n'a pas eu lieu, rien ne change |
| **Rétablir** | la réservation redevient « Acceptée », ou « Terminée » si sa fin est passée, et les deux peuvent donner leur avis |

- Les deux membres sont prévenus de la décision, avec un mot facultatif de l'équipe. Elle est définitive.
- **Rétablir pendant le séjour** est refusé si des nuits ont été relouées entre-temps : l'équipe attend la fin du séjour prévu.
- **Rétabli tard**, le délai pour donner un avis repart du jour de la décision : sinon il pourrait déjà être passé.
- Qui peut : ceux qui traitent les signalements, et le super administrateur.
- L'onglet « Mesures » d'un membre montre combien de fois il n'est pas venu et combien de fois un client n'a pas pu séjourner chez lui, hors
  déclarations rétablies. Ce n'est montré qu'à l'équipe.

### 7. Conditions et documentation

- Conditions (fr, en, de), après la phrase sur l'annulation : « Si un séjour n'a pas eu lieu, le client ou l'annonceur peut l'indiquer dans les
  deux jours qui suivent l'arrivée. L'autre membre est prévenu et peut contester ; :app tranche. » À relire par le juriste.
- `docs/reservations-annulation.md` et `docs/avis.md`, complétés ; la page est liée depuis la documentation principale.

## Ce qui ne change pas

- Annuler avant l'arrivée, selon la règle de l'annonce pour le client, et les annulations par l'équipe.
- Les paiements : Stay n'encaisse rien et ne rembourse rien.
- L'app mobile : tout est servi par le serveur.

## Hors de ce contrat

- Un client qui part plus tôt que prévu.
- Modifier une réservation acceptée (proposer d'autres dates) : à part, ensuite.
- Une sanction automatique après plusieurs absences.
- Montrer aux autres membres le nombre d'absences d'un client.

## Découpage

1. La déclaration : la règle à un seul endroit, l'annulation existante (`BookingService::markCancelled`) avec deux motifs de plus, le panneau, les messages.
2. La contestation : les colonnes ajoutées à `bookings`, le panneau, les messages.
3. La décision de l'équipe : un seul service, la page, le filtre, la pastille, l'onglet « Mesures ».
4. La date limite des avis d'un séjour rétabli, dans la règle commune aux deux avis (`Booking::reviewDeadline` et son équivalent SQL).
5. Conditions, documentation, décision.

La migration ne fait qu'ajouter des colonnes.

## Critères de succès

- La veille de l'arrivée, seul « Annuler » est possible, si la règle de l'annonce le permet encore au client ; du jour de l'arrivée à deux jours après, sans dépasser le jour du départ, seule la déclaration ; ensuite, rien. Par l'app
  comme par l'API.
- Une fois un séjour déclaré, ses nuits restantes se réservent, et aucun des deux ne peut donner d'avis, être invité à le faire ou relancé.
- L'autre est prévenu une seule fois et peut contester une seule fois ; un tiers ne voit rien.
- Deux déclarations au même instant n'en font qu'une.
- « Rétablir » rend la réservation et le droit aux avis, et ne fait jamais se chevaucher deux séjours acceptés.
- Les annulations, les avis et les réservations d'aujourd'hui se comportent comme avant.

## À valider

1. **Deux jours** après l'arrivée pour le dire, au plus tard le jour du départ (recommandé).
2. **Les nuits se libèrent tout de suite**, sans attendre une contestation (recommandé : sinon l'annonceur perd les nuits qu'il pourrait relouer).
3. **Le client peut le dire aussi** (recommandé). Il perd alors le droit de donner un avis : le panneau le lui dit.

Sans autre précision, « Valider le contrat » retient les trois recommandations.

## Ce que j'ai décidé seul

- Une réservation rétablie garde la raison et le message de la déclaration, au back-office seulement. Elle ne peut plus être déclarée.
- Rétablir pendant le séjour refuse les demandes en attente sur ses nuits, comme une acceptation, et ignore les jours bloqués entre-temps par
  l'annonceur.
- Si des nuits ont été relouées, on ne rétablit qu'une fois la fin prévue passée : la réservation est alors terminée, rien ne se chevauche.
- Pour décider : voir les réservations et pouvoir modifier les comptes, comme pour les signalements ; le super administrateur toujours.
- Les boutons ne sont que sur la page de la réservation, pas sur les cartes du calendrier.

## Ce qui a été fait

- La déclaration, la contestation, la décision et le délai des avis d'un séjour rétabli, en français, anglais et allemand.
- Au back-office : pastille, filtre « Contestées », section « Séjour contesté », « Rétablir » et « Confirmer », deux compteurs dans « Mesures ».
- Conditions d'utilisation, `docs/reservations-annulation.md`, `docs/avis.md`, décision `2026-12-25-sejour-qui-n-a-pas-eu-lieu`.
- Essai sur MariaDB : quatre déclarations, puis quatre contestations, puis quatre décisions au même instant ; une seule passe à chaque fois.
- Vu dans l'app (page, panneaux, envoi, fil), au back-office (page, « Rétablir », pastille) et dans les e-mails.

## Ce que je n'ai pas vérifié

- Un vrai SMS : seul son texte est vérifié, par les tests.
- Les écrans en anglais et en allemand.

## Ce qui reste en suspens

- Les visites, laissées de côté ici, ont été ajoutées le 2026-12-26 : décision `2026-12-26-visite-qui-n-a-pas-eu-lieu`.
- Relecture des conditions d'utilisation par le juriste.
- Laissés ainsi par l'humain le 2026-12-26 (« Laisser ainsi »), car rares ; relevés par la vérification indépendante, au rétablissement : l'autre membre suspendu ou supprimé
  entre-temps n'est pas signalé ; une nuit bloquée depuis par l'annonceur n'empêche pas de rétablir ; ni une annonce désactivée ou
  supprimée, sans avertissement au back-office ; la page d'une réservation rétablie garde « Annulée le » et la raison.

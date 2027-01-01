# 2026-12-29 — Répondre publiquement à un avis

Validation : oui, par l'humain le 2027-01-01 (« Valider le contrat »).

Demande (chat du 2026-12-29) : « préparer le contrat pour répondre publiquement à un avis ». Ce point avait été laissé hors de
`2026-12-25-moderation-et-delai-des-avis.md`.

## Ce qui se passe aujourd'hui

- Un client donne son avis sur le logement. Une fois public, il ne change plus.
- L'annonceur peut le lire et noter le client, mais rien ne lui permet de s'expliquer sous un avis que tout le monde lit.

## Ce que je propose

### 1. Qui répond, et quand

- **L'annonceur du séjour**, et lui seul, sous l'avis d'un client sur son logement. **Une réponse par avis** ; le client n'y répond pas.
- **Dès que l'avis est public**, pas avant : les deux avis sont donnés, ou la date limite est passée. Personne ne réagit donc à un avis encore
  caché, et la règle « à l'aveugle » ne change pas.
- **Sans date limite.** L'annonceur peut modifier ou supprimer sa réponse quand il veut.
- Texte obligatoire, 500 caractères au plus, comme un avis. Pas de note, pas de photo, pas de traduction.
- L'état de l'annonce n'y change rien (brouillon, archivée, supprimée), comme pour les avis.
- Si l'un des deux a bloqué l'autre, l'annonceur peut répondre quand même : l'avis reste public, sa réponse aussi. Le client n'est alors pas prévenu.

### 2. Où il répond

- Dans le panneau de l'avis reçu, qu'il ouvre déjà depuis « Avis reçus » ou la page de la réservation : l'avis en haut, un champ « Votre réponse »
  dessous, puis le bouton « Publier la réponse ». Une phrase dit que la réponse sera publique.
- Avec une réponse déjà publiée : le même panneau, rempli, avec « Enregistrer » et « Supprimer la réponse » en rouge, après confirmation.

### 3. Où elle se lit

Sous l'avis, en entier : « **Réponse de l'annonceur** · 3 janv. 2027 », puis le texte. Pas de nom ni de photo.

| Écran | La réponse |
|---|---|
| La liste des avis d'une annonce | oui |
| Les avis d'un annonceur, sur sa page de membre | oui |
| Le panneau de l'avis, pour le client et pour l'annonceur | oui |
| L'aperçu des avis sur la page d'une annonce | non : le commentaire y tient sur une ligne ; la liste complète la montre |
| Les cartes « Avis donnés » et « Avis reçus » | non : la carte ouvre le panneau |

Elle suit son avis : si l'avis est supprimé par le client, la réponse l'est aussi ; s'il est retiré par l'équipe ou caché de nouveau, elle se cache, puis
revient avec lui. Elle ne change ni la note, ni l'ordre des annonces, ni la recherche dans les avis.

### 4. Le client est prévenu

Par **e-mail seulement**, selon ses réglages, à la première publication de la réponse ; pas quand elle est modifiée. Le message mène à la page de la
réservation. Pas de SMS : rien n'est attendu de lui. Rien à un compte supprimé ou suspendu, ni en cas de blocage.

### 5. L'équipe peut la retirer

- « Retirer la réponse » et « Remettre la réponse », sur la page « Avis », l'onglet « Avis » d'une annonce et la page d'une réservation, avec un motif
  obligatoire, comme pour un avis. **L'avis du client n'est pas touché.**
- L'annonceur est prévenu comme pour un avis retiré : un fil « Réponse retirée » où il peut contester, et un e-mail obligatoire.
- Une réponse retirée ne peut être ni modifiée ni remplacée. Le panneau dit « Retirée par l'équipe Stay ».
- L'équipe ne crée ni ne modifie une réponse. Mêmes droits que pour les avis.

### 6. Textes et documentation

Conditions, « Avis et notes » (fr, en, de) : la réponse publique, ses règles et son retrait. `docs/avis.md` et
`docs/blocage-et-suspension.md`.

## Comment

- **Serveur** : une nouvelle table pour les réponses, une ligne par avis, avec son auteur, ses dates et son retrait. Un seul service publie, modifie et
  supprime. Le retrait passe par le service qui retire déjà les avis, et son fil est distinct : l'annonceur peut avoir, pour le même séjour, sa note du
  client retirée **et** sa réponse retirée.
- **App (modification à approuver avec ce contrat)** : afficher sous un avis un bloc servi, un titre et un texte, dans les cartes de liste et dans le
  panneau d'un avis. Le formulaire est servi, l'app sait déjà l'afficher. Une app plus ancienne ne montre pas les réponses, sans erreur.
- **Migration** : additive, à passer avant le nouveau code.

## Critères de succès

1. L'annonceur publie une réponse ; un visiteur non connecté la lit sous l'avis, sur l'annonce et sur la page de l'annonceur.
2. Avant que l'avis soit public, il ne peut pas répondre, même par un appel direct. Un autre membre, le client compris, ne le peut jamais.
3. Il modifie puis supprime sa réponse ; le client n'a reçu qu'un seul e-mail.
4. L'avis retiré par l'équipe emporte la réponse ; remis, les deux reviennent. L'avis supprimé par son auteur supprime la réponse.
5. La réponse retirée par l'équipe disparaît partout, l'avis et la note restent ; l'annonceur est prévenu, lit le fil et ne peut pas en publier une autre.
6. Si sa note du client et sa réponse sont retirées pour le même séjour, il a deux fils distincts, et remettre l'une ne remet pas l'autre.
7. Les moyennes et l'ordre des annonces sont identiques avant et après une réponse.
8. La liste des avis ne fait pas une requête de plus par avis.
9. Vu dans le simulateur, en français, avec une réponse longue ; textes présents en anglais et en allemand.

## Ce que je laisse de côté

- **Signaler un avis ou une réponse précis** : on peut signaler le membre ou l'annonce.
- **Le client qui répond à la note de l'annonceur sur lui.**
- **Un bouton « Répondre » sur chaque carte** de « Avis reçus » : la carte ouvre déjà le panneau.
- **Rappeler à l'annonceur** de répondre.

## Découpage

1. La table, la règle, le service et le formulaire dans le panneau.
2. L'affichage, côté serveur puis app.
3. L'e-mail au client.
4. Le retrait par l'équipe et son fil.
5. Conditions, documentation, vérification indépendante.

## Ce que j'ai décidé seul

- Supprimée par l'annonceur, la réponse laisse une ligne vide, sans texte : c'est ce qui évite un deuxième e-mail s'il en publie une autre.
- Republiée après une suppression, elle prend la date du jour ; modifiée, elle garde sa date.
- Sur la fiche d'un compte, onglet « Mesures », le nombre de réponses retirées par l'équipe.
- Dans la liste des avis au back-office, la réponse se lit sous le commentaire.

## Ce qui a été fait

Tout le contrat, serveur et app : table `offer_review_replies`, `ReviewReplyService`, panneau de l'avis, affichage sous l'avis, e-mail,
retrait par l'équipe avec le fil « Réponse retirée », conditions (fr, en, de), documentation. Vérification indépendante :
`.ia/runs/2026-12-29-repondre-publiquement-a-un-avis/qa.md`, go, six remarques mineures. Quatre sont corrigées : la réponse se cache
avec un avis caché de nouveau, l'e-mail ne part plus si l'avis n'est plus public, la réponse est verrouillée pendant un changement, les conditions et les rappels sont précisés.

## Ce que je n'ai pas vérifié

- Le panneau côté client et la page de l'annonceur dans le simulateur : seulement par les tests.
- Le back-office à l'écran : seulement par les tests.
- Deux envois au même instant : le verrou est en place, pas rejoué.

## Ce qui reste en suspens

- Sans compte, la réponse se lit sur l'annonce, pas sur la page de l'annonceur : cette page demande déjà un compte pour lire les avis (critère 1).
- Une réponse supprimée avant que son e-mail parte, puis republiée : le client n'est pas prévenu.
- La migration passe avant le nouveau code en production ; faire relire les conditions.

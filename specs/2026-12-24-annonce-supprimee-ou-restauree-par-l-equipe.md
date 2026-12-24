# 2026-12-24 — Une annonce supprimée ou restaurée par l'équipe

Validation : oui, par l'humain le 2026-12-24 (« Valider le contrat »).

Demande (chat du 2026-12-24) : « autres choses sur la suppression des annonces ? », puis « Préparer le contrat » pour prévenir
l'annonceur et restaurer en brouillon.

## Ce qui se passe aujourd'hui

Constaté par un essai sur la base locale, annulé ensuite.

- L'équipe supprime une annonce : l'annonceur n'en est pas prévenu. Il reçoit seulement, s'il avait un paiement en attente pour elle,
  le message de ce refus.
- L'équipe restaure une annonce : elle reprend son statut, donc une annonce publiée redevient publique aussitôt, même des mois plus
  tard. L'annonceur n'en est pas prévenu.
- Sa place dans un pack et ses mises en avant, retirées à la suppression, ne reviennent pas. Au back-office, rien ne le dit avant de
  supprimer.

## Ce que je propose

### 1. Prévenir l'annonceur d'une suppression par l'équipe

- Un fil « Annonce supprimée », signé « Stay », comme pour « Annonce désactivée » : dans « Messages », avec une alerte par e-mail et
  SMS selon ses réglages. Il peut y répondre.
- Le message : « L'équipe Stay a supprimé votre annonce « Studio meublé à Akwa ». Elle n'est plus visible ni réservable. Pour toute
  question, répondez ici. »
- Une ligne de plus si elle avait une mise en avant en cours : « Sa mise en avant, payée jusqu'au 17 janv. 2027, est perdue. »
- Aucune règle enfreinte n'y est citée : pour une infraction, l'équipe a « Désactiver ».
- Par lot : un fil par annonce supprimée, aucun pour celles qui sont gardées.

| Qui supprime | L'annonceur |
|---|---|
| l'annonceur, dans l'app | pas de message : il vient de le faire |
| l'équipe, au back-office | prévenu |
| l'équipe, et l'annonce est à celui qui supprime | pas de message |
| l'équipe, compte suspendu | dans le fil seulement, lu à son retour |
| l'équipe, compte supprimé | pas de message |

### 2. Restaurer en brouillon

| Son statut à la suppression | Restaurée |
|---|---|
| publiée | **en brouillon** |
| brouillon, archivée, désactivée | inchangé ; désactivée, seule l'équipe la remet en ligne |

- La même règle une par une et par lot, sur la fiche et dans la liste.
- L'annonceur est prévenu, avec les mêmes exceptions que ci-dessus : « Votre annonce « Studio meublé à Akwa » a été restaurée. Elle est
  en brouillon : vérifiez-la, puis publiez-la. » Pour une annonce archivée ou désactivée, la deuxième phrase dit son statut.
- Le message va dans le fil de la suppression ; si l'annonceur l'avait supprimée lui-même, dans un nouveau fil.
- Rien n'est rendu : ni place de pack, ni mise en avant, ni paiement refusé, ni réservation refusée. Pour compenser, l'équipe a
  « Ajouter des jours » sur un pack.

### 3. Les confirmations du back-office

- **Supprimer** dit aussi : « Sa mise en avant, payée jusqu'au 17 janv. 2027, sera perdue. », et « L'annonceur sera prévenu. » Par
  lot : « 2 annonces perdront leur mise en avant. »
- **Restaurer** dit : « Elle reviendra en brouillon, sans sa mise en avant. L'annonceur sera prévenu. »

## Ce qui ne change pas

- L'app : aucun changement, les fils et leurs textes sont servis par le serveur.
- Une réservation acceptée bloque toujours la suppression, super administrateur compris.
- La désactivation, le délai d'effacement, et l'effacement lui-même, qui ne prévient personne.

## Comment

1. Une nouvelle sorte de mesure, « annonce supprimée », dans `MemberMeasure` et `MemberMeasureService` ; aucune migration.
2. Les actions « Supprimer » et « Restaurer » des annonces, une par une et par lot, passent par un seul service du module Offer, qui
   fait l'opération et le message ensemble : tout passe, ou rien.
3. Les textes en français, anglais et allemand.
4. Les pages `docs/annonce-supprimer-archiver.md` et celle des mesures de l'équipe, si elle les liste.
5. Tests, essai annulé sur MariaDB, vérification indépendante, écrans.

## Critères de succès

- Chaque ligne des deux tableaux est vérifiée, une par une et par lot.
- Une annonce publiée puis restaurée n'est visible de personne d'autre que son annonceur tant qu'il ne l'a pas republiée.
- L'annonceur reçoit un seul message par suppression et par restauration, dans sa langue ; il peut répondre, et l'équipe lit sa réponse
  au back-office.
- Une suppression refusée ou qui échoue n'envoie rien.
- Le fil reste lisible, titre de l'annonce compris, une fois l'annonce effacée pour de bon.

## À confirmer

1. **« Annonce supprimée » apparaît dans l'onglet « Mesures » du membre**, avec les avertissements et les désactivations, sans compter
   comme un avertissement. Par défaut : oui, l'équipe y retrouve le fil et les réponses.
2. **Pas de champ pour un mot de l'équipe** au moment de supprimer : elle peut écrire dans le fil juste après. Par défaut : pas de
   champ.

## Ce que j'ai décidé seul

- **Mise en avant en pause** (annonceur suspendu) : sa perte est dite aussi, sans date, puisque la date recule à la reprise.
- **Restaurée sans message** (compte supprimé, ou annonce de la personne qui agit) : le fil de la suppression est clos, sans ligne.
- **Cocher une annonce en ligne** parmi celles à restaurer ne la change pas.
- **Deux personnes sur la même annonce** : la seconde ne prévient pas une deuxième fois.
- **L'onglet « Mesures »** compte les annonces supprimées et pas restaurées, comme celles désactivées. Restaurées, elles n'y comptent
  plus ; le fil reste dans « Messages », sur la fiche du membre.

## Ce qui a été fait

- Fil « Annonce supprimée », message de suppression et de restauration, en trois langues ; l'annonceur répond, l'équipe aussi.
- Une annonce publiée revient en brouillon, une par une et par lot ; le formulaire de sa page suit.
- Confirmations de « Supprimer » et « Restaurer », une par une et par lot.
- Documentation : suppression d'une annonce, blocage et suspension.
- Tests, essai annulé sur MariaDB. Vérification indépendante : oui, avec un défaut (la pause) et des points mineurs, corrigés
  ensuite ; ces corrections n'ont pas été revérifiées par elle.

## Ce que je n'ai pas vérifié

- Le rendu à l'écran, au back-office comme dans l'app.
- Deux personnes de l'équipe qui agissent vraiment au même instant.
- L'envoi réel d'un e-mail ou d'un SMS.

## Ce qui reste en suspens

- Rien.

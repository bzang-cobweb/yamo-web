# Contrat — L'abonnement d'un partenaire appartient au partenaire, pas à un membre

- **Demande** : « ce serait donc bien de rattacher l'inscription au partenaire et non au membre qui fait la demande non ? », puis
  « Préparer le contrat » (humain, chat du 2026-12-22).
- **Validation** : validé par l'humain le 2026-12-22 (« Valider le contrat »).
- **Remplace** (en partie) : décision `2026-12-16-pack-partenaire` (« détenu par le compte qui le prend, sinon son premier
  administrateur ») ; décision `2026-12-17-quitter-le-partenaire` (« un autre administrateur le reprend »).

## Ce que j'ai compris

**L'abonnement d'un partenaire et sa mise « En vedette » appartiennent au partenaire.** Ses administrateurs du moment les
gèrent, tous de la même façon. Le membre qui a fait une demande reste noté sur cette demande, rien de plus.

### Ce qui ne va pas aujourd'hui (essayé sur la base locale, puis annulé)

| Ce qui arrive à l'administrateur qui a pris l'abonnement | Constat |
|---|---|
| son compte est effacé (30 jours après sa suppression) | l'abonnement en cours et son achat sont effacés ; le partenaire n'est plus affiché, même avec un autre administrateur |
| un autre administrateur le retire | il peut encore gérer l'abonnement et la mise en vedette |
| il quitte le partenaire | l'abonnement passe à un autre, pas la mise en vedette, qu'il gère encore |
| retiré ou parti | il lit encore les fils du partenaire avec l'équipe : validation, abonnement, mise en vedette |
| il est toujours là | les autres administrateurs ne peuvent pas ouvrir le fil de la mise en vedette |

### Ce qui sera vrai

| | Aujourd'hui | Après |
|---|---|---|
| À qui est le pack | un membre | le partenaire |
| Qui le gère | ses administrateurs, et ce membre même parti | ses administrateurs du moment, eux seuls |
| Le fil de la mise en vedette | ce membre | tous ses administrateurs, comme celui de l'abonnement |
| Compte de ce membre effacé | pack et achats effacés | rien ne change pour le partenaire ; l'achat reste, sans son nom |
| Membre retiré ou parti | lit encore les fils | ne les lit plus et n'y écrit plus ; ses anciens messages y restent |
| Administrateur redevenu simple membre | lit encore les fils d'abonnement | garde le fil de validation, plus ceux d'abonnement |

- **Messages et rappels** : inchangé, une seule personne prévenue, celle qui a fait la demande si elle est encore
  administratrice, sinon un autre administrateur.
- **Suspension** : inchangé, l'abonnement d'un partenaire ne s'arrête pas quand un de ses administrateurs est suspendu.
- **Plus aucun administrateur** : l'abonnement court jusqu'à sa fin, sans rappel, faute de destinataire. L'équipe peut toujours
  nommer quelqu'un au back-office.

### Au back-office

- Dans « Packs », le pack d'un partenaire montre le partenaire, sans membre détenteur. Qui a fait chaque demande se lit dans
  « Abonnements membres ».
- Filtrer les packs par membre trouve aussi ceux des partenaires qu'il administre.

## Découpage prévu

1. **Le pack d'un partenaire n'a plus de détenteur.** Une migration vide ce champ sur les packs « Partenaire » et « Partenaire en
   vedette » existants, sans toucher à leurs dates ni à leurs achats. Réversible : le détenteur redevient le dernier acheteur
   encore administrateur, sinon le premier administrateur.
2. **Droits, fils et messages** : lus sur les administrateurs du partenaire, pour ses deux packs.
3. **Quitter, être retiré, ne plus être administrateur** : la personne sort des fils auxquels elle n'a plus droit. La même
   migration en sort les anciens membres déjà partis ; l'équipe et les messages écrits ne bougent pas.
4. **Back-office** : fiche, liste et filtre des packs.
5. **Doc** : `docs/packs.md` (à qui appartient un pack, ce que devient celui d'un partenaire).

Côté serveur seulement : rien à changer dans l'app.

## Critères de succès

- Le compte de l'administrateur qui a pris l'abonnement est effacé : le partenaire reste affiché et en vedette, mêmes dates, mêmes
  achats, et un autre administrateur peut prolonger.
- Retiré, parti ou redevenu simple membre, il ne peut plus prolonger ni payer, y compris par un appel direct.
- Retiré ou parti, il ne lit ni n'écrit plus dans aucun fil du partenaire ; les administrateurs restants lisent les trois.
- Un administrateur nommé après l'achat a les mêmes droits que les autres, fil de la mise en vedette compris.
- Un seul abonnement en attente à la fois, une formule « une seule fois » refusée la seconde fois : comme avant.
- Les packs d'annonces ne changent en rien.
- Après la migration, sur la base locale : mêmes partenaires affichés et en vedette, mêmes dates, même nombre d'achats ; le
  retour arrière remet un détenteur.
- La suite complète des tests passe.

## Hors de ce contrat

- **Les packs d'annonces** : ils restent au membre ; leurs achats sont toujours effacés avec son compte. Garder ces achats pour
  la comptabilité est une décision à part, avec l'avocat.
- **« Ajouter des jours »** à un pack depuis le back-office.
- **Les demandes en attente d'un compte supprimé**, qui restent dans la liste de l'équipe sans nom de membre.

## Valeurs par défaut, si l'humain ne dit rien

- Un ancien membre perd aussi le fil de **validation**, pas seulement ceux d'abonnement.
- Un partenaire supprimé garde ses packs et ses achats au back-office, comme aujourd'hui.
- Un partenaire sans administrateur ne reçoit toujours pas d'abonnement gratuit d'office.

## Ce que j'ai décidé seul

- Le fil « En vedette » devient un fil de groupe, comme celui de l'abonnement : plusieurs administrateurs le lisent.
- Une formule « En vedette » « une seule fois » se compte par partenaire, plus par compte : un autre administrateur ne peut pas la
  reprendre.
- Un pack de partenaire que plus aucun partenaire ne porte n'est géré par personne ; il reste au back-office.

## Ce qui a été fait

- Les deux packs d'un partenaire naissent sans détenteur ; `SubscriptionPack::holder()` dit à quel partenaire un pack est, et
  `subscriptionOwners()` qui le gère : droits, fils, messages et rappels le lisent là.
- `PartnerMember`, le rattachement d'un compte à un partenaire, sort des fils celui qui part, est retiré ou n'est plus
  administrateur, depuis l'app comme depuis le back-office.
- Migration `2026_12_24_102900_give_partner_packs_to_partners`, passée sur la base locale, retour arrière essayé : mêmes
  partenaires affichés et en vedette, mêmes dates, mêmes 25 achats.
- Back-office : fiche, liste et filtre « Membre » des packs, fiche et filtre des abonnements. Doc : `docs/packs.md`.
- Suite complète : 1390 tests passent ; un test du back-office ajouté ensuite passe aussi.

## Ce que je n'ai pas vérifié

- Les pages du back-office et l'app à l'écran : vérifiées par les tests seulement.
- La sortie des anciens membres par la migration sur de vraies données : la base locale n'en avait aucun ; un test la couvre.

## Ce qui reste en suspens

- Rien dans ce contrat ; voir « Hors de ce contrat ».

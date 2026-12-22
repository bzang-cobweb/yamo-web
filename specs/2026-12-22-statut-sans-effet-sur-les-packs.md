# Contrat — Changer le statut d'une annonce ne touche pas à ses packs

- **Demande** : « quand une annonce est désactivée elle est retirée des packs juste ? », « comment on l'empêche de Changer
  d'annonce », « c'est donc mieux de garder les mises en avant au niveau des annonces non ? », « Préparer le contrat », « si on
  a les brouillons dans les packs annonce pourquoi pas les désactivées ? », puis « même archivée, aucun changement de statut
  ne touche aux packs » et « on ne peut changer le pays et le propriétaire (annonceur) d'une annonce meme en backoffice »
  (humain, chat du 2026-12-22).
- **Validation** : validé par l'humain le 2026-12-22 (« Valider le contrat »).
- **Remplace** : la sortie des packs d'une annonce désactivée (contrat 2026-12-21-mesures-d-un-signalement) et d'une annonce
  archivée (décisions 2026-12-14-brouillon-dans-un-pack et 2026-12-18-mise-en-avant-comme-abonnement-partenaire).

## Ce que j'ai compris

**Une seule règle : aucun changement de statut ne fait sortir une annonce de ses packs**, ni de son pack « Annonce », ni de ses
mises en avant. Elle n'est montrée que publiée ; republiée ou réactivée, elle reprend tout, si ses packs courent encore.

| Ce qui arrive à l'annonce | Sa place dans le pack « Annonce » | Ses mises en avant |
|---|---|---|
| repassée en brouillon | gardée (inchangé) | gardées (inchangé) |
| archivée par le membre | **gardée** | **gardées** |
| désactivée par l'équipe | **gardée** | **gardées** |
| retirée du pack à la main par le membre | libérée (inchangé) | gardées (inchangé) |
| supprimée | libérée (inchangé) | perdues (inchangé) |

- **La durée continue de courir** pendant l'absence : aucun jour n'est rendu.
- **La place reste occupée** tant que le membre ne retire pas l'annonce, avec la croix « Retirer du pack » qui existe déjà.
- **Rester n'est pas entrer** : une annonce archivée ou désactivée ne peut toujours pas entrer dans un pack, ni en changer, ni
  acheter ou prolonger une mise en avant.
- **Une mise en avant ne passe jamais à une autre annonce.** Aucun bouton ne le propose aujourd'hui, mais à la lecture du code
  le serveur l'accepterait par un appel direct. Il le refusera : ni retirer l'annonce, ni en mettre une autre.

### Ce que voit le membre

- Dans la liste des annonces d'un pack, l'annonce archivée ou désactivée reste, avec la pastille de son statut et la croix.
- Sur sa page, les lignes de ses packs restent.
- Dans le formulaire de l'annonce, sous « Statut », si elle est dans un pack en cours : « Archivée ou en brouillon, l'annonce
  garde sa place dans son pack et ses mises en avant, dont la durée continue de courir. Pour libérer la place, retirez-la du
  pack. » Une phrase qui ne parle que de ce qu'elle a.
- Désactivée par l'équipe, le message qu'il reçoit déjà ajoute, si elle est dans un pack : « Elle garde sa place dans votre
  pack ; vous pouvez l'en retirer pour y mettre une autre annonce. »
- Les rappels de fin d'un pack « Annonce » partent comme aujourd'hui, et ne comptent que les annonces publiées. Ceux d'une mise
  en avant ne partent pas tant que l'annonce est archivée ou désactivée (inchangé), ni avec « Rappeler ».

- Dans le formulaire « Mettre à la une » ou « Mettre en vedette dans la région », à l'achat comme à la prolongation : « Cet
  abonnement vaut uniquement pour cette annonce : il ne peut pas être passé à une autre. » (ajout demandé par l'humain le
  2026-12-22, après la validation).

### Au back-office

- La fiche d'un pack garde ses annonces, même archivées ou désactivées.
- **Le propriétaire et le pays d'une annonce ne changent plus** une fois l'annonce créée, pour personne, super administrateur
  compris : les deux champs se lisent seulement. Aujourd'hui, ils se modifient, et l'annonce quitte alors ses packs. Une
  annonce créée sur le mauvais compte ou dans le mauvais pays se supprime et se recrée.

## Découpage prévu

1. Séparer dans le code « garder sa place » (toujours) de « entrer dans un pack » (publiée ou brouillon). Un changement de
   statut et la désactivation par l'équipe ne touchent plus aux packs. Pas de migration.
2. Le serveur refuse de retirer, d'ajouter ou de choisir une annonce pour un pack de mise en avant.
3. Les rappels d'une mise en avant vérifient eux-mêmes que l'annonce n'est ni archivée ni désactivée.
4. La phrase sous « Statut » et celle du message de désactivation, en français, anglais et allemand.
5. La section 11 des conditions, dans les trois langues : une annonce archivée ou désactivée garde sa place et ses mises en
   avant, sans effet pendant ce temps, et leur durée court ; elles ne sont perdues qu'à la suppression. Pas de
   remboursement, sauf si la loi l'exige (inchangé).
6. Au back-office, « Propriétaire » et « Pays » en lecture seule sur une annonce existante, et refusés par le serveur même
   si la page est contournée. La sortie des packs dans ce cas reste dans le code, comme filet de sécurité.
7. Tests, dont ceux qui vérifient aujourd'hui la sortie des packs ; `docs/packs.md` ; décision consignée.

## Critères de succès

- Désactivée puis réactivée, ou archivée puis republiée, une annonce est de nouveau affichée et mise en avant, avec les mêmes
  fins, sans que le membre ait rien à faire.
- Archivée ou désactivée, elle n'apparaît nulle part et ne prend pas de place dans le bloc « À la une ».
- Un pack plein dont une annonce est archivée reste plein ; retirée à la main, sa place se libère.
- Une annonce archivée ou désactivée n'est pas proposée pour entrer dans un pack, et le serveur la refuse.
- Un pack fini pendant l'absence ne reprend pas ; il se prolonge comme les autres.
- Supprimée, une annonce libère sa place et perd ses mises en avant.
- Un appel direct au serveur ne change pas l'annonce d'une mise en avant.
- Au back-office, ni un administrateur ni un super administrateur ne change le propriétaire ou le pays d'une annonce ; le reste
  de la fiche s'enregistre comme avant.
- Aucun rappel ne part pour la mise en avant d'une annonce archivée ou désactivée.
- L'app n'a pas besoin d'une nouvelle version.
- La suite complète des tests passe, et le parcours est essayé sur la base locale (MariaDB).

## Hors de ce contrat

- Rendre les jours perdus après une désactivation par erreur.
- Les places et mises en avant déjà perdues avant ce changement : le lien n'existe plus, elles ne reviennent pas.

## Questions ouvertes (défaut appliqué sans réponse)

- **Version des conditions** : inchangée (défaut), l'app n'étant pas encore déployée. À relire par l'avocat avec le reste.

## Ce que j'ai décidé seul

- Sur la page d'une annonce archivée ou désactivée, « Pack » ouvre la page de son pack, d'où la retirer.
- Une formule de mise en avant ne s'achète plus que depuis une annonce ; un appel direct pouvait en prendre une sans annonce.
- L'aide sous « Statut » revient (elle avait été retirée le 2026-12-22 pour la consigne de paiement) : elle ne parle que des
  packs, et seulement s'il y en a un en cours.

## Ce qui a été fait

- Tout le découpage, sans migration ni changement de l'app. Suite complète des tests passée. Parcours archiver, republier,
  désactiver, réactiver essayé sur la base locale (MariaDB), puis annulé.

- « Choisissez une formule avec « Mettre à la une » » retiré des trois explications (annonce et partenaire) : les formules sont
  juste dessous (« a quoi sert le texte choisissez une formula avec xxxx ? », humain, 2026-12-22).
- « À la fin, elle retrouve sa place habituelle, sans rien perdre » retiré des mêmes explications (« retirer », humain, 2026-12-22).

## Ce que je n'ai pas vérifié

- L'affichage de la fiche du back-office et, dans l'app, de la page d'une annonce archivée ou désactivée.

## Ce qui reste en suspens

- La relecture de la section 11 des conditions par l'avocat.

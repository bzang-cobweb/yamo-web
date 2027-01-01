# Bloquer un membre, suspendre un compte

> Que se passe-t-il quand un membre en bloque un autre, et quand l'équipe suspend un compte depuis le back-office ?

Deux mesures, à ne pas confondre :

| | Bloquer | Suspendre |
|---|---|---|
| Qui décide | un membre, pour lui-même | l'équipe, au back-office |
| Entre qui | deux membres : celui qui bloque et celui qui est bloqué | un compte, vis-à-vis de tout le monde |
| Prévenu | personne, ni le membre bloqué ni l'équipe | le compte suspendu, par e-mail (SMS à défaut), et dans un fil lu à son retour |
| Annulé par | « Débloquer », par celui qui a bloqué | « Réactiver », par l'équipe |

Un **signalement** est un troisième geste, distinct des deux : il prévient l'équipe, qui décide d'une suite (voir
plus bas) ; signaler ne bloque rien.

## Bloquer un membre

### Où

- **Bloquer** : le lien « Bloquer », en bas de la page d'un membre, à côté de « Signaler » (pas dans le panneau d'un
  membre, ouvert depuis une réservation ou un fil). Il ouvre un panneau de confirmation qui dit ce que fait le blocage.
- **Débloquer** : le même lien, devenu « Débloquer », sur la page du membre bloqué ; ou **Profil › Confidentialité ›
  Membres bloqués**, qui liste les membres bloqués et propose « Débloquer » pour chacun. Cette entrée n'apparaît que si
  le membre a bloqué quelqu'un.

### Ce que voit chacun

Le blocage vaut **dans les deux sens** : l'un a bloqué l'autre, et ni l'un ni l'autre ne peut plus aller vers l'autre.

| | Celui qui bloque | Celui qui est bloqué |
|---|---|---|
| La page de l'autre | le minimum (photo, nom, « Depuis », « Identifié »), « Vous avez bloqué ce membre. » et « Débloquer » | ne s'ouvre plus : « Ce profil n'est plus disponible. », comme un compte suspendu |
| Le panneau de l'autre (« Client », « Annonceur ») | sans « Voir le profil » | pareil |
| Les annonces de l'autre | retirées des listes (accueil, recherche, carrousels) ; leur page dit « Plus disponible » à la place de « Réserver » | pareil |
| Une annonce de l'autre en favori | reste, marquée « Plus disponible » | pareil |
| Nouvelle demande de réservation | impossible | impossible |
| Nouvelle question sur une annonce | impossible ; leurs questions déjà ouvertes sont fermées | pareil |
| Être prévenu | — | jamais ; il voit ce que tout le monde voit d'un profil indisponible |

### Ce qui ne change pas

- **Les réservations encore en cours continuent**, avec leur fil de messages : un séjour en cours doit pouvoir se
  dérouler. Une fois la réservation terminée, refusée, annulée ou expirée, on n'écrit plus dans son fil tant que le blocage
  dure. Ouvert depuis une de leurs réservations **encore en cours** (en attente, ou acceptée et pas
  terminée), le panneau de l'autre reste normal, téléphone compris, mais sans « Voir le profil » ; terminée, refusée, annulée ou expirée, le blocage
  s'applique aussi depuis elle.
- Les avis déjà laissés restent.
- Deux membres qui administrent le même partenaire continuent à se voir dans son espace et son fil.

### Au back-office

L'équipe n'a rien à faire. Pour information :

- la fiche d'un membre a un onglet **« Membres bloqués »** quand il en a : combien de membres il bloque, par combien il
  est bloqué ;
- la page d'un signalement dit si **son auteur a aussi bloqué** le membre signalé.

## Suspendre un compte (back-office)

### Suspendre ou supprimer ?

| | Suspendre | Supprimer |
|---|---|---|
| Quand | un doute à lever, un manquement qui peut se corriger | un cas grave : fraude avérée, récidive |
| Revenir en arrière | à tout moment (« Réactiver ») | pendant 30 jours (« Restaurer »), puis plus jamais : le compte est [vidé](suppression-de-compte.md) |
| Ses annonces | masquées, reviennent toutes seules | désactivées ; l'équipe les réactive une par une après une restauration |
| Ses packs | en pause, reprennent avec leurs jours restants | courent toujours : les jours passés sont perdus |
| Ses réservations | celles pas commencées annulées, pour de bon | pareil |

Dans le doute, suspendre : seules les réservations annulées ne reviennent pas.

### Où

- **Depuis la fiche du membre** (Utilisateurs › le membre) : « Suspendre », en haut de la page, avec un **motif
  obligatoire**, interne à l'équipe. On ne peut pas suspendre son propre compte.
- **Depuis un signalement** : « Traiter » avec la mesure **« Compte suspendu »** suspend aussi le membre ; la note
  interne sert de motif, à défaut le motif du signalement.
- **Réactiver** : « Réactiver », en haut de la fiche d'un compte suspendu. Son profil et ses annonces
  sont de nouveau visibles ; ses réservations annulées ne reviennent pas. Ses packs reprennent :
  voir [Ses packs](#ses-packs).

Il faut la permission de modifier les comptes ; le super administrateur peut toujours.

### Ce que fait une suspension

| | Le compte suspendu | Les autres membres |
|---|---|---|
| Connexion | ses sessions se ferment aussitôt (l'app revient à la connexion) ; il ne peut plus se connecter : « Votre compte est suspendu. Contactez-nous pour en savoir plus. » | — |
| Sa page de membre | — | ne s'ouvre plus : « Ce profil n'est plus disponible. » ; sauf depuis une réservation acceptée et pas terminée entre eux, pour que l'autre membre ait son téléphone. Aucun lien n'y mène plus : son nom reste, sans lien, sur ses annonces, les réservations, les messages et les avis |
| Ses annonces | — | retirées des listes et de « Récemment consultés » ; leur page dit « Plus disponible » à la place de « Réserver » ; en favori, marquées « Plus disponible » |
| Être prévenu | par e-mail (SMS sans e-mail vérifié), quelles que soient ses préférences, sans le motif interne ; un fil « Compte suspendu » qu'il lit à son retour ; les deux disent ce que deviennent ses réservations, s'il en a | — |
| Ses réservations | celles pas commencées sont annulées ; un séjour commencé continue | prévenus, sans qu'on leur parle de suspension : voir [Les réservations d'un compte suspendu](reservations-compte-suspendu.md) |
| Son e-mail et son numéro | ne servent à aucune autre inscription tant qu'il est suspendu | — |

Rien n'est supprimé : ses annonces, ses conversations et ses partenaires restent en place, et reviennent à la
réactivation, pas ses réservations annulées ; son fil le dit (« Compte réactivé »). Sur sa fiche, l'onglet « Suspension » dit depuis quand, par qui et pourquoi ; la liste des
comptes a un filtre « Suspendu ».

### Ses packs

Aucun pack ne court pendant une suspension : il s'arrête, et reprend à la réactivation avec les jours qui lui restaient.
L'équipe n'a rien à choisir. Aucun message de suspension n'en parle au membre, puisqu'elle peut être définitive ; il
le lit à la réactivation : « Vos packs reprennent là où ils s'étaient arrêtés. » Au back-office, un pack arrêté est dit « En pause ».

Un paiement validé ou refusé pendant la suspension, ou une réponse de l'équipe, s'écrit seulement dans son fil, sans e-mail ni
SMS. Pour un partenaire, tous ses autres membres, simples membres compris, les reçoivent par e-mail et SMS.
Ils les lisent aussi dans le fil et peuvent y écrire, même si son seul administrateur est suspendu.

| Pack | Pendant la suspension | À la réactivation |
|---|---|---|
| Actif | en pause | reprend avec ses jours restants |
| Prolongé pendant | en pause, allongé de la durée payée | reprend avec ses jours restants et la durée payée |
| Acheté pendant | en pause dès le départ | commence ce jour-là, avec sa durée entière |
| Terminé avant, ou en attente de paiement | rien | rien |
| Abonnement ou mise en avant d'un partenaire | continue : le partenaire reste visible | rien |

#### Comment la pause est calculée

Un pack n'a pas de statut enregistré : « En cours », « Terminé » et « En pause » se déduisent, le dernier de la suspension du
compte.

1. **À la suspension**, seule la date de suspension du compte est notée. Les dates des packs ne changent pas.
2. **Pendant la suspension**, un pack est en pause s'il n'était pas déjà terminé à cette date et n'est pas celui d'un
   partenaire. Sa pause commence à la suspension, ou à son début s'il a été payé après.
3. **À la réactivation**, la fin de chaque pack en pause est repoussée d'autant de jours que sa pause a duré.

Exemple : un compte suspendu le 1er mars et réactivé le 21 mars, soit 20 jours.

| Pack | Fin avant | Pause | Fin après | Jours restants le 21 mars |
|---|---|---|---|---|
| Actif | 31 mars | 20 jours | 20 avril | 30, comme le 1er mars |
| Terminé entre-temps | 6 mars | 20 jours | 26 mars | 5, comme le 1er mars |
| Payé le 18 mars | 17 avril | 3 jours | 20 avril | 30, sa durée entière |
| Terminé avant | 25 février | aucune | 25 février | 0 |

Pendant la suspension, la date de fin enregistrée reste donc l'ancienne : dans la liste des annonces du back-office, elle
s'affiche avec « En pause » dessous. Si la suspension est définitive, il n'y a rien à faire : les packs restent arrêtés.
Suspendre un compte déjà suspendu garde la première date.

L'historique des achats garde les périodes payées. Au back-office, le dernier abonnement du pack montre dessous sa
nouvelle fin : « Prolongé jusqu'au 20 avr. 2027 ».

#### Ce qui ne met pas un pack en pause

- **Le membre lui-même** : il ne peut pas mettre son pack en pause. Une annonce louée se retire du pack et laisse sa place à
  une autre.
- **Un compte supprimé** (et non suspendu) : ses packs courent toujours. Restauré, il ne retrouve que les jours qui restent.
  Ses annonces ont gardé leur place dans ses packs : elles s'affichent de nouveau dès que l'équipe les réactive.
  Rien n'est rendu ni remboursé automatiquement : l'équipe décide au cas par cas, et peut
  [ajouter des jours](packs.md#suivre-un-pack-au-back-office) à chaque pack.

## La suite d'un signalement

On signale un membre depuis le bas de sa page (« Signaler »), ou une annonce depuis le bas de sa fiche (« Signaler
l'annonce » : fraude ou arnaque, informations fausses, contenu inapproprié, autre) ; une seule fois chacun. Une annonce
signalée l'est au nom de son annonceur : au back-office, le signalement montre l'annonce (colonne et filtre « Annonce »,
lien vers sa page) ; l'équipe est prévenue (le compte du pays de l'annonce, sinon du membre signalé), pas l'annonceur, et l'annonce reste en ligne tant que l'équipe n'agit pas.
[Un avis, ou la réponse d'un annonceur](avis.md#signaler-un-avis), se signale de la même façon ; le filtre « Concerne » du back-office sépare
membres, annonces, avis et réponses. Suspendre son auteur ne retire pas l'avis : ce sont deux décisions.

Le membre qui signale suit son signalement dans un fil avec l'équipe, « Signalement · Annonce · Fraude ou arnaque » par exemple (dans Messages et dans **Profil ›
Confidentialité › Signalements**). L'équipe y répond depuis la page du signalement, puis « Traiter » avec une
mesure. Le membre qui a signalé apprend que son signalement a été traité, jamais quelle mesure a été prise.

Le membre signalé n'apprend jamais qui l'a signalé ni le texte du signalement. Chaque mesure lui ouvre un fil, signé
« Stay », qui dit la règle enfreinte :

| Mesure | Pour | Ce qui se passe | Prévenu |
|---|---|---|---|
| Aucune | membre, annonce, avis | rien | — |
| Avertissement | membre, annonce, avis | un fil « Avertissement » : un message automatique, avec la règle enfreinte (pas de texte de l'équipe à l'envoi) ; il peut répondre, l'équipe lui répond depuis le signalement (« Membre signalé »). Pour une annonce signalée, il dit laquelle ; elle reste en ligne. Pour un avis signalé, il ne dit pas qu'il y a eu un signalement | e-mail ou SMS selon ses préférences |
| Annonce désactivée | annonce signalée | l'annonce passe au statut « Désactivée par l'équipe » : hors des listes ; elle garde sa place dans son pack et ses mises en avant, sans effet, mais n'entre plus dans un pack ; l'annonceur ne la publie plus, ne la duplique plus, ne la met plus dans un pack ; sa carte de « Mes annonces » ouvre sa page, où il la modifie et retrouve le fil dans « Messages » ; le menu ⋮ du fil a « Voir l'annonce », qui ouvre cette page ; seule l'équipe la réactive (« Réactiver » sur sa fiche, elle retrouve son statut d'avant, publiée, brouillon ou archivée, dans les packs qu'elle a gardés ; supprimée entre-temps, il faut d'abord la restaurer) ; ses réservations sont gardées, ou annulées si elles n'ont pas commencé, [au choix de l'équipe](annonce-supprimer-archiver.md#désactivée-par-léquipe) | e-mail ou SMS selon ses préférences ; à la réactivation aussi |
| Annonce supprimée | annonce, depuis sa fiche ou la liste, sans règle citée | un fil « Annonce supprimée », où il peut répondre ; restaurée par l'équipe, une annonce publiée revient en brouillon ; voir [Supprimer, archiver ou dépublier une annonce](annonce-supprimer-archiver.md) | e-mail ou SMS selon ses préférences ; à la restauration aussi |
| Avis retiré | un avis, depuis son signalement, la page « Avis », la fiche d'une annonce ou d'une réservation | un fil « Avis retiré », avec le motif et le mot de l'équipe, où il peut répondre ; le menu ⋮ a « Voir la réservation » ; l'avis ne se lit plus et ne compte plus, et il ne peut pas en donner un autre pour ce séjour ; voir [Les avis](avis.md#quand-léquipe-retire-un-avis) | e-mail obligatoire, SMS selon ses préférences ; à la remise aussi |
| Réponse retirée | la réponse d'un annonceur à un avis, depuis son signalement ou les mêmes pages | un fil « Réponse retirée », avec le motif et le mot de l'équipe, où il peut répondre ; l'avis reste en place, et il ne peut pas publier une autre réponse à cet avis ; voir [Les avis](avis.md#répondre-à-un-avis) | e-mail obligatoire, SMS selon ses préférences ; à la remise aussi |
| Compte suspendu | membre, annonce, avis | voir « Suspendre un compte » ; pour une annonce signalée, elle est aussi désactivée, et le reste quand le compte est réactivé | e-mail obligatoire |
| Compte supprimé | membre (pour une annonce ou un avis, depuis la fiche du compte) | après confirmation : le compte est fermé (plus de connexion, pas de récupération par lui-même), ses annonces désactivées, ses réservations pas commencées annulées (« Annulée par l'équipe » dans leur fil, l'autre membre prévenu), son e-mail et son numéro bloqués pour une réinscription, même une fois le compte vidé ; l'équipe peut le restaurer pendant 30 jours (« Restaurer » dans la liste des comptes supprimés) : ses annonces restent désactivées, dans ses packs, qui ont continué de courir | e-mail obligatoire : la règle enfreinte et comment contester |

Dans « Messages », le filtre « Concerne › Équipe Stay » ne garde que ces fils, avec un sujet par mesure.

**Sans signalement**, l'équipe prend les mêmes mesures d'elle-même, avec les mêmes effets et les mêmes messages : sur la
fiche d'un compte, « Avertir » (la règle enfreinte, obligatoire), « Suspendre » et « Supprimer » (la règle, facultative,
rappelée au membre ; le motif interne reste caché) ; sur la fiche d'une annonce, « Désactiver » (la règle, obligatoire)
puis « Réactiver ». Un bouton « Messages » sur ces fiches lit le fil du membre et lui répond, signé « Stay » ;
l'ouvrir marque ses messages lus, et il voit la double coche. Le message automatique dit alors « Votre compte ne
respecte pas nos règles » au lieu de « Votre compte a été signalé et ne respecte pas nos règles ».

« Contenu retiré » n'est plus proposé ; un ancien traitement garde ce libellé. Supprimer un compte depuis sa fiche au
back-office le ferme de la même façon, sans motif. La fiche d'un membre a un onglet « Mesures » : ses avertissements, ses
annonces désactivées ou supprimées par l'équipe, ses avis et ses réponses retirés, sa fermeture. L'adresse donnée pour contester se règle par `AUTH_CONTACT_EMAIL` (à défaut, l'adresse
d'envoi des e-mails).

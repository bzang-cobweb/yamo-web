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

- **Les réservations déjà faites continuent**, quel que soit leur état, avec leur fil de messages : un séjour en cours
  doit pouvoir se dérouler. Ouvert depuis une de leurs réservations **encore en cours** (en attente, ou acceptée et pas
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

### Où

- **Depuis la fiche du membre** (Utilisateurs › le membre) : « Suspendre », en haut de la page, avec un **motif
  obligatoire**, interne à l'équipe. On ne peut pas suspendre son propre compte.
- **Depuis un signalement** : « Traiter » avec la mesure **« Compte suspendu »** suspend aussi le membre ; la note
  interne sert de motif, à défaut le motif du signalement.
- **Réactiver** : « Réactiver », en haut de la fiche d'un compte suspendu. Son profil et ses annonces
  sont de nouveau visibles ; ses réservations annulées ne reviennent pas. S'il a perdu des jours de pack, une case
  « Rendre les jours de suspension à ses packs », décochée, dit ce qui sera rendu (« 2 packs seront prolongés de 20
  jours. ») : voir [Ses packs](#ses-packs).

Il faut la permission de modifier les comptes ; le super administrateur peut toujours.

### Ce que fait une suspension

| | Le compte suspendu | Les autres membres |
|---|---|---|
| Connexion | ses sessions se ferment aussitôt (l'app revient à la connexion) ; il ne peut plus se connecter | — |
| Sa page de membre | — | ne s'ouvre plus : « Ce profil n'est plus disponible. » |
| Ses annonces | — | retirées des listes et de « Récemment consultés » ; leur page dit « Plus disponible » à la place de « Réserver » ; en favori, marquées « Plus disponible » |
| Être prévenu | par e-mail (SMS sans e-mail vérifié), quelles que soient ses préférences, sans le motif interne ; un fil « Compte suspendu » qu'il lit à son retour ; les deux disent ce que deviennent ses réservations, s'il en a | — |
| Ses réservations | celles pas commencées sont annulées ; un séjour commencé continue | prévenus, sans qu'on leur parle de suspension : voir [Les réservations d'un compte suspendu](reservations-compte-suspendu.md) |
| Son e-mail et son numéro | ne servent à aucune autre inscription tant qu'il est suspendu | — |

Rien n'est supprimé : ses annonces, ses conversations et ses partenaires restent en place, et reviennent à la
réactivation, pas ses réservations annulées ; son fil le dit (« Compte réactivé »). Sur sa fiche, l'onglet « Suspension » dit depuis quand, par qui et pourquoi ; la liste des
comptes a un filtre « Suspendu ».

### Ses packs

Ses packs continuent de courir pendant la suspension, sans remboursement. À « Réactiver », l'équipe peut lui rendre les
jours perdus, par exemple si la suspension était une erreur ; le membre le lit dans son fil et son alerte (« Vos packs sont
prolongés de 20 jours. »).

| Pack | Case cochée |
|---|---|
| Actif au début de la suspension | prolongé des jours de suspension ; terminé entre-temps, il retrouve les jours qui lui restaient |
| Commencé pendant la suspension | prolongé des jours écoulés depuis son début |
| Terminé avant, ou en attente de paiement | rien |
| Abonnement d'un partenaire | rien : le partenaire est resté visible |

Quand ses packs n'ont pas perdu le même nombre de jours, le texte dit « de 20 jours au plus ». L'historique des achats
garde les périodes payées. Un compte supprimé n'est pas remboursé automatiquement : l'équipe décide au cas par cas.

## La suite d'un signalement

On signale un membre depuis le bas de sa page (« Signaler »), ou une annonce depuis le bas de sa fiche (« Signaler
l'annonce » : fraude ou arnaque, informations fausses, contenu inapproprié, autre) ; une seule fois chacun. Une annonce
signalée l'est au nom de son annonceur : au back-office, le signalement montre l'annonce (colonne et filtre « Annonce »,
lien vers sa page) ; l'annonceur n'est pas prévenu et l'annonce reste en ligne tant que l'équipe n'agit pas.

Le membre qui signale suit son signalement dans un fil « Signalement » avec l'équipe (dans Messages et dans **Profil ›
Confidentialité › Signalements**). L'équipe y répond depuis la page du signalement, puis « Traiter » avec une
mesure. Le membre qui a signalé apprend que son signalement a été traité, jamais quelle mesure a été prise.

Le membre signalé n'apprend jamais qui l'a signalé ni le texte du signalement. Chaque mesure lui ouvre un fil, signé
« Stay », qui dit la règle enfreinte :

| Mesure | Pour | Ce qui se passe | Prévenu |
|---|---|---|---|
| Aucune | membre, annonce | rien | — |
| Avertissement | membre, annonce | un fil « Avertissement » : un message automatique, avec la règle enfreinte (pas de texte de l'équipe à l'envoi) ; il peut répondre, l'équipe lui répond depuis le signalement (« Membre signalé »). Pour une annonce signalée, il dit laquelle ; elle reste en ligne | e-mail ou SMS selon ses préférences |
| Annonce désactivée | annonce signalée | l'annonce passe au statut « Désactivée par l'équipe » : hors des listes, des packs et des annonces éligibles ; l'annonceur ne la publie plus, ne la duplique plus, ne la met plus dans un pack ; sa carte de « Mes annonces » ouvre sa page, où il la modifie et retrouve le fil dans « Messages » ; le menu ⋮ du fil a « Voir l'annonce », qui ouvre cette page ; seule l'équipe la réactive (« Réactiver » sur sa fiche, elle repasse publiée, hors pack) | e-mail ou SMS selon ses préférences ; à la réactivation aussi |
| Compte suspendu | membre, annonce | voir « Suspendre un compte » ; pour une annonce signalée, elle est aussi désactivée, et le reste quand le compte est réactivé | e-mail obligatoire |
| Compte supprimé | membre (pour une annonce, depuis la fiche du compte) | après confirmation : le compte est fermé (plus de connexion, pas de récupération par lui-même), ses annonces désactivées, ses réservations à venir annulées (« Annulée par l'équipe » dans leur fil, l'autre membre prévenu), son e-mail et son numéro bloqués pour une réinscription, même après la purge ; l'équipe peut le restaurer pendant 30 jours (« Restaurer » sur sa fiche) | e-mail obligatoire : la règle enfreinte et comment contester |

**Sans signalement**, l'équipe prend les mêmes mesures d'elle-même, avec les mêmes effets et les mêmes messages : sur la
fiche d'un compte, « Avertir » (la règle enfreinte, obligatoire), « Suspendre » et « Supprimer » (la règle, facultative,
rappelée au membre ; le motif interne reste caché) ; sur la fiche d'une annonce, « Désactiver » (la règle, obligatoire)
puis « Réactiver ». Un bouton « Messages » sur ces fiches lit le fil du membre et lui répond, signé « Stay » ;
l'ouvrir marque ses messages lus, et il voit la double coche. Le message automatique dit alors « L'équipe Stay a
constaté un manquement à nos règles » au lieu de « Votre compte a été signalé ».

« Contenu retiré » n'est plus proposé ; un ancien traitement garde ce libellé. Supprimer un compte depuis sa fiche au
back-office le ferme de la même façon, sans motif. La fiche d'un membre a un onglet « Mesures » : ses avertissements, ses
annonces désactivées, sa fermeture. L'adresse donnée pour contester se règle par `AUTH_CONTACT_EMAIL` (à défaut, l'adresse
d'envoi des e-mails).

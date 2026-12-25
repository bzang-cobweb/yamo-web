# 2026-12-25 — Avis : retrait par l'équipe, et une seule date limite

Demande : l'humain, dans le chat, « autres choses sur les avis ? », puis « Préparer le contrat » ; ensuite « en
backoffice on peut ajouter une ressource avis pour vérifier tous les avis (client et annonceur) ? ».
Validation : oui, par l'humain le 2026-12-25 (« Valider le contrat »).
Ajout en cours de route : « le filtre concerne des messages doit proposer tous ces nouveaux fils » (2026-12-25).

## Ce que j'ai compris

Trois manques, lus dans le code :

1. l'équipe voit et supprime l'avis d'un client sur un logement, mais l'avis d'un annonceur sur un client n'apparaît nulle part au
   back-office ;
2. un avis supprimé par l'équipe peut être redonné tel quel, et son auteur n'est pas prévenu ;
3. il n'y a pas de date limite pour donner un avis. Or un avis seul devient public 14 jours après avoir été donné : l'autre peut alors le
   lire, puis noter en réaction.

## 1. Une seule date limite : 14 jours après la fin du séjour

- Le client et l'annonceur ont **14 jours après le dernier jour du séjour** pour donner leur avis, et pour le modifier. Ensuite, plus de
  bouton « Laisser un avis », plus d'invitation possible, et le séjour sort de « Avis à donner ».
- Les deux avis donnés avant la date limite se figent tout de suite, comme aujourd'hui.
- **Un avis seul devient public à la date limite**, quand l'autre ne peut plus noter. Il n'est donc plus jamais lu par quelqu'un qui peut
  encore réagir.
- Le client peut toujours retirer son avis tant que l'annonceur n'a pas noté ; après la date limite, il ne peut plus en donner un autre.
- Le réglage du back-office « Délai de modification d'un avis » devient « Délai pour donner un avis », en jours après la fin du séjour.
  Vide : 14. Sa valeur actuelle est gardée.
- Les formulaires disent la date : « Vous avez jusqu'au 12 janv. 2027 pour donner et modifier votre avis. »
- **Un rappel, 3 jours avant la date limite**, à celui qui n'a pas encore donné son avis. Une seule fois, par e-mail et SMS selon ses
  réglages, aux mêmes conditions que l'invitation du lendemain. Pas de rappel si le délai réglé est de 4 jours ou moins : il suivrait de trop
  près l'invitation.

**Ce que cela remplace :** « Pas de délai pour donner un avis » (contrat `2026-12-23-supprimer-ou-archiver-une-annonce`, point 5) et le délai
compté depuis l'avis (`2026-12-02-avis-modifiable-14-jours`).

**Les séjours déjà terminés :** la règle s'applique à eux aussi. Un avis déjà public le reste. Un séjour terminé depuis plus de 14 jours ne
reçoit plus d'avis.

## 2. L'équipe retire un avis, dans les deux sens

| Où | Ce que l'équipe voit |
|---|---|
| Fiche de l'annonce, onglet « Avis » | les avis des clients sur le logement (existe déjà) |
| **Nouvelle page « Avis »** du menu | tous les avis, en deux onglets : « Des clients » (sur un logement) et « Des annonceurs » (sur un client) |
| Fiche de la réservation | les deux avis du séjour, avec leur auteur et leur date |

La page « Avis » :

- les plus récents d'abord : la date, l'auteur, le membre ou l'annonce évalués, la note, le commentaire, et l'état (« Pas encore public »,
  « Public », « Retiré ») ;
- une recherche dans le commentaire, le nom d'utilisateur de l'auteur et celui du membre évalué ;
- des filtres : pays, note, état, période ;
- ouvrir un avis montre le commentaire entier, la réservation, et l'avis de l'autre sur le même séjour ;
- on ne peut ni créer ni modifier un avis, seulement le retirer ou le remettre.

- « Supprimer » devient **« Retirer »**, aux trois endroits, avec un **motif** obligatoire parmi ceux des signalements (comportement
  inapproprié, fraude, contenu inapproprié, informations fausses, autre) et une note facultative pour l'auteur.
- La suppression de plusieurs avis à la fois disparaît : chaque retrait a son motif.
- L'avis retiré **reste enregistré**, avec qui l'a retiré, quand et pourquoi. Il ne se lit plus dans l'app et ne compte plus dans aucune
  note. L'équipe le voit encore, marqué « Retiré ».
- **« Remettre »** annule un retrait fait par erreur : l'avis et la note reviennent, l'auteur est prévenu.
- Mêmes droits qu'aujourd'hui pour les avis (voir, supprimer) ; le super administrateur peut tout faire.

## 3. Un avis retiré ne se redonne pas

- L'auteur ne peut ni le modifier, ni en donner un autre pour ce séjour. Sur la page de la réservation, « Votre avis » dit « Retiré par
  l'équipe Stay ».
- L'autre membre garde son propre avis, toujours public s'il l'était. Il n'est pas prévenu, et ne voit plus l'avis retiré.
- Un retrait ne rouvre rien : si les deux avis étaient donnés, celui qui reste est toujours figé.

## 4. L'auteur est prévenu

- Comme pour une annonce désactivée : un nouveau fil « Avis retiré » dans ses « Messages », entre lui et l'équipe seulement, avec le motif et la
  note. Il peut y répondre pour contester. Ce n'est pas le fil de la réservation, que l'autre membre lit aussi.
- Un fil par avis retiré ; si l'avis est remis, le message arrive dans le même fil.
- Son menu ⋮ a une entrée, « Voir la réservation » : la page du séjour concerné.
- E-mail obligatoire, quels que soient ses réglages ; SMS selon ses réglages.
- Rien n'est envoyé à un compte supprimé.

## 5. Conditions et documentation

- Conditions, « Avis et notes » (fr, en, de) : la date limite, la publication, et le retrait par l'équipe avec son motif et la possibilité de
  répondre.
- `docs/avis.md`, `docs/blocage-et-suspension.md` (les mesures de l'équipe) et `docs/reservations-rappels.md` (le nouveau rappel).

## Hors de ce contrat

- Signaler un avis précis (on peut signaler le membre).
- Répondre publiquement à un avis.

## Découpage

1. La date limite : la règle, à un seul endroit pour les deux avis, la publication, les notes recalculées chaque nuit, le réglage, les textes.
2. Le rappel 3 jours avant.
3. Le retrait et la remise : un seul service pour les trois écrans, les colonnes ajoutées aux deux avis, la mesure et son fil.
4. La page « Avis », puis la fiche de l'annonce et celle de la réservation.
5. Conditions, documentation, décision.

Rien à changer dans l'app : tout est servi par le serveur. Les migrations ne font qu'ajouter des colonnes.

## Critères de succès

- Au dernier jour du délai, chacun peut donner et modifier son avis ; le lendemain, plus personne ne le peut, par l'app comme par l'API.
- À aucun moment un membre qui peut encore donner son avis ne lit celui de l'autre, ni sur la réservation, ni sur une page publique, ni dans
  une note moyenne.
- Un avis seul devient public le lendemain de la date limite, sans action de personne, et la note de l'annonce suit.
- Aucun avis public aujourd'hui ne disparaît.
- L'équipe retire un avis d'annonceur comme un avis de client, avec un motif. Il disparaît de toutes les listes et moyennes de l'app, son
  auteur est prévenu une seule fois et ne peut pas en donner un autre.
- La page « Avis » montre tous les avis, des clients et des annonceurs, y compris retirés et pas encore publics.
- « Remettre » rend l'avis et les notes tels qu'ils étaient.
- Le rappel part une seule fois, seulement à qui peut encore donner son avis.
- Les tests des modules touchés passent, un essai annulé sur MariaDB le confirme, et les écrans sont vus dans l'app et au back-office.

## Ce que j'ai décidé seul

- Un membre qui ne peut pas noter pour une autre raison que la date (blocage, compte suspendu) ne lit plus l'avis de l'autre avant la date
  limite : débloqué ou réactivé, il pourrait noter en l'ayant lu.
- Un auteur suspendu trouve le fil à son retour, sans e-mail ni SMS, comme pour les autres mesures : il
  ne peut pas ouvrir l'app. C'est un écart avec « E-mail obligatoire » (point 4).
- Personne n'est prévenu quand une personne de l'équipe retire son propre avis.
- L'e-mail donne le motif et la règle, pas le mot de l'équipe, qui est dans le fil. L'e-mail des autres mesures répétait deux fois « Retrouvez
  le détail dans l'app » : une seule fois maintenant.
- Changer le délai au back-office recalcule les notes aussitôt ; l'allonger recache un avis seul déjà public.
- « Équipe Stay » est à la fois une entrée de « Concerne » et un sujet sous « Annonces » (décision `2026-12-25-filtre-messages-equipe`).
- La colonne `review_edit_days` garde son nom ; son libellé change.
- Conditions et politique de confidentialité disaient les avis publiés « avec votre prénom » : ils le sont avec le nom d'utilisateur. Corrigé.

## Ce qui a été fait

- Les cinq points du découpage et l'ajout du filtre. Migration : `2026_12_25_120000_add_removal_to_reviews`.
- À la mise en ligne : la migration avant le code, puis `php artisan review:refresh-summaries --all` une fois (des avis plus anciens deviennent
  publics), et `php artisan queue:restart`.
- Vérification indépendante : GO, sans écart bloquant (`.ia/runs/2026-12-25-moderation-et-delai-des-avis/01-qa-check.md`). Corrigé ensuite : les avis retirés
  dans l'onglet « Mesures » d'un membre, un formulaire qui annonçait un avis retiré, les notes recalculées quand le délai change, un seul
  fil par avis même retiré deux fois, les données de démonstration rejouables après un retrait.
- Écrans vus dans l'app et au back-office le 2026-12-25. Corrigé à cette occasion : le formulaire donne aussi la date limite quand l'autre a déjà
  noté ; un membre qui ne peut pas noter (blocage) lit « il s'affichera après le … » au lieu de « quand vous aurez donné le vôtre » ;
  la fin de l'e-mail de retrait, redondante.
- « Votre avis », retiré, ouvre le fil « Avis retiré » (décision `2026-12-25-avis-retire-ouvre-son-fil`).

## Ce que je n'ai pas vérifié

- La réception réelle d'un SMS.

## Ce qui reste en suspens

- La relecture des conditions par un juriste.

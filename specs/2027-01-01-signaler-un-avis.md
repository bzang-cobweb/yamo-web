# Contrat — Signaler un avis

- **Demande** : « ok je veux signaler un avis » (humain, chat du 2027-01-01) ; puis, le même jour : l'avis s'ouvre dans un panneau
  à hauteur maximale ; « mettre un lien signaler après l'avis […] comme sur les autres signalement », qui devient « Voir mon signalement » ;
  « garder publier la réponse actuel » (pas de boutons au pied, proposition abandonnée).
- **Validation** : validé par l'humain le 2027-01-01 (« Valider le contrat »), petite modification de l'app comprise.

## Ce que j'ai compris

Aujourd'hui, on signale un membre ou une annonce, pas un avis : devant un avis insultant ou faux, il faut signaler son auteur et expliquer
dans le message de quel avis on parle. L'équipe doit ensuite le retrouver elle-même. On veut signaler **l'avis précis**, et que l'équipe
puisse le retirer **depuis le signalement**.

Le parcours reste celui d'une annonce signalée (contrat 2026-12-21-signaler-une-annonce) : même formulaire, même fil, même page au back-office.

## Le parcours

1. **Ce qui se signale** : l'avis d'un client, l'avis d'un annonceur sur un client, et la **réponse** publique d'un annonceur. La réponse est
   un texte public comme l'avis, mais d'un autre auteur : elle se signale à part.
2. **Qui** : tout membre connecté qui lit l'avis, sauf son auteur. Un visiteur sans compte ne signale pas, comme pour une annonce.
   Un avis pas encore public ne se signale pas, même par un appel direct.
3. **Où** :
   - dans la liste des avis d'une annonce et les avis de la page d'un membre : un menu ⋮ sur l'avis, avec « Signaler l'avis » et, s'il y a une
     réponse, « Signaler la réponse » ;
   - un lien sous l'avis, dans le panneau d'un avis ouvert (voir « Le panneau d'un avis »).
   - Déjà signalé, l'entrée devient « Voir mon signalement » et ouvre son fil.
4. **Le formulaire**, en panneau : « Signaler », le nom de l'auteur dessous, le texte signalé en rappel, un **motif** et un **message**
   (1 000 caractères au plus), tous deux obligatoires. Motifs : comportement inapproprié, fraude ou arnaque, contenu inapproprié,
   informations fausses, autre. Une phrase dit : « Un avis négatif n'est pas retiré pour cette raison. »
5. **Une seule fois** par avis et par réponse, pour chaque compte. Cela n'empêche pas de signaler aussi le membre ou l'annonce.
6. **Ce que voient les autres** : rien. L'avis reste visible et compte dans la note tant que l'équipe n'agit pas ; son auteur n'est pas
   prévenu du signalement et ne saura jamais qui l'a fait.
7. **Le suivi** est celui des autres signalements : fil « Signalement » avec l'équipe, « Signalements » dans Confidentialité. Sa carte
   dit « Avis de <auteur> · <motif> », ou « Réponse de <auteur> · <motif> ».

## Le panneau d'un avis

Il s'ouvre à la **hauteur maximale**. Le lien est discret, comme « Signaler » en bas de la page d'un membre ou d'une annonce.

| Panneau | Contenu, dans l'ordre | Une fois signalé |
|---|---|---|
| **Client**, « Avis sur vous » | l'avis de l'annonceur, puis le lien « Signaler » | « Voir mon signalement » |
| **Annonceur**, « Avis clients » | l'avis du client, puis le lien « Signaler », puis « Votre réponse » **comme aujourd'hui** (publier, enregistrer, supprimer) | « Voir mon signalement » ; la réponse ne change pas |
| **Client**, son propre avis, si l'annonceur y a répondu | son avis, la réponse de l'annonceur, puis le lien « Signaler la réponse » | « Voir mon signalement » |

- Le lien ouvre le formulaire de signalement dans un panneau à la hauteur de son contenu. Envoyé, il se ferme et le lien devient « Voir mon
  signalement » sans rouvrir l'avis. Un texte commencé dans « Votre réponse » n'est pas perdu.
- « Voir mon signalement » ouvre le fil avec l'équipe.
- L'annonceur ne répond qu'à un avis public, que son auteur ne modifie plus : « Signaler la réponse » n'a donc sa place que dans l'avis en lecture.
- Un avis ou une réponse retirés par l'équipe n'ont pas de lien « Signaler ».

## Au back-office

1. Le signalement montre l'avis ou la réponse : son texte **tel qu'il était au moment du signalement**, la note, le séjour, et un lien vers la
   page de l'avis. Un filtre distingue membre, annonce, avis et réponse.
2. « Traiter » propose : aucune mesure, avertissement, **avis retiré** (ou **réponse retirée**), compte suspendu. Retirer passe par la même
   action que « Retirer » sur la page « Avis » : même fil, même e-mail à l'auteur, motif repris du signalement, modifiable.
3. L'avis déjà retiré, ou supprimé par son auteur : la mesure n'est plus proposée, le signalement se traite quand même.
4. La page d'un avis dit combien de signalements sont à traiter, avec un lien.
5. Traité, celui qui a signalé l'apprend dans son fil, sans la mesure prise, comme aujourd'hui.
6. Suspendre le compte ne retire pas l'avis : ce sont deux décisions.

## Ce qui change techniquement

- **Base** : des colonnes ajoutées à `member_reports`, vides pour les autres signalements : l'avis du client, l'avis de l'annonceur ou la réponse
  concernés, et la copie du texte signalé. Migration additive. L'avis supprimé, le signalement reste avec sa copie.
- **Serveur** : un seul chemin pour créer un signalement, qu'il porte sur un membre, une annonce ou un avis (aujourd'hui deux contrôleurs le
  font chacun de leur côté).
- **App (petite modification à approuver avec ce contrat)** : afficher un **lien servi sous l'avis** dans un panneau, et l'ouvrir par-dessus. Les liens servis
  d'un formulaire existent, mais ils s'affichent après les champs et ne savent pas dire de quel avis il s'agit. Le menu ⋮ des cartes existe déjà, à
  confirmer sur une carte d'avis.
- Textes en français, anglais et allemand ; conditions « Avis et notes », `docs/avis.md` et `docs/blocage-et-suspension.md`.

## Critères de succès

1. Un annonceur signale l'avis d'un client, un client signale l'avis d'un annonceur ou sa réponse, un autre membre signale un avis qu'il lit.
2. L'auteur ne signale pas son propre texte ; un avis pas encore public, retiré, ou illisible pour ce compte répond « introuvable », même par appel direct.
3. Deux envois du même signalement n'en créent qu'un ; le lien devient « Voir mon signalement ».
4. L'avis, la note et l'ordre des annonces ne changent pas au signalement, et l'auteur ne reçoit rien.
5. L'équipe retire l'avis ou la réponse depuis le signalement : l'auteur est prévenu une seule fois, sans apprendre qu'il a été signalé ni par qui.
6. L'avis ou la réponse modifié ou supprimé ensuite, l'équipe lit encore le texte signalé.
7. Les signalements de membres et d'annonces marchent comme avant.
8. La liste des avis ne fait pas une requête de plus par avis.
9. L'avis s'ouvre à hauteur maximale, le signalement à la hauteur de son contenu ; envoyé, le lien devient « Voir mon signalement » et ouvre le fil.
   Publier, modifier et supprimer la réponse marchent comme avant.
10. Vu dans le simulateur ; textes présents en anglais et en allemand.

## Ce que je laisse de côté

- **Cacher automatiquement** un avis après plusieurs signalements : ce serait un moyen facile de faire taire un avis négatif.
- **Signaler depuis l'aperçu des avis** sur la page d'une annonce : il faudrait changer l'app, et la liste complète est à un toucher.
- **Le client qui répond à l'avis d'un annonceur** : un autre contrat, si vous le voulez.

## Découpage

1. La base, le chemin unique de signalement, les droits et le formulaire.
2. App : le lien sous l'avis ; serveur : le panneau de l'avis, le menu ⋮, le fil et « Signalements ».
3. Le back-office : détail, filtre, mesure « Avis retiré » ou « Réponse retirée ».
4. Conditions, documentation, simulateur, vérification indépendante.

## Ce que j'ai décidé seul

- Dans le menu ⋮ d'un avis qui a une réponse, les deux signalements se distinguent : « Voir mon signalement » et « Voir mon signalement (réponse) ».
- La phrase du formulaire, pour une réponse : « Une réponse n'est pas retirée parce qu'elle vous contredit. »
- Le droit de signaler suit ce que les listes montrent : les deux du séjour, ceux qui ouvrent l'annonce ou la page du membre noté.
- Un avertissement ou une suspension décidés depuis un avis signalé ne disent pas « a été signalé » : l'auteur devinerait par qui.
- « Traiter » a un mot facultatif pour l'auteur, comme « Retirer » ; pas de « Compte supprimé » depuis un avis, comme pour une annonce.
- Depuis une liste en panneau, ouvrir une page ferme d'abord le panneau, pour toutes les listes de l'app : la page s'ouvrait derrière.
- Dans un panneau, le menu ⋮ et le formulaire d'une carte s'affichent dans la fenêtre du panneau, pour toutes les listes : deux fenêtres
  iOS fermées ensemble bloquaient l'écran.
- Un avis ou une réponse modifié depuis : la page du signalement montre aussi le « Texte actuel », celui qui serait retiré.

## Ce qui a été fait

- Base : `2027_01_01_110000_add_review_to_member_reports_table` (additive), exécutée en local.
- Serveur : `MemberReportService`, seul chemin pour signaler un membre, une annonce, un avis ou une réponse ; `ReviewReport` (le lien, ses textes), le
  formulaire `offer.review.report`, la route `v1/reviews/{type}/{review}/report`, le droit `report` d'`OfferReviewPolicy`.
- Back-office : détail, colonne et filtre « Concerne », mesures « Avis retiré » et « Réponse retirée », signalements à traiter sur la page d'un avis.
- App : `ReviewLink` sous l'avis et sous la réponse, `SheetStack` (poser une couche ou un menu sur un panneau, le fermer), `useFormLayer`, panneau `form.full`.
- Conditions (fr, en, de), `docs/avis.md`, `docs/blocage-et-suspension.md`.
- Vu dans le simulateur : avis clients, avis donné avec réponse, avis d'une annonce en page et en panneau, avis d'un membre ; au back-office, un
  retrait complet et ses e-mails. Données d'essai supprimées.
- Vérification indépendante : premier avis défavorable. Corrigés ensuite : la règle citée à l'auteur averti (celle des annonces), un avis
  d'annonce supprimée signalable par appel direct, une réponse supprimée que rien n'indiquait, l'écran bloqué en ouvrant le fil depuis un panneau.
  Second avis favorable ; son dernier point, le retour d'Android qui fermait tout le panneau au lieu du formulaire, est corrigé et testé.

## Ce que je n'ai pas vérifié

- L'app sur Android et avec le clavier logiciel ouvert.
- Les textes anglais et allemand dans l'app, seulement par les tests ; les conditions attendent la relecture d'un juriste.
- Deux envois vraiment simultanés sur MariaDB : le verrou est écrit, testé l'un après l'autre.

## Ce qui reste en suspens

- On signale une réponse une seule fois : supprimée puis publiée de nouveau avec un autre texte, le lien reste « Voir mon signalement ». Le lecteur
  écrit alors dans son fil, et l'équipe voit le texte actuel.
- Deux pages d'avis d'annonces différentes, ouvertes l'une sur l'autre par des liens directs, se disputent le même filtre et l'app affiche une erreur.
  Ce défaut existait avant ; je n'ai pas trouvé de chemin normal qui y mène.

## Changé ensuite, à la demande de l'humain (2027-01-01)

Ces points remplacent ce que dit le contrat plus haut :

- un drapeau par texte, à la place du menu ⋮ d'un avis et des liens écrits d'un avis ouvert (`2027-01-01-drapeau-par-texte`) ;
- « Répondre » ouvre un formulaire par-dessus l'avis ; un crayon à droite de la réponse publiée (`2027-01-01-repondre-dans-son-panneau`) ;
- les titres des formulaires et des fils (`2027-01-01-titres-des-signalements`), et « Voir l'avis » dans le fil (`2027-01-01-fil-signalement-voir-l-avis`) ;
- l'affichage d'un avis ouvert, essayé comme sur les cartes puis remis comme avant (`2027-01-01-avis-ancien-affichage-en-panneau`) ; la réponse signée du nom, la date dessous (`2027-01-01-reponse-signee-du-nom`) ;
- le texte signalé dans un champ à lire seulement (`2027-01-01-titres-des-signalements`), « Voir l'avis » sans la personne pour une
  réponse signalée, et la date des cartes comme dans la liste (`2027-01-01-cartes-avis-date-comme-la-liste`) ;
- trois motifs seulement : contenu inapproprié, informations fausses, autre (`2027-01-01-motifs-d-un-avis`) ;
- le drapeau plein ouvre « Mon signalement » dans un panneau, pas le fil (`2027-01-01-mon-signalement-en-panneau`).

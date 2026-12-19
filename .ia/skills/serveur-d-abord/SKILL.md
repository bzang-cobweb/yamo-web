---
name: serveur-d-abord
description: Construire ou modifier un écran, un panneau, un bouton, un texte ou un parcours de l'app mobile en le faisant servir par le serveur (listes `Listing`, formulaires `Form`, envois `Submission`), pour redéployer l'app le moins possible. À utiliser avant tout changement visible dans l'app ; toute chose fixée côté app se présente d'abord à l'humain et attend son accord.
---

# Servi par le serveur d'abord

L'app est un lecteur : elle affiche ce que le serveur décrit. Un texte, un champ, un bouton, une liste, un lien ou
la suite d'un envoi qui vit dans le serveur change sans nouvelle version de l'app. Une chose codée dans l'app attend
la prochaine publication sur les stores, puis la mise à jour de chaque téléphone.

## La règle

1. **Par défaut, le serveur décrit.** Textes, titres, libellés, champs et validation, boutons et ce qu'ils font,
   contenu d'une liste et de ses cartes, pied de page, filtres, messages, suite d'un envoi : tout vient de l'API.
2. **L'app ne garde que le générique** : savoir afficher une liste, un formulaire, un panneau, une carte, un
   bouton, un envoi décrits par le serveur. Une capacité générique ajoutée une fois sert ensuite à tous les écrans.
3. **Fixer quelque chose côté app est l'exception** : seulement quand le servir compliquerait vraiment (une
   animation, un geste, un composant natif, un calcul hors ligne), et **toujours après l'accord de l'humain**.
4. **Demander avant**, au format d'escalade : ce que l'écran doit faire ; ce que le serveur sait déjà servir ; ce qui
   manque ; les options (capacité générique à ajouter à l'app, ou chose fixée dans l'app) avec leur coût et ce que
   chacune oblige à redéployer ; la recommandation. Attendre la réponse, puis la consigner (`bza:decision`).

## Ce que le serveur sait déjà servir

À vérifier dans le code avant de conclure qu'une chose manque (`packages/form/src/Support/`).

- **Liste** (`Listing`, `GET /v1/lists/{nom}`) : titre, recherche, filtres, texte vide, bouton de création
  (`create`), pied de page (`footer` : un formulaire `form` ou un écran `link`), colonnes, actions d'en-tête.
- **Carte** (`ListItem`) : titre, sous-titre, photo, note, cœur, étiquette, compteurs ; le toucher ouvre un écran
  (`link`) ou un formulaire (`edit`) ; boutons (`action` : envoi, formulaire, écran ou panneau nommé) ; retrait
  (`delete`).
- **Formulaire** (`Form`, `GET /v1/forms/{nom}`) : titres de barre et de contenu, sous-titre, alignement, champs et
  règles, bouton d'envoi, liens et boutons dessous (`FormAction`), étapes.
- **Envoi** (`Submission`) : méthode et point d'API tirés de la route nommée, message, suite (`SuccessAction` :
  `back`, `stay`, `reload`, `profile`, `sign-out`).
- **Panneaux nommés** (`ActionPanel.tsx` côté app) : un nom servi, un contenu que l'app connaît. À n'étendre
  qu'avec accord : c'est du code fixé dans l'app.

Une valeur nouvelle d'une liste fermée (`SuccessAction`, nom de panneau, type de champ) demande une version de l'app :
c'est une capacité à ajouter, donc une question à poser.

## Une icône actionnable

Toute icône que le serveur rend actionnable (croix, cœur, bulle, pastille, icône de barre ou de lien, ⋮) passe par un
seul composant de l'app, `ActionIcon` (`src/shared/components/ActionIcon.tsx`), qui sait tout ce qu'une action servie
peut faire (« il faut plutôt centraliser et faire un composant icon », décision 2026-12-15-composant-icone-action).
Le serveur décrit l'action avec la même forme partout :

| Ce qu'elle fait | Champs servis |
|---|---|
| Ouvrir un formulaire | `form`, `record`, `opens_in` (voir « Servir un lien ») |
| Ouvrir un écran de l'app | `link` |
| Ouvrir une liste | `list`, `filter` |
| Envoyer, avec ou sans confirmation | `method`, `endpoint`, `success`, `confirm` |

- Une nouvelle icône ne reçoit pas son propre `onPress` : elle passe l'action servie à `ActionIcon`.
- Une icône qui ne sait faire qu'une partie de ces actions est un défaut à corriger dans `ActionIcon`, pas à
  contourner côté serveur.
- Côté serveur, une icône sert son action dans cette forme commune, sans champ inventé pour un seul écran.

## Servir un lien

Tout lien servi dit comment il s'ouvre (contrat 2026-12-19-ouverture-servie-partout) ; l'app l'ouvre par un seul
geste, `openServed` (`mobile/src/shared/navigation/served.ts`), et montre les panneaux dans un hôte posé à la racine.
Changer page ↔ panneau se fait donc côté serveur seulement.

- **La cible**, fabriquée par `AppScreen` (`packages/form/src/Support/AppScreen.php`) : `form($nom, $record)`,
  `list($nom)` (ses filtres à côté, `filter`), `page($nom)`, `member($id)`, ou un écran de l'app (`/offers/12`).
  `AppScreen::kind($lien)` la lit comme l'app.
- **La façon**, `opens_in` : `AppScreen::PAGE` (vraie page), `SHEET` (panneau à la hauteur du contenu), `MODAL` (la
  feuille plein écran d'un formulaire). Un écran de l'app s'ouvre toujours en page (`AppScreen::opensIn()`).
- **À côté du lien** : `opens_in` sur un objet qui porte un `link` ou un `form` ; sinon une clé sœur
  (`link_opens_in` d'une carte pour ses liens de titre, de sous-titre et d'œil ; `link_opens_in` et
  `secondary_link_opens_in` d'un fil).
- **Sans `opens_in`, une page** : la seule règle de l'app (décision 2026-12-19-sans-indication-une-page). Tout ce qui
  ne s'ouvre pas en page le dit. `AppScreen::withFormOpenings()` donne sa modale à un formulaire servi sans indication
  (listes, menus, pages servies, calendrier, profil) ; les actions du haut d'une liste et un fil servent `sheet`.
- **Une liste montrée dans un panneau** ne peut pas ouvrir une page : ses éléments servent `sheet` (côté serveur, l'app
  ne fait rien de spécial).

## Signaux d'alerte dans une revue

- Un texte écrit dans l'app (hors messages d'erreur génériques et textes d'avant la connexion au serveur).
- Un bouton, un champ ou un écran que l'app dessine elle-même au lieu de le lire dans une réponse.
- Un point d'API que l'app compose (`/v1/offers/${id}/…`) au lieu de le recevoir.
- Un `if` de l'app sur un nom de liste, de formulaire ou de domaine.
- Une icône avec son propre `onPress` au lieu de passer par `ActionIcon`, ou qui ne sait pas ouvrir un formulaire
  servi (page ou panneau).
- Un `router.push` de l'app vers un formulaire, une liste, une page servie ou un profil servis, au lieu de
  `openServed` ; un lien nouveau servi sans `opens_in`.

## Règles absolues

- Jamais fixer une chose côté app sans avoir présenté la situation à l'humain et reçu son accord.
- Préférer une capacité générique de l'app (servie ensuite partout) à un écran codé pour un seul cas.
- L'accord et la solution retenue sont consignés au registre des décisions.

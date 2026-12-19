# `2026-12-19` — Routes de l'app : `/forms/…` et `/pages/…`, en page par défaut

- **Type** : décision
- **Question posée** : « ajouter une annonce et ajouter un partenaire le faire dans une page pas un panel », puis « par
  défaut page si rien n'est dit » et « pourquoi les urls api commencent par /profile et non /offers corriger partout où
  ce n'est pas lié au profil ». Schéma proposé : neutre générique (recommandé) ou par domaine.
- **Réponse de l'humain** : « Neutre générique ».
- **Ce qui est retenu** :
  - Un formulaire servi s'ouvre à `/forms/{nom}` (`?record=` pour son enregistrement), une page servie (le menu d'un
    module) à `/pages/{nom}` (`offer.23`, `partner.4.subscription`, `pack.60`). Le serveur les fabrique par un seul
    endroit : `Bza\Form\Support\AppScreen::form()` et `::page()`.
  - Un formulaire s'ouvre comme avant : dans sa modale (`/forms/[form]`, le groupe `forms/(modal)`, qui sur Android a
    l'allure d'un panneau), en panneau si le serveur sert `opens_in: sheet`, en vraie page (`/forms/page/[form]`, la
    flèche de retour) si le serveur sert `page` (menu) ou `opens_in: page` (menu ⋮, bouton du bas). Un premier essai,
    tout en page par défaut, a été annulé à la demande de l'humain (« remettre les panneaux là où il y en avait »).
  - En page : « Ajouter » de « Mes annonces » et de « Mes partenaires », « Devenir partenaire » ; « Notifications » et
    « Préférences » comme avant. L'identification proposée à la place de « Ajouter » garde sa modale.
  - Les anciens chemins (`/profile/{formulaire}`, `/profile/menu/{page}`, `/profile/lists/{liste}`) restent lus et
    redirigés, pour les liens déjà envoyés (notifications, e-mails).
- **Décidé seul** : un formulaire du profil (« Informations personnelles ») s'ouvre aussi à `/forms/…`, une seule route
  par sorte d'écran ; l'onglet Profil reste `/profile`. Les adresses de l'API (`/api/v1/auth/me/menu/{page}`,
  `/api/v1/forms/{nom}`) ne changent pas.
- **Motif** : demande de l'humain ; ces écrans n'appartiennent pas au profil.
- **Portée** : app (routes `forms/(modal)`, `forms/page`, `pages/`, `_layout`, liens et regex, `opens_in: page` du menu ⋮ et
  du bouton du bas), serveur (`AppScreen`, `Listing::headerAction(opensIn:)`, tous les liens servis).

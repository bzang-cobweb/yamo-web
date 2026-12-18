# Ajouter / retirer une annonce d'un pack : le nom du pack sous la barre

- **Date** : 2026-12-18
- **Statut** : active
- **Demande** : « Pack annonces formulaire ajouter des annonces mettre le nom du pack comme sous-titre du panel » ;
  « Formulaire retirer annonce du pack mettre le nom du pack comme sous-titre du panel ».

## Décision

- `subscription.pack.add` : « Sélectionner des annonces » passe dans la barre, le nom du pack dessous ; dans le
  contenu, ses places seules (« 1/3 places »).
- `subscription.pack.remove_offer` : le nom du pack en `navigation_subtitle` ; l'annonce reste en titre du contenu.

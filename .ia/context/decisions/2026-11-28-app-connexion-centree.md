# `2026-11-28` — App : le contenu du panneau de connexion est centré verticalement

- **Type** : décision
- **Question posée** : demande de l'humain dans le chat, le 2026-11-28 : « aligner verticalement le contenu » (de la
  page de connexion).
- **Ce qui est retenu** : dans le panneau « Se connecter ou s'inscrire » (`AuthSheetHost`), le contenu est centré
  verticalement (`justifyContent: 'center'` sur le contenu de `FixedFooterLayout`, qui remplit déjà la hauteur). Toutes
  les étapes du panneau en profitent (formulaire, « Bon retour », code, mot de passe, inscription) ; un contenu plus
  haut que le panneau défile comme avant.
- **Motif** : la demande ; le panneau s'ouvre à sa hauteur maximale (décision 2026-11-28-connexion-panneau) et le
  contenu restait en haut.
- **Portée** : app (`features/auth/components/AuthSheet.tsx`). Le bouton d'envoi reste dans la barre fixe du bas.
- **Corollaires** : le centrage s'applique à toutes les étapes, pas seulement au formulaire avec le logo.
- **Tranché par** : l'humain (demande dans le chat) ; l'étendue (toutes les étapes), par la session.

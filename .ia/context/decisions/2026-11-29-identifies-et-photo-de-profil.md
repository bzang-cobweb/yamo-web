# `2026-11-29` — Visibilité du profil : « Les membres identifiés », et le choix de montrer sa photo

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-11-29 : « dans la visibilité du profil rajouter donc membres
  identifiés » et « ajouter […] la possibilité de permettre à l'utilisateur de permettre qu'on affiche sa photo de
  profil si elle est renseignée ».
- **Ce qui est retenu** :
  - **Visibilité** : un nouveau choix « Les membres identifiés » (`identified`), juste après « Tout le monde ». Seul un
    visiteur identifié voit la page (`MemberVisibility`).
  - **Aide du champ** : elle explique maintenant les trois groupes. « Mes contacts » y couvre aussi les échanges de
    messages, ce qui correspond à la règle appliquée.
  - **Photo** : le formulaire « Visibilité du profil » a un interrupteur « Afficher ma photo de profil »
    (`show_photo`). La photo n'est montrée aux autres que s'il est activé (`User::publicAvatarUrl`) : sur la page du
    membre et à côté de son nom dans les notifications. Le membre voit toujours la sienne.
- **Motif** : la demande.
- **Précisions** :
  - **Activé par défaut** : l'humain l'a demandé (« Oui, activé par défaut »). Les photos déjà envoyées restent
    montrées, et chacun peut les cacher.
  - L'interrupteur est placé dans « Visibilité du profil », qui règle déjà ce que les autres voient.
- **Portée** :
  - réglages et formulaire : `Modules/Auth/app/Support/PrivacySettings.php`, `Forms/ProfileVisibilityForm.php`,
    `Models/User.php`, `lang/*/privacy.php` ;
  - affichage : `Modules/Offer/app/Support/MemberVisibility.php`, `Services/MemberProfile.php`,
    `Modules/Notification/app/Support/ActorData.php`.
- **Corollaires** : le back-office montre toujours la photo, puisque l'équipe n'est pas concernée.
- **Tranché par** : l'humain (demande dans le chat)

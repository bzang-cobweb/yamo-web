Remplacée en partie par : 2026-12-05-membre-coordonnees-lecture-seule.md
Remplace : 2026-12-05-membres-panneau.md
Remplace en partie : 2026-12-05-panneau-membre-hauteur.md (le panneau `partner.member`), 2026-11-27-partenaire-membre-panneau.md (la fiche faite dans l'app)

# `2026-12-05` — Le panneau d'un membre est un formulaire servi

- **Type** : décision
- **Question posée** : l'humain, dans le chat, le 2026-12-05 : « si je veux modifier le contenu du panel je dois changer
  l'app ? » ; réponse : oui, la mise en page était dans l'app ; proposition : un formulaire servi dans un panneau ;
  réponse : « Oui, transforme le panneau en formulaire servi ».
- **Ce qui est retenu** :
  - formulaire `partner.member` (`PartnerMemberForm`), l'enregistrement « 12.5 » (partenaire, compte) ; pour les comptes
    rattachés au partenaire (404 sinon) ; sans champ ni bouton d'envoi ; à la hauteur de son contenu ; son nom en titre ;
  - en tête (`Form::avatar()`, servi `avatar`) : sa photo ronde ou ses initiales, bordée de vert en ligne, son nom ;
  - actions sous le formulaire : « Téléphone » et « E-mail », masqués, qui ouvrent l'appel et l'e-mail (`tel:`,
    `mailto:`) ; pour un administrateur sur un autre compte : « Faire administrateur » ou « Retirer l'administrateur »
    (`PATCH members/{user}` avec `is_admin`, enregistré aussitôt, le formulaire rechargé) — un bouton à la place de
    l'interrupteur, un formulaire ne sachant pas enregistrer un interrupteur seul ; puis « Retirer du groupe », en rouge,
    après confirmation (`FormAction::confirm()`, `destructive()`), le panneau se ferme ;
  - ouvert depuis la liste des membres (panneau générique `form` : l'enregistrement est le lien du formulaire,
    `/profile/partner.member?record=12.5`, à la hauteur de son contenu) et depuis le panneau « Membres » du fil
    (`FormSheet`) ; fermé ou après un envoi, la liste ou le partenaire est relu ;
  - capacités génériques ajoutées : `Form::avatar()` ; `FormAction::confirm()` et `destructive()` ; une action `url` en
    `tel:` ou `mailto:` ouvre l'application du téléphone ; le panneau `form` des listes ;
  - retirés de l'app : la fiche d'un membre faite à la main (`MemberCard`, `PartnerMemberPanel`), le panneau
    `partner.member`, `partnerService.setAdmin` et `removeMember`.
- **Motif** : changer le contenu du panneau (une ligne, un libellé, l'ordre) sans nouvelle version de l'app.
- **Portée** : `packages/form` (`Form`, `FormAction`, `FormResource`), `PartnerMemberForm`, `PartnerMembersListing`,
  traductions, tests ; app : `DynamicForm` (`FormAvatarHeader`), `FormActions`, `ServedFormPanel`, `ActionPanel`,
  `PartnerMembers`, `PartnerService`, types, tests (même version que 2026-12-05-page-partenaire).
- **Corollaires** : ce qu'un formulaire ne sait pas dessiner demande encore l'app ; le téléphone et l'e-mail sont des
  lignes centrées (« Téléphone +23 ••• 03 ») et non plus libellé à gauche, valeur à droite.
- **Tranché par** : humain

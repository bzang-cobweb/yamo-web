# 2026-12-19 — La ville et le pays : un réglage du profil, jamais sous les avis

Tranché par : l'humain, chat du 2026-12-19 (« ces réglages doivent concerner le profil pas les avis », « on affiche
jamais la ville et le pays dans les avis », « la photo sur les avis suit la règle photo sur le profil »).

- Le réglage `review_location` (« lieu sous mes avis », non par défaut) devient `show_location` : « Afficher ma ville et
  mon pays », sur son profil, **activé par défaut**, dans « Visibilité du profil ». L'ancienne valeur enregistrée est
  ignorée (nouvelle clé).
- La page profil (`MemberProfile`) ne montre la ville et le pays que si le réglage est activé.
- Aucun avis ne montre plus la ville ni le pays (fiche d'une annonce, `author_location` toujours `null`, gardé pour
  l'app ; listes d'avis d'un profil). Remplace la partie « lieu sous les avis » de 2026-11-27-confidentialite et
  2026-11-30-avis-dans-visibilite.
- La photo d'une personne sous un avis suit déjà le réglage « Afficher ma photo de profil » (`publicAvatarUrl`) ; son
  aide le dit désormais.

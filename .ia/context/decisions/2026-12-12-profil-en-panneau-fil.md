# `2026-12-12` — Dans un fil, le profil d'un membre s'ouvre dans un panneau

Complète : 2026-12-12-profil-en-panneau.md

- **Type** : décision
- **Question posée** : « dans le fil ouvrir le profil (sans biens) dans un panel avec hauteur adaptée » (humain, chat du
  2026-12-12).
- **Décision** : dans un fil (la page d'une conversation), tout lien vers la page d'un membre — le nom d'un auteur, un
  nom dans un texte, le client ou l'hôte dans « Info », l'auteur d'une modification — ouvre sa page dans le même panneau
  que depuis la page d'une réservation : à la hauteur de son contenu, sans ses biens, titré « Profil » (le rôle n'y est
  pas connu).
- **Portée** : app (dépôt mobile) — `NotificationDetailScreen` (ses liens passent par `go`), `MemberSheet` (titre
  facultatif), tests. Rien côté serveur : les liens `/members/{id}` étaient déjà servis.
- **Tranché par** : humain.

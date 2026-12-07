<?php

namespace Modules\Notification\Contracts;

use Bza\Form\Support\Field;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Modules\Auth\Models\User;

/**
 * Des filtres de la liste des notifications, fournis par un autre module (décision
 * 2026-11-20-filtres-notifications) : le module Offer filtre par logement et par
 * statut du logement, et cherche dans le titre du logement. Le module Notification
 * ne connaît pas les offres.
 */
interface NotificationFilter
{
    /**
     * Les types de notification du module, pour le filtre « Type » : clé => son libellé et ses classes de notification,
     * les valeurs de la colonne `type` (« booking » => « Réservation », une classe par action, décisions
     * 2026-11-22-notification-par-action et 2026-11-24-notifications-types-reservation-partenaire).
     *
     * `subject` : ce que le type concerne, une clé de `subjects()` d'un module (« offer », « partner ») ; le filtre
     * « Concerne » vient avant « Type », qui ne propose que les types du sujet choisi (décision
     * 2026-12-06-filtre-offre-ou-partenaire). `threads` (facultatif) : des préfixes de fil dont les notifications entrent
     * aussi dans ce type, quelle que soit leur classe (« Abonnement » d'un partenaire : `subscription:partner:`).
     * `page_label` (facultatif) : le nom sous le titre de la page d'une notification, quand il diffère du libellé du filtre
     * (« Partenaire » pour « Validation ») ; `null` : aucun. `page_menu` (facultatif) : `false`, la page n'a pas de menu ⋮
     * (« Avis », décision 2026-12-07-avis-sans-sous-titre-ni-menu). `page_text` (facultatif) : `true`, sa page reprend le
     * texte de la carte dans un encadré (décision 2026-12-07-avis-texte-dans-le-detail).
     *
     * @return array<string, array{label: string, types: list<class-string>, subject?: string, threads?: list<string>, page_label?: string|null, page_menu?: bool, page_text?: bool}>
     */
    public function types(): array;

    /**
     * Les sujets du module pour le filtre « Concerne » : clé => libellé (« offer » => « Offre ») ; aucun par défaut
     * (décision 2026-12-06-filtre-offre-ou-partenaire).
     *
     * @return array<string, string>
     */
    public function subjects(): array;

    /**
     * Les statuts du module, pour le filtre « Statut » commun : valeur => son libellé et le type dont il dépend
     * (« booking », « partner ») ; l'app ne propose que ceux du type choisi (décision
     * 2026-11-24-notifications-types-groupes-statut). Une valeur est unique entre les modules ; `apply()` lit
     * `filter[status]` et ignore une valeur qui n'est pas la sienne.
     *
     * @return array<string, array{label: string, parent: string}>
     */
    public function statuses(): array;

    /**
     * La pastille d'une notification du module (« Acceptée », ton `success`), lue à
     * l'affichage ; `null` pour une notification qui n'est pas la sienne.
     *
     * @return array{label: string, tone: string}|null
     */
    public function tag(DatabaseNotification $notification): ?array;

    /**
     * Le libellé d'une étape du fil d'une notification du module (« Demande acceptée »),
     * dans la langue courante, pour le lecteur `$reader` ; `null` pour une notification qui n'est pas la sienne
     * (décision 2026-11-20-suivi-demande).
     */
    public function step(DatabaseNotification $notification, User $reader): ?string;

    /**
     * Le titre d'une notification du module, dans la langue du lecteur `$reader`, calculé à l'affichage (« Demande de
     * séjour acceptée », « Demande de visite envoyée » pour sa propre demande, décisions 2026-11-22-notification-par-action
     * et 2026-11-26-titre-calcule) ; `null` : le titre enregistré à l'envoi.
     */
    public function title(DatabaseNotification $notification, User $reader): ?string;

    /**
     * Les données d'une notification du module rédigées pour `$reader`, qui ne l'a pas reçue : sa propre action
     * (« Vous avez accepté… »), ou une notification du fil d'un de ses groupes ; dans la langue courante (décision
     * 2026-11-24-notifications-fil-de-groupe). `null` : ses données telles quelles (une notification qui n'est pas la
     * sienne, ou dont le sujet n'existe plus).
     *
     * @return array<string, mixed>|null
     */
    public function forReader(DatabaseNotification $notification, User $reader): ?array;

    /**
     * Charge en une fois ce que ces notifications demanderont (une page de la liste) ;
     * `tag()` et les autres n'ont plus à relire, notification par notification (décision
     * 2026-11-20-cache-fil).
     *
     * @param  list<DatabaseNotification>  $notifications
     */
    public function prepare(array $notifications): void;

    /**
     * Les champs du filtre, pour le compte `$user`, selon les filtres déjà choisis `$filters` (un filtre caché qui
     * restreint la vue, `my_offers` : décision 2026-12-02-notifications-espace-proprietaire).
     *
     * @param  array<string, mixed>  $filters
     * @return list<Field>
     */
    public function fields(User $user, array $filters = []): array;

    /**
     * Les types du module (clés de `types()`) auxquels les filtres choisis restreignent la vue, quand l'un de ses filtres
     * cachés la restreint (« mes offres » : demandes et messages) ; `null` sinon. Les autres modules ne proposent alors
     * plus leurs types ni leurs statuts (décision 2026-12-02-notifications-espace-proprietaire).
     *
     * @param  array<string, mixed>  $filters
     * @return list<string>|null
     */
    public function scope(array $filters): ?array;

    /**
     * Le type (clé de `types()`) que fixe l'écran qui ouvre la liste (la page d'une offre : « Réservations »,
     * « Messages », « Abonnement »), ou `null`. Fixé, « Type » est servi caché : il ne s'affiche pas, ne compte pas dans le
     * badge et reste après « Effacer » (décision 2026-12-05-notifications-offre-trois-liens).
     *
     * @param  array<string, mixed>  $filters
     */
    public function fixedType(array $filters): ?string;

    /**
     * Le titre de l'écran de la liste quand l'écran qui l'ouvre la restreint (la page d'une offre : « Réservations »,
     * « Messages »), ou `null` : l'app garde le sien (décision 2026-12-05-titre-liste-notifications-servi).
     *
     * @param  array<string, mixed>  $filters
     */
    public function pageTitle(array $filters): ?string;

    /**
     * Le nombre de cartes rédigé pour cet écran (« 3 réservations », « 2 messages »), ou `null` : « 3 notifications »
     * (décision 2026-12-05-nombre-reservations-messages).
     *
     * @param  array<string, mixed>  $filters
     */
    public function pageCount(array $filters, int $total): ?string;

    /**
     * Restreint `$query` aux valeurs choisies (`filter[nom]`).
     *
     * @param  Builder<DatabaseNotification>  $query
     * @param  array<string, mixed>  $filters
     */
    public function apply(Builder $query, array $filters, User $user): void;

    /**
     * Élargit la recherche (`search`) : ajoute ses propres correspondances, en `orWhere`,
     * au groupe de la recherche (le titre du logement, pour le module Offer).
     *
     * @param  Builder<DatabaseNotification>  $query
     */
    public function orSearch(Builder $query, string $term): void;
}

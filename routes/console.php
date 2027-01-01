<?php

use Bza\Form\Models\FormUpload;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Modules\Offer\Console\CompleteBookingsCommand;
use Modules\Offer\Console\ExpireBookingsCommand;
use Modules\Offer\Console\InviteReviewsCommand;
use Modules\Offer\Console\PurgeDeletedOffersCommand;
use Modules\Offer\Console\RefreshReviewSummariesCommand;
use Modules\Offer\Console\RemindAnswersCommand;
use Modules\Offer\Console\RemindBookingsCommand;
use Modules\Offer\Console\RemindReviewsCommand;
use Modules\Partner\Console\PurgeExpiredInvitationsCommand;
use Modules\Subscription\Console\RemindPacksCommand;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Fichiers envoyés pour un formulaire et jamais utilisés : supprimés après 24 h
// (décision 2026-11-19-contrat-champ-upload-photos).
Schedule::command('model:prune', ['--model' => [FormUpload::class]])->hourly();

// Chaque nuit, les invitations de partenaire expirées sont supprimées (décision 2026-12-14-purge-invitations).
Schedule::command(PurgeExpiredInvitationsCommand::class)->dailyAt('00:20');

// Un rappel du matin passe chaque heure et ne traite que les pays où il est 10 h ; ce qui suit minuit, pareil (contrat
// 2027-01-01-le-jour-du-pays).

// Chaque heure, les demandes acceptées dont le dernier jour est passé deviennent « Terminée »
// (décision 2026-11-22-statut-termine-enregistre).
Schedule::command(CompleteBookingsCommand::class)->hourlyAt(5);

// Chaque heure, les demandes restées en attente après leur date deviennent « Expirée »
// (décisions 2026-11-22-statut-expire-enregistre et 2026-12-19-expiration-a-la-date-seule).
Schedule::command(ExpireBookingsCommand::class)->hourlyAt(5);

// Chaque heure, le rappel à l'annonceur d'une réservation sans réponse depuis 72 heures, réglable (décision
// 2026-12-23-rappel-sans-reponse-72-heures).
Schedule::command(RemindAnswersCommand::class)->hourlyAt(10);

// Chaque matin, l'invitation à donner son avis après un séjour ou une visite terminé
// (décision 2026-11-22-invitation-avis).
Schedule::command(InviteReviewsCommand::class, ['--hour' => 10])->hourly();

// Chaque matin, le rappel trois jours avant la date limite des avis (contrat 2026-12-25-moderation-et-delai-des-avis).
Schedule::command(RemindReviewsCommand::class, ['--hour' => 10])->hourly();

// Chaque matin, le rappel de la veille d'un séjour ou d'une visite accepté, au membre et à l'hôte
// (décision 2026-12-02-rappel-la-veille).
Schedule::command(RemindBookingsCommand::class, ['--hour' => 10])->hourly();

// Chaque matin, les packs bientôt terminés ou à leur dernier jour, et la relance d'un premier achat impayé (contrat
// 2026-12-22-rappels-de-fin-de-pack).
Schedule::command(RemindPacksCommand::class, ['--hour' => 10])->hourly();

// La note des offres dont un avis vient d'être publié par le délai (décision 2026-12-08-avis-publie-apres-le-proprietaire), et le score de
// celles qui ne sont plus nouvelles (contrat 2026-12-26-ordre-des-annonces-par-note).
Schedule::command(RefreshReviewSummariesCommand::class, ['--hour' => 0])->hourlyAt(15);

// Chaque nuit, les annonces supprimées depuis plus que le délai réglé sont effacées pour de bon (contrat
// 2026-12-23-supprimer-ou-archiver-une-annonce).
Schedule::command(PurgeDeletedOffersCommand::class)->dailyAt('00:30');

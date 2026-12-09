<?php

namespace Modules\Notification\Concerns;

/**
 * Une alerte (e-mail, SMS, plus tard push) : un essai et trois relances espacées de 1, 5 et 15 minutes, quel que soit
 * le `--tries` du worker (décision 2026-12-09-alerte-message-relances) ; au-delà, `failed_jobs`. Chaque canal est une
 * tâche à part.
 */
trait RetriesDelivery
{
    public int $tries = 4;

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300, 900];
    }
}

<?php

namespace Modules\Offer\Support;

use Illuminate\Http\Response;

/**
 * Un fichier iCalendar (RFC 5545) : l'enveloppe, les lignes pliées à 75 octets et les valeurs échappées. Pour le
 * calendrier d'une réservation (décision 2026-12-10-calendrier-et-recu) et celui d'une offre (décision
 * 2026-12-11-exporter-le-calendrier).
 */
final class Ics
{
    /**
     * @param  list<list<string|null>>  $events  les lignes de chaque `VEVENT`, sans `BEGIN` ni `END` ; une ligne nulle est omise
     */
    public static function response(string $calendar, string $locale, array $events, string $filename): Response
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.self::escape((string) config('app.name')).'//'.$calendar.'//'.strtoupper($locale),
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
        ];
        foreach ($events as $event) {
            $lines = [...$lines, 'BEGIN:VEVENT', ...array_filter($event, fn (?string $line): bool => $line !== null), 'END:VEVENT'];
        }
        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", array_map(self::fold(...), $lines))."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    /** L'horodatage d'un événement, en UTC. */
    public static function stamp(): string
    {
        return 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z');
    }

    /** Une ligne pliée à 75 octets, sans couper un caractère (RFC 5545, 3.1). */
    public static function fold(string $line): string
    {
        $parts = [];
        while (strlen($line) > 75) {
            $cut = mb_strcut($line, 0, count($parts) === 0 ? 75 : 74, 'UTF-8');
            $parts[] = $cut;
            $line = substr($line, strlen($cut));
        }
        $parts[] = $line;

        return implode("\r\n ", $parts);
    }

    /** Les caractères réservés d'une valeur iCalendar (RFC 5545, 3.3.11). */
    public static function escape(string $value): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $value);
    }
}

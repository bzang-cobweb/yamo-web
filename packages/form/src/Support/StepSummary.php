<?php

namespace Bza\Form\Support;

/**
 * What the server works out from a valid step (a total from two dates), read at the top of the next one: a text, then
 * lines « label … value », already written in the member's language. The app shows them, it computes nothing (contract
 * 2026-12-28-total-avant-envoi).
 */
final class StepSummary
{
    /** @var list<array{label: string, value: string, strong: bool}> */
    private array $lines = [];

    private function __construct(private readonly ?string $text) {}

    public static function make(?string $text = null): self
    {
        return new self($text);
    }

    /** `$strong`: in bold (the total). */
    public function line(string $label, string $value, bool $strong = false): self
    {
        $this->lines[] = ['label' => $label, 'value' => $value, 'strong' => $strong];

        return $this;
    }

    /**
     * @return array{text: string|null, lines: list<array{label: string, value: string, strong: bool}>}
     */
    public function toArray(): array
    {
        return ['text' => $this->text, 'lines' => $this->lines];
    }
}

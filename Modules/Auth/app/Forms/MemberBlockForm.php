<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\User;

/**
 * « Bloquer » ou « Débloquer » un membre, depuis sa page ou son panneau, dans un panneau de confirmation (contrat
 * 2026-12-20-bloquer-un-membre) : `?record={membre}` ; ce que fait le blocage, puis le bouton. Pas soi-même : 404.
 */
final class MemberBlockForm extends Form
{
    private ?User $member = null;

    /** Ce compte a-t-il déjà bloqué ce membre ? Alors : « Débloquer ». */
    private bool $blocked = false;

    public static function name(): string
    {
        return 'member.block';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $member = User::query()->find((int) $key) ?? abort(404);
        abort_if($this->user !== null && $member->is($this->user), 404);
        $this->member = $member;
        $this->blocked = $this->user !== null && MemberBlock::has((int) $this->user->getAuthIdentifier(), (int) $member->getKey());

        return $this;
    }

    public function fields(): array
    {
        return [];
    }

    /** « Bloquer » ou « Débloquer » dans la barre du panneau, le nom du membre dessous, comme « Signaler ». */
    public function navigationTitle(): string
    {
        return (string) __($this->blocked ? 'auth::block.unblock' : 'auth::block.block');
    }

    public function navigationSubtitle(): ?string
    {
        return $this->member === null ? null : (string) $this->member->display_name;
    }

    public function description(): ?string
    {
        return (string) __($this->blocked ? 'auth::block.unblock_description' : 'auth::block.block_description');
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __($this->blocked ? 'auth::block.unblock' : 'auth::block.block');
    }

    public function submission(): ?Submission
    {
        if ($this->member === null) {
            return null;
        }

        return Submission::toRoute(
            $this->blocked ? 'api.v1.members.unblock' : 'api.v1.members.block',
            SuccessAction::CLOSE,
            (string) __($this->blocked ? 'auth::block.unblocked' : 'auth::block.blocked'),
            parameters: ['member' => $this->member->getKey()],
        );
    }
}

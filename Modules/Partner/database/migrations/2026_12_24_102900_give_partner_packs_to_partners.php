<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Les packs d'un partenaire sont à lui (décision 2026-12-22-abonnement-au-partenaire) : plus de compte détenteur, dont
 * l'effacement emportait le pack ; dates et achats inchangés. Les comptes partis, retirés ou plus administrateurs sortent des
 * fils auxquels ils n'ont plus droit ; l'équipe et les messages restent. Le fil « En vedette » devient un fil de groupe,
 * comme celui de l'abonnement.
 */
return new class extends Migration
{
    /** Le type de pack et sa colonne sur `partners`. */
    private const PACKS = ['partner' => 'subscription_pack_id', 'partner_featured' => 'featured_pack_id'];

    public function up(): void
    {
        DB::table('subscription_packs')->whereIn('type', array_keys(self::PACKS))->update(['user_id' => null]);

        $threads = DB::table('conversations')->where('subject_type', 'partner')->where('topic', 'validation')->get(['id', 'subject_id']);
        foreach ($threads as $thread) {
            $this->close((int) $thread->id, fn (Builder $member) => $member->where('partner_id', $thread->subject_id));
        }
        foreach (self::PACKS as $column) {
            $packs = DB::table('conversations')->join('partners', 'partners.'.$column, '=', 'conversations.subject_id')
                ->where('conversations.subject_type', 'pack')->where('conversations.topic', 'subscription')
                ->get(['conversations.id', 'partners.id as partner_id']);
            foreach ($packs as $thread) {
                $this->close((int) $thread->id, fn (Builder $member) => $member->where('partner_id', $thread->partner_id)->where('is_admin', true));
            }
            DB::table('conversations')->whereIn('id', $packs->pluck('id'))->update(['is_group' => true]);
        }
    }

    /** Un détenteur de nouveau : le dernier acheteur encore administrateur, sinon le premier administrateur. Les fils restent. */
    public function down(): void
    {
        foreach (self::PACKS as $column) {
            foreach (DB::table('partners')->whereNotNull($column)->get(['id', $column]) as $partner) {
                $admins = DB::table('partner_users')->where('partner_id', $partner->id)->where('is_admin', true)->orderBy('created_at')->orderBy('id')->pluck('user_id');
                $buyer = DB::table('user_subscriptions')->where('subscription_pack_id', $partner->{$column})->whereIn('user_id', $admins)->orderByDesc('id')->value('user_id');
                DB::table('subscription_packs')->where('id', $partner->{$column})->update(['user_id' => $buyer ?? $admins->first()]);
            }
        }
    }

    /** Sort du fil `$thread` ses participants, sauf l'équipe, qui ne sont pas parmi les comptes `$allowed` du partenaire. */
    private function close(int $thread, Closure $allowed): void
    {
        DB::table('conversation_participants')->where('conversation_id', $thread)->where('role', '!=', 'team')
            ->whereNotIn('user_id', DB::table('partner_users')->select('user_id')->where($allowed))->delete();
    }
};

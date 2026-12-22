<?php

namespace Modules\Auth\Services;

use Bza\Form\Models\FormUpload;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Auth\Contracts\EmptiesAccount;
use Modules\Auth\Models\AccountDeletionReason;
use Modules\Auth\Models\EmergencyContact;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\User;
use Modules\Auth\Models\UserAddress;
use Modules\Auth\Models\UserPhone;
use Modules\Auth\Models\VerificationCode;

/**
 * Les données personnelles du compte lui-même. Restent son nom d'utilisateur, son pays, sa langue, ses rôles et la preuve de
 * son accord aux conditions ; la table `addresses`, partagée, n'est pas touchée.
 */
final class AccountDataEmptier implements EmptiesAccount
{
    public function emptyAccount(User $user): void
    {
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->getKey())->delete();
        if ($user->email !== null) {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        }
        foreach ([UserPhone::class, EmergencyContact::class, VerificationCode::class] as $model) {
            $model::query()->where('user_id', $user->getKey())->delete();
        }
        // Ses adresses restent les siennes, sans destinataire ni indications (demande de l'humain, 2026-12-22).
        UserAddress::query()->where('user_id', $user->getKey())->update(['gender' => null, 'first_name' => '', 'last_name' => '', 'indication' => null]);
        // Ceux qu'il a bloqués ; qui l'a bloqué garde son choix.
        MemberBlock::query()->where('blocker_id', $user->getKey())->delete();

        // Sa raison de partir reste à l'équipe, sans nom.
        AccountDeletionReason::query()->where('user_id', $user->getKey())->update(['user_id' => null]);

        $user->forceFill([
            // La base refuse l'absence de prénom et de nom : un texte vide.
            'first_name' => '',
            'last_name' => '',
            ...array_fill_keys([
                'gender', 'birth_date', 'region_id', 'description',
                'email', 'email_verified_at', 'phone', 'phone_country_id', 'phone_verified_at',
                'password', 'remember_token', 'last_seen_at',
                'identified_at', 'identity_consented_at', 'identity_country_id', 'identity_document_type',
                'notification_settings', 'privacy_settings',
            ], null),
        ])->saveQuietly();
    }

    public function deleteFiles(User $user): void
    {
        // Sa photo et ses pièces d'identité, archivées comprises.
        $user->media()->get()->each->delete();
        FormUpload::query()->where('user_id', $user->getKey())->get()->each(function (FormUpload $upload): void {
            Storage::disk(FormUpload::DISK)->delete($upload->path);
            $upload->delete();
        });
    }
}

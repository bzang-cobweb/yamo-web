<?php

namespace Modules\Partner\Tests\Feature\Filament;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Filament\Resources\PartnerResource;
use Modules\Partner\Filament\Resources\PartnerResource\Pages\CreatePartner;
use Modules\Partner\Filament\Resources\PartnerResource\Pages\EditPartner;
use Modules\Partner\Filament\Resources\PartnerResource\Pages\ListPartners;
use Modules\Partner\Filament\Resources\PartnerResource\RelationManagers\UsersRelationManager;
use Modules\Partner\Models\Partner;
use Modules\Partner\Notifications\PartnerPublished;

/**
 * Les partenaires au back-office (décision 2026-11-23-module-partenaires).
 */
class PartnerResourceTest extends AuthFilamentTestCase
{
    public function test_partners_are_listed_created_and_edited_with_texts_per_language(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS, PermissionEnum::CREATE_PARTNERS, PermissionEnum::UPDATE_PARTNERS, PermissionEnum::DELETE_PARTNERS);
        $country = Country::factory()->create();
        $existing = Partner::factory()->for($country)->create(['views_count' => 120, 'clicks_count' => 7]);

        Livewire::test(ListPartners::class)->assertCanSeeTableRecords([$existing]);

        Livewire::test(CreatePartner::class)
            ->fillForm([
                'name' => ['fr' => 'Assurances du Littoral', 'en' => 'Littoral Insurance'],
                'country_id' => $country->getKey(),
                'description' => ['fr' => 'Assurance habitation.', 'en' => 'Home insurance.'],
                'website' => ['fr' => 'https://littoral.test/fr', 'en' => 'https://littoral.test/en'],
                'cta_label' => ['fr' => 'Être rappelé', 'en' => 'Call me back'],
                'status' => PartnerStatusEnum::PUBLISHED->value,
                'expires_at' => now()->addMonth()->toDateTimeString(),
                'contact_email' => 'pub@littoral.test',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $partner = Partner::query()->where('name->fr', 'Assurances du Littoral')->sole();
        $this->assertSame('Littoral Insurance', $partner->getTranslation('name', 'en'));
        $this->assertSame('https://littoral.test/en', $partner->getTranslation('website', 'en'));
        $this->assertSame('Être rappelé', $partner->getTranslation('cta_label', 'fr'));
        $this->assertSame(PartnerStatusEnum::PUBLISHED, $partner->status);
        // Rangé à la fin (décision 2026-11-23-partenaires-triables).
        $this->assertSame($existing->position + 1, $partner->position);

        // Le nom, obligatoire dans la langue par défaut.
        Livewire::test(CreatePartner::class)
            ->fillForm(['name' => ['en' => 'Only English'], 'country_id' => $country->getKey()])
            ->call('create')
            ->assertHasFormErrors(['name.fr' => 'required', 'description.fr' => 'required']);
        // Le nom : 30 caractères au plus, le slogan : 50, comme dans l'app (décisions 2026-12-20-nom-partenaire-30 et
        // 2026-11-24-partenaire-nom-slogan-50).
        Livewire::test(CreatePartner::class)
            ->fillForm(['name' => ['fr' => str_repeat('n', 31)], 'slogan' => ['fr' => str_repeat('s', 51)], 'description' => ['fr' => 'Texte.'], 'country_id' => $country->getKey()])
            ->call('create')
            ->assertHasFormErrors(['name.fr' => 'max', 'slogan.fr' => 'max']);

        // Les compteurs se lisent, ils ne s'écrivent pas.
        Livewire::test(EditPartner::class, ['record' => $existing->getKey()])
            ->assertFormSet(['views_count' => 120, 'clicks_count' => 7])
            ->fillForm(['name' => ['fr' => 'Nouveau nom'], 'views_count' => 0])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(['Nouveau nom', 120], [$existing->fresh()->getTranslation('name', 'fr'), $existing->fresh()->views_count]);
        // Recherché dans toutes ses langues.
        Livewire::test(ListPartners::class)->searchTable('Littoral Insurance')->assertCanSeeTableRecords([$partner])->assertCanNotSeeTableRecords([$existing]);
        Livewire::test(ListPartners::class)->searchTable('être rappelé')->assertCanNotSeeTableRecords([$partner]);
        Livewire::test(ListPartners::class)->searchTable('assurances du')->assertCanSeeTableRecords([$partner])->assertCanNotSeeTableRecords([$existing]);
    }

    public function test_partners_are_sorted_by_drag_and_drop(): void
    {
        // Décision 2026-11-23-partenaires-triables.
        $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS, PermissionEnum::UPDATE_PARTNERS);
        $country = Country::factory()->create();
        [$a, $b, $c] = Partner::factory()->count(3)->for($country)->sequence(['position' => 1], ['position' => 2], ['position' => 3])->create()->all();

        Livewire::test(ListPartners::class)
            ->assertCanSeeTableRecords([$a, $b, $c], inOrder: true)
            ->call('reorderTable', [(string) $c->getKey(), (string) $a->getKey(), (string) $b->getKey()]);

        $this->assertSame([1, 2, 3], [$c->fresh()->position, $a->fresh()->position, $b->fresh()->position]);
    }

    public function test_partners_are_filtered_by_country(): void
    {
        // Décision 2026-12-16-partenaires-filtre-pays.
        $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS);
        [$cameroon, $senegal] = Country::factory()->count(2)->create()->all();
        $douala = Partner::factory()->for($cameroon)->create();
        $dakar = Partner::factory()->for($senegal)->create();

        Livewire::test(ListPartners::class)
            ->filterTable('country_id', $cameroon->getKey())
            ->assertCanSeeTableRecords([$douala])
            ->assertCanNotSeeTableRecords([$dakar]);
    }

    public function test_accounts_are_attached_made_admin_and_detached(): void
    {
        // Décision 2026-11-24-partenaires-par-les-membres.
        $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS, PermissionEnum::UPDATE_PARTNERS);
        $country = Country::factory()->create();
        $partner = Partner::factory()->for($country)->create();
        $member = User::factory()->create();
        $other = User::factory()->create();
        $partner->users()->attach($other->getKey());

        $this->assertSame('Administrateurs (1)', UsersRelationManager::getTitle($partner, EditPartner::class));
        $manager = fn () => Livewire::test(UsersRelationManager::class, ['ownerRecord' => $partner, 'pageClass' => EditPartner::class]);

        $manager()->assertCanSeeTableRecords([$other])
            ->callTableAction('attach', data: ['recordId' => $member->getKey(), 'is_admin' => true])
            ->assertHasNoTableActionErrors();
        $this->assertTrue($partner->hasAdmin($member->getKey()));

        $manager()->callTableAction('toggleAdmin', $other);
        $this->assertTrue($partner->hasAdmin($other->getKey()));

        $manager()->callTableAction('detach', $member);
        $this->assertFalse($partner->isAdministeredBy($member->getKey()));

        // Le filtre des partenaires proposés depuis l'app.
        $alone = Partner::factory()->for($country)->create();
        Livewire::test(ListPartners::class)->filterTable('proposed', true)->assertCanSeeTableRecords([$partner])->assertCanNotSeeTableRecords([$alone]);
    }

    public function test_a_partner_always_keeps_an_admin_in_the_back_office(): void
    {
        // Décision 2026-12-13-partenaire-toujours-un-administrateur.
        $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS, PermissionEnum::UPDATE_PARTNERS);
        $partner = Partner::factory()->for(Country::factory()->create())->create();
        $first = User::factory()->create();
        $second = User::factory()->create();
        $manager = fn () => Livewire::test(UsersRelationManager::class, ['ownerRecord' => $partner, 'pageClass' => EditPartner::class]);

        // Sans administrateur, le premier rattaché le devient, même sans cocher la case ; le suivant non.
        $manager()->callTableAction('attach', data: ['recordId' => $first->getKey(), 'is_admin' => false])->assertHasNoTableActionErrors();
        $this->assertTrue($partner->hasAdmin($first->getKey()));
        $manager()->callTableAction('attach', data: ['recordId' => $second->getKey(), 'is_admin' => false])->assertHasNoTableActionErrors();
        $this->assertFalse($partner->hasAdmin($second->getKey()));

        // Le dernier administrateur ne perd ni son rôle ni son rattachement.
        $manager()->assertTableActionHidden('toggleAdmin', $first)->assertTableActionHidden('detach', $first)
            ->assertTableActionVisible('toggleAdmin', $second)->assertTableActionVisible('detach', $second);

        // Un second administrateur : le premier peut alors perdre son rôle.
        $manager()->callTableAction('toggleAdmin', $second);
        $manager()->assertTableActionVisible('toggleAdmin', $first)->callTableAction('toggleAdmin', $first);
        $this->assertSame([false, true], [$partner->hasAdmin($first->getKey()), $partner->hasAdmin($second->getKey())]);
    }

    public function test_the_phone_takes_the_partner_country_dial_code(): void
    {
        // Décision 2026-11-24-partenaire-telephone-pays.
        $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS, PermissionEnum::UPDATE_PARTNERS);
        $cameroon = Country::factory()->create(['code' => 'CM', 'dial_code' => '+237']);
        $partner = Partner::factory()->for($cameroon)->create(['contact_phone' => '+237670000005']);

        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->assertFormSet(['contact_phone' => '6 70 00 00 05'])
            ->fillForm(['contact_phone' => '6 99 98 06 23'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('+237699980623', $partner->fresh()->contact_phone);

        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->fillForm(['contact_phone' => '12'])
            ->call('save')
            ->assertHasFormErrors(['contact_phone']);
    }

    public function test_a_logo_sent_from_the_back_office_is_optimised_like_from_the_app(): void
    {
        // Décision 2026-11-24-partenaire-logo-optimise : WebP, 512 px au plus, proportions gardées, pas d'original.
        Storage::fake('public');
        $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS, PermissionEnum::UPDATE_PARTNERS);
        $partner = Partner::factory()->for(Country::factory()->create())->create();

        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->fillForm(['logo' => UploadedFile::fake()->image('logo.png', 2000, 600)])
            ->call('save')
            ->assertHasNoFormErrors();

        $media = $partner->fresh()->getFirstMedia(Partner::LOGO);
        $this->assertNotNull($media);
        $this->assertSame('image/webp', $media->mime_type);
        [$width, $height] = getimagesize(Storage::disk('public')->path($media->getPathRelativeToRoot()));
        // La plus grande conversion (`list`, 720 px) : 2000 × 600 devient 720 × 216 (décision 2026-11-24-partenaire-logo-sans-original).
        $this->assertSame([720, 216], [$width, $height]);
        // L'original n'est pas gardé : un seul fichier dans le dossier du logo.
        $this->assertCount(1, Storage::disk('public')->files(dirname($media->getPathRelativeToRoot())));
        $this->assertSame($partner->fresh()->logoUrl(), $media->getUrl());

        // Les réglages viennent de la configuration (`PARTNER_LOGO_*`, décision 2026-11-24-partenaire-logo-config) : la
        // plus grande conversion fixe la taille enregistrée.
        config(['partner.logo.conversions' => ['home' => 200, 'list' => 256, 'detail' => 250]]);
        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->fillForm(['logo' => UploadedFile::fake()->image('logo.png', 2000, 600)])
            ->call('save')
            ->assertHasNoFormErrors();
        $media = $partner->fresh()->getFirstMedia(Partner::LOGO);
        $this->assertSame(256, getimagesize(Storage::disk('public')->path($media->getPathRelativeToRoot()))[0]);

        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->fillForm(['logo' => UploadedFile::fake()->create('plaquette.pdf', 100, 'application/pdf')])
            ->call('save')
            ->assertHasFormErrors(['logo']);
    }

    public function test_the_back_office_refuses_a_logo_smaller_than_the_largest_conversion(): void
    {
        // Décision 2026-11-24-logo-taille-minimale.
        Storage::fake('public');
        $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS, PermissionEnum::UPDATE_PARTNERS);
        $partner = Partner::factory()->for(Country::factory()->create())->create();

        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->fillForm(['logo' => UploadedFile::fake()->image('logo.png', 500, 500)])
            ->call('save')
            ->assertHasFormErrors(['logo']);

        $this->assertNull($partner->fresh()->getFirstMedia(Partner::LOGO));
    }

    public function test_the_team_validates_a_pending_partner_and_the_author_is_notified(): void
    {
        // Décisions 2026-11-24-partenaires-validation-back-office et 2026-11-24-notifications-fil-de-groupe.
        $team = $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS, PermissionEnum::UPDATE_PARTNERS);
        $pending = Partner::factory()->for(Country::factory()->create())->create(['status' => PartnerStatusEnum::PENDING]);
        $published = Partner::factory()->for($pending->country)->create(['status' => PartnerStatusEnum::PUBLISHED]);
        $member = User::factory()->create(['locale' => 'fr']);
        $pending->users()->attach($member->getKey(), ['is_admin' => true]);
        // Sa demande depuis l'app, dans la conversation de validation du partenaire (chantier 2026-12-08-conversations).
        $validation = app(ConversationService::class)->for($pending, Conversation::TOPIC_VALIDATION);
        app(MessageService::class)->record($validation, $member, 'submitted_created', null, null, [$team]);
        Notification::fake();

        Livewire::test(ListPartners::class)
            ->assertTableActionVisible('validate', $pending)
            ->assertTableActionHidden('validate', $published)
            ->callTableAction('validate', $pending);

        $this->assertSame(PartnerStatusEnum::PUBLISHED, $pending->fresh()->status);
        // Prévenu par ses canaux, l'étape « accepté » non lue dans sa conversation (décision 2026-12-09-contrat-sans-notifications).
        Notification::assertSentTo($member, PartnerPublished::class);
        $this->assertSame(['submitted_created', PartnerStatusEnum::PUBLISHED->value], $validation->messages()->pluck('event')->all());
        $this->assertSame(1, (int) $validation->participants()->newPivotQuery()->where('user_id', $member->getKey())->value('unread_count'));

        // Sur la page du partenaire aussi.
        $other = Partner::factory()->for($pending->country)->create(['status' => PartnerStatusEnum::PENDING]);
        Livewire::test(EditPartner::class, ['record' => $other->getKey()])->callAction('validate');
        $this->assertSame(PartnerStatusEnum::PUBLISHED, $other->fresh()->status);
    }

    public function test_without_the_right_to_edit_there_is_no_validate(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS);
        $pending = Partner::factory()->for(Country::factory()->create())->create(['status' => PartnerStatusEnum::PENDING]);

        Livewire::test(ListPartners::class)->assertTableActionHidden('validate', $pending);
    }

    public function test_hidden_without_the_permission(): void
    {
        $this->actingAsUserWith();

        $this->get(PartnerResource::getUrl('index'))->assertForbidden();
    }
}

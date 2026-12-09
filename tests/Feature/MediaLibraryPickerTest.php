<?php

namespace Tests\Feature;

use Bza\MediaManager\Filament\Forms\LibraryBrowser;
use Bza\MediaManager\Filament\Forms\PickFromLibrary;
use Bza\MediaManager\Grantee;
use Bza\MediaManager\Grants;
use Bza\MediaManager\MediaLibrary;
use Bza\MediaManager\Models\MediaFolder;
use Bza\MediaManager\Target;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Location\Models\Country;
use Modules\Partner\Filament\Resources\PartnerResource\Pages\EditPartner;
use Modules\Partner\Models\Partner;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * « Choisir dans la bibliothèque » à côté des champs de fichier du back-office
 * (PickFromLibrary) : le fichier choisi entre dans le champ comme un
 * téléversement, avec ses règles et son enregistrement (ici, le logo d'un
 * partenaire optimisé en WebP) ; l'original reste dans la bibliothèque.
 */
class MediaLibraryPickerTest extends AuthFilamentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        config(['media-library.disk_name' => 'public']);
    }

    private function libraryFile(MediaFolder $folder, UploadedFile $file): Media
    {
        return app(MediaLibrary::class)->upload($folder, $file->getRealPath(), $file->getClientOriginalName());
    }

    private function pick(): TestAction
    {
        return TestAction::make('pickFromLibrary')->schemaComponent('logo', schema: 'form');
    }

    public function test_a_library_image_becomes_the_partner_logo(): void
    {
        $this->actingAsSuperAdmin();
        $partner = Partner::factory()->for(Country::factory()->create())->create();
        $folder = app(MediaLibrary::class)->createFolder(null, 'Logos');
        $image = $this->libraryFile($folder, UploadedFile::fake()->image('acme.png', 2000, 600));

        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->callAction($this->pick(), ['media' => [$image->id]])
            ->assertHasNoActionErrors()
            ->call('save')
            ->assertHasNoFormErrors();

        // Saved the way the field saves an upload: WebP, at most the largest conversion.
        $logo = $partner->fresh()->getFirstMedia(Partner::LOGO);
        $this->assertNotNull($logo);
        $this->assertSame('image/webp', $logo->mime_type);
        $this->assertSame([720, 216], array_slice(getimagesize(Storage::disk('public')->path($logo->getPathRelativeToRoot())), 0, 2));

        // The library keeps its file.
        $this->assertModelExists($image);
        $this->assertSame(['acme.png'], app(MediaLibrary::class)->files($folder)->pluck('file_name')->all());
    }

    public function test_only_files_the_field_accepts_are_offered(): void
    {
        $this->actingAsSuperAdmin();
        $partner = Partner::factory()->for(Country::factory()->create())->create();
        $folder = app(MediaLibrary::class)->createFolder(null, 'Docs');
        $pdf = $this->libraryFile($folder, UploadedFile::fake()->create('brochure.pdf', 20, 'application/pdf'));

        // The PDF is not offered to an image field.
        $this->assertSame([], LibraryBrowser::make('logo')->acceptedTypes(['image/*'])->getLibrary()['files']);

        $this->libraryFile($folder, UploadedFile::fake()->image('acme.png', 800, 600));

        // A PDF is not among the choices: sent anyway, it is refused and nothing enters the field.
        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->assertActionVisible($this->pick())
            ->callAction($this->pick(), ['media' => [$pdf->id]])
            ->assertNotified(__('media-manager::media-manager.errors.forbidden'))
            ->call('save');

        $this->assertNull($partner->fresh()->getFirstMedia(Partner::LOGO));
    }

    public function test_the_library_follows_the_rights_of_its_folders(): void
    {
        $user = $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS, PermissionEnum::UPDATE_PARTNERS);
        $partner = Partner::factory()->for(Country::factory()->create())->create();
        $folder = app(MediaLibrary::class)->createFolder(null, 'Logos');
        $this->libraryFile($folder, UploadedFile::fake()->image('acme.png', 800, 600));

        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->assertDontSee(__('media-manager::media-manager.pick.label'));

        // Viewing is not enough: the file is copied, so downloading is needed too.
        app(Grants::class)->replace(Target::folder($folder), [['grantee' => Grantee::of($user), 'abilities' => ['view' => true]]]);
        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->assertDontSee(__('media-manager::media-manager.pick.label'));

        app(Grants::class)->replace(Target::folder($folder), [['grantee' => Grantee::of($user), 'abilities' => ['view' => true, 'download' => true]]]);
        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->assertSee(__('media-manager::media-manager.pick.label'));
    }

    public function test_the_action_is_a_link_named_after_the_library(): void
    {
        $this->assertSame(__('media-manager::media-manager.pick.label'), PickFromLibrary::make()->getLabel());
    }

    public function test_the_browser_sends_the_folders_leading_to_pickable_files(): void
    {
        $this->actingAsSuperAdmin();
        $library = app(MediaLibrary::class);
        $photos = $library->createFolder(null, 'Photos');
        $summer = $library->createFolder($photos, 'Summer');
        $docs = $library->createFolder(null, 'Docs');
        $image = $this->libraryFile($summer, UploadedFile::fake()->image('beach.png', 800, 600));
        $this->libraryFile($docs, UploadedFile::fake()->create('brochure.pdf', 20, 'application/pdf'));

        $tree = LibraryBrowser::make('media')->acceptedTypes(['image/*'])->getLibrary();

        // Docs holds no image but stays, open to uploads; Photos is on the way to Summer.
        $this->assertSame([[$photos->id, null, 'Photos', true], [$summer->id, $photos->id, 'Summer', true], [$docs->id, null, 'Docs', true]], array_map(
            fn (array $folder): array => [$folder['id'], $folder['parent'], $folder['name'], $folder['canAdd']],
            collect($tree['folders'])->sortBy('id')->values()->all(),
        ));
        $this->assertSame([[$image->id, $summer->id, 'beach.png']], array_map(fn (array $file): array => [$file['id'], $file['folder'], $file['name']], $tree['files']));
        $this->assertNotNull($tree['files'][0]['thumbnail']);
    }

    public function test_a_file_uploaded_in_the_picker_joins_the_open_folder_then_the_field(): void
    {
        $this->actingAsSuperAdmin();
        $partner = Partner::factory()->for(Country::factory()->create())->create();
        $folder = app(MediaLibrary::class)->createFolder(null, 'Logos');

        // An empty folder the user may add to is enough to show the action.
        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->assertActionVisible($this->pick())
            ->callAction($this->pick(), ['folder' => $folder->id, 'upload' => [UploadedFile::fake()->image('new-logo.png', 2000, 600)]])
            ->assertHasNoActionErrors()
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['new-logo.png'], app(MediaLibrary::class)->files($folder)->pluck('file_name')->all());
        $this->assertSame('image/webp', $partner->fresh()->getFirstMedia(Partner::LOGO)?->mime_type);
    }

    public function test_nothing_is_uploaded_without_an_open_folder_to_add_to(): void
    {
        $this->actingAsSuperAdmin();
        $partner = Partner::factory()->for(Country::factory()->create())->create();
        app(MediaLibrary::class)->createFolder(null, 'Logos');

        // At the root: no file can go there.
        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->callAction($this->pick(), ['folder' => null, 'upload' => [UploadedFile::fake()->image('new-logo.png', 800, 600)]])
            ->assertNotified(__('media-manager::media-manager.pick.upload_nowhere'));

        $this->assertSame(0, app(MediaLibrary::class)->managedMedia()->count());
        $this->assertNull($partner->fresh()->getFirstMedia(Partner::LOGO));
    }

    public function test_the_browser_marks_the_folders_open_to_uploads(): void
    {
        $user = $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS);
        $library = app(MediaLibrary::class);
        $inbox = $library->createFolder(null, 'Inbox');
        $library->createFolder(null, 'Private');
        app(Grants::class)->replace(Target::folder($inbox), [['grantee' => Grantee::of($user), 'abilities' => ['view' => true, 'create' => true]]]);

        $tree = LibraryBrowser::make('media')->getLibrary();

        $this->assertSame([['Inbox', true]], array_map(fn (array $folder): array => [$folder['name'], $folder['canAdd']], $tree['folders']));
    }

    public function test_the_partner_logo_picker_opens_and_uploads_in_its_own_folder(): void
    {
        $this->actingAsSuperAdmin();
        $partner = Partner::factory()->for(Country::factory()->create())->create();

        $page = Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->mountAction($this->pick());

        // "Partenaires/Logo" is created and opened.
        $folder = app(MediaLibrary::class)->folderAtPath('partenaires/logo');
        $this->assertSame(['Partenaires', 'Logo'], array_map(fn (MediaFolder $folder): string => $folder->name, $folder->ancestry()));
        $page->assertSchemaStateSet(['folder' => $folder->id], 'mountedActionSchema0')
            ->setActionData(['upload' => UploadedFile::fake()->image('acme.png', 800, 600)])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertSame(['acme.png'], app(MediaLibrary::class)->files($folder)->pluck('file_name')->all());
        $this->assertSame(2, MediaFolder::query()->count());
    }
}

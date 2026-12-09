<?php

namespace Bza\MediaManager\Filament\Forms;

use Bza\MediaManager\Ability;
use Bza\MediaManager\MediaAccess;
use Bza\MediaManager\MediaLibrary;
use Bza\MediaManager\MediaManagerException;
use Bza\MediaManager\Models\MediaFolder;
use Bza\MediaManager\Target;
use Filament\Actions\Action;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * "Choose from the library", next to any file upload field of a form:
 *
 *     SpatieMediaLibraryFileUpload::make('photos')
 *         ->hintAction(PickFromLibrary::make());
 *
 * The chosen files are copied into the field as if they had just been
 * uploaded: the field's own rules (types, size, dimensions) and its own way
 * of saving (conversions, collection) apply to them, on create as on edit.
 * The files are chosen by browsing the library's folders (LibraryBrowser),
 * or uploaded into the open folder: they join the library, then the field.
 * Only the files of the folders the user may view and download are offered,
 * of the types the field accepts.
 */
class PickFromLibrary
{
    /**
     * @param  string|null  $folder  Where the picker opens and uploads by default, as a path of folder
     *                               names from the root ("Partners/Logos"); created when missing.
     */
    public static function make(?string $folder = null, string $name = 'pickFromLibrary'): Action
    {
        return Action::make($name)
            ->label(__('media-manager::media-manager.pick.label'))
            ->icon('heroicon-o-photo')
            ->link()
            // Something to pick, a folder to upload to, or the field's own folder to create.
            ->visible(fn (BaseFileUpload $component): bool => ! $component->isDisabled()
                && (self::library()->pickable(auth()->user(), self::acceptedTypes($component), limit: 1)->isNotEmpty()
                    || self::library()->addableFolderIds(auth()->user()) !== []
                    || (filled($folder) && app(MediaAccess::class)->allows(auth()->user(), Ability::Create, Target::root()))))
            ->modalHeading(__('media-manager::media-manager.pick.heading'))
            ->modalSubmitActionLabel(__('media-manager::media-manager.pick.submit'))
            ->modalWidth(Width::FourExtraLarge)
            ->fillForm(fn (): array => ['folder' => self::defaultFolder($folder)?->getKey(), 'media' => []])
            // Browsing the folders like a file explorer, the files as tiles to tick.
            // and an upload into the open folder: the new files join the library, then the field.
            ->schema(fn (BaseFileUpload $component): array => [
                Hidden::make('folder'),
                LibraryBrowser::make('media')
                    ->hiddenLabel()
                    ->multiple($component->isMultiple())
                    ->acceptedTypes(self::acceptedTypes($component))
                    ->requiredWithout('upload'),
                FileUpload::make('upload')
                    ->label(__('media-manager::media-manager.pick.upload'))
                    ->multiple($component->isMultiple())
                    ->storeFiles(false)
                    ->preserveFilenames()
                    ->maxSize((int) ceil(self::library()->maxFileSize() / 1024))
                    ->when(self::acceptedTypes($component) !== [], fn (FileUpload $upload): FileUpload => $upload->acceptedFileTypes(self::acceptedTypes($component)))
                    ->visible(fn (): bool => self::library()->addableFolderIds(auth()->user()) !== []),
            ])
            ->action(function (array $data, BaseFileUpload $component, Action $action): void {
                $uploaded = self::uploadToLibrary($data, $action);
                $ids = [...array_map('intval', array_filter((array) ($data['media'] ?? []))), ...array_map(fn (Media $media): int => (int) $media->getKey(), $uploaded)];
                $files = $component->isMultiple() ? (array) ($component->getState() ?? []) : [];

                foreach (array_unique($ids) as $id) {
                    try {
                        $files[(string) Str::uuid()] = self::temporaryCopy(self::media($id, $component));
                    } catch (MediaManagerException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();
                    }
                }

                if (($max = $component->getMaxFiles()) !== null) {
                    $files = array_slice($files, 0, $max, preserve_keys: true);
                }

                $component->state($files);
                $component->callAfterStateUpdated();
            });
    }

    /**
     * The field's own folder, created when missing, if the user may see it or add to it.
     */
    private static function defaultFolder(?string $path): ?MediaFolder
    {
        if (blank($path)) {
            return null;
        }

        $folder = self::library()->folderAtPath($path);
        $access = app(MediaAccess::class);

        return $access->allowsFolder(auth()->user(), Ability::View, $folder) || $access->allowsFolder(auth()->user(), Ability::Create, $folder)
            ? $folder
            : null;
    }

    /**
     * Adds the uploaded files to the open folder, once the user's right to
     * add there is checked. The root holds no file.
     *
     * @param  array<string, mixed>  $data
     * @return list<Media>
     */
    private static function uploadToLibrary(array $data, Action $action): array
    {
        // One file, not a list, when the field takes a single file.
        $value = $data['upload'] ?? [];
        $uploads = array_values(array_filter($value instanceof TemporaryUploadedFile ? [$value] : (array) $value, fn (mixed $file): bool => $file instanceof TemporaryUploadedFile));

        if ($uploads === []) {
            return [];
        }

        $folder = filled($data['folder'] ?? null) ? MediaFolder::query()->find((int) $data['folder']) : null;

        if ($folder === null || ! app(MediaAccess::class)->allows(auth()->user(), Ability::Create, Target::folder($folder))) {
            Notification::make()->danger()->title(__('media-manager::media-manager.pick.upload_nowhere'))->send();
            $action->halt();
        }

        $media = [];

        foreach ($uploads as $file) {
            try {
                $media[] = self::library()->upload($folder, $file->getRealPath(), $file->getClientOriginalName());
            } catch (MediaManagerException $exception) {
                Notification::make()->danger()->title($exception->getMessage())->send();
            }
        }

        return $media;
    }

    /**
     * The chosen media, once the user's rights on its folder are checked.
     */
    private static function media(int $id, BaseFileUpload $component): Media
    {
        $media = self::library()->pickableQuery(auth()->user(), self::acceptedTypes($component))->whereKey($id)->first();

        if (! $media instanceof Media) {
            throw MediaManagerException::because('forbidden');
        }

        app(MediaAccess::class)->authorize(auth()->user(), Ability::Download, Target::folder((int) $media->model_id));

        return $media;
    }

    /**
     * Copies the file among Livewire's temporary uploads, so that the field
     * treats it as a file just uploaded.
     */
    private static function temporaryCopy(Media $media): TemporaryUploadedFile
    {
        $path = self::library()->copyToTemporaryFile($media);

        try {
            $file = new UploadedFile($path, $media->file_name, $media->mime_type, test: true);
            $name = TemporaryUploadedFile::generateHashNameWithOriginalNameEmbedded($file);

            FileUploadConfiguration::storage()->putFileAs(FileUploadConfiguration::path(), $file, $name);
        } finally {
            @unlink($path);
        }

        return TemporaryUploadedFile::createFromLivewire($name);
    }

    /**
     * @return list<string>
     */
    private static function acceptedTypes(BaseFileUpload $component): array
    {
        return array_values($component->getAcceptedFileTypes() ?? []);
    }

    private static function library(): MediaLibrary
    {
        return app(MediaLibrary::class);
    }
}

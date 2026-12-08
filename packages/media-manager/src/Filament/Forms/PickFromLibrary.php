<?php

namespace Bza\MediaManager\Filament\Forms;

use Bza\MediaManager\Ability;
use Bza\MediaManager\MediaAccess;
use Bza\MediaManager\MediaLibrary;
use Bza\MediaManager\MediaManagerException;
use Bza\MediaManager\Target;
use Filament\Actions\Action;
use Filament\Forms\Components\BaseFileUpload;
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
 * The files are chosen by browsing the library's folders (LibraryBrowser).
 * Only the files of the folders the user may view and download are offered,
 * of the types the field accepts.
 */
class PickFromLibrary
{
    public static function make(string $name = 'pickFromLibrary'): Action
    {
        return Action::make($name)
            ->label(__('media-manager::media-manager.pick.label'))
            ->icon('heroicon-o-photo')
            ->link()
            ->visible(fn (BaseFileUpload $component): bool => ! $component->isDisabled() && self::library()->pickable(auth()->user(), self::acceptedTypes($component), limit: 1)->isNotEmpty())
            ->modalHeading(__('media-manager::media-manager.pick.heading'))
            ->modalSubmitActionLabel(__('media-manager::media-manager.pick.submit'))
            ->modalWidth(Width::FourExtraLarge)
            // Browsing the folders like a file explorer, the files as tiles to tick.
            ->schema(fn (BaseFileUpload $component): array => [
                LibraryBrowser::make('media')
                    ->hiddenLabel()
                    ->multiple($component->isMultiple())
                    ->acceptedTypes(self::acceptedTypes($component))
                    ->required(),
            ])
            ->action(function (array $data, BaseFileUpload $component): void {
                $ids = array_map('intval', array_filter((array) $data['media']));
                $files = $component->isMultiple() ? (array) ($component->getState() ?? []) : [];

                foreach ($ids as $id) {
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

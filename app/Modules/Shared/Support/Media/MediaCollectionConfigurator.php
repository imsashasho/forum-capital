<?php

namespace App\Modules\Shared\Support\Media;

use Spatie\MediaLibrary\MediaCollections\MediaCollection;

class MediaCollectionConfigurator
{
    public function apply(MediaCollection $collection, string $name): MediaCollection
    {
        $rules = MediaCollectionRules::for($name);

        $collection->acceptsMimeTypes($rules['mime_types']);

        if (($rules['single_file'] ?? false) === true) {
            $collection->singleFile();
        }

        if (($rules['max_files'] ?? 0) > 0) {
            $collection->onlyKeepLatest((int) $rules['max_files']);
        }

        return $collection;
    }
}

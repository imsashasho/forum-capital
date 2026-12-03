<?php

namespace Tests\Unit;

use App\Modules\Shared\Support\Media\MediaCollectionRules;
use App\Modules\Shared\Support\Media\MediaCollections;
use PHPUnit\Framework\TestCase;

class MediaCollectionRulesTest extends TestCase
{
    public function test_favicon_collection_accepts_svg_icons(): void
    {
        $rules = MediaCollectionRules::for(MediaCollections::SETTINGS_FAVICON);

        $this->assertContains('image/svg+xml', $rules['mime_types']);
    }
}

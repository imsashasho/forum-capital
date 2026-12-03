<?php

namespace Tests\Feature;

use App\Modules\Settings\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
class ImageUrlModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_mode_returns_storage_url_without_optimizer_route(): void
    {
        Setting::query()->create([
            ...Setting::defaultAttributes(),
            'use_image_resizer' => false,
        ]);

        $url = getResizedImage('/storage/pages/blocks/advantages/01KT1FA8K1CPP9J1YY4FRAQE38.jpg', 550);

        $this->assertStringContainsString('/storage/pages/blocks/advantages/01KT1FA8K1CPP9J1YY4FRAQE38.jpg', $url);
        $this->assertStringNotContainsString('/img/', $url);
    }

    public function test_prod_mode_uses_optimizer_route_for_storage_images(): void
    {
        Setting::query()->create([
            ...Setting::defaultAttributes(),
            'use_image_resizer' => true,
        ]);

        $url = getResizedImage('/storage/pages/blocks/advantages/01KT1FA8K1CPP9J1YY4FRAQE38.jpg', 550);

        $this->assertStringContainsString('/img/pages/blocks/advantages/01KT1FA8K1CPP9J1YY4FRAQE38.jpg', $url);
        $this->assertStringContainsString('format=webp', $url);
        $this->assertStringContainsString('w=550', $url);
    }

    public function test_public_assets_stay_direct_even_when_optimizer_is_enabled(): void
    {
        Setting::query()->create([
            ...Setting::defaultAttributes(),
            'use_image_resizer' => true,
        ]);

        $url = getResizedImage('/assets/images/hero.jpg', 550);

        $this->assertStringContainsString('/assets/images/hero.jpg', $url);
        $this->assertStringNotContainsString('/img/', $url);
    }
}

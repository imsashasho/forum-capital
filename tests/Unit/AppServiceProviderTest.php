<?php

namespace Tests\Unit;

use App\Providers\AppServiceProvider;
use ReflectionMethod;
use Tests\TestCase;

class AppServiceProviderTest extends TestCase
{
    public function test_normalize_text_value_prefers_current_locale_then_primary_locale_then_first_scalar(): void
    {
        $provider = new AppServiceProvider(app());
        $method = new ReflectionMethod($provider, 'normalizeTextValue');
        $method->setAccessible(true);

        $this->assertSame(
            'Адреса',
            $method->invoke($provider, ['uk' => 'Адреса', 'en' => 'Address'], 'uk', '')
        );

        $this->assertSame(
            'Address',
            $method->invoke($provider, ['uk' => '', 'en' => 'Address'], 'uk', '')
        );

        $this->assertSame(
            'Fallback',
            $method->invoke($provider, ['uk' => null, 'en' => null], 'uk', 'Fallback')
        );

        $this->assertSame(
            'Plain text',
            $method->invoke($provider, 'Plain text', 'uk', '')
        );
    }
}

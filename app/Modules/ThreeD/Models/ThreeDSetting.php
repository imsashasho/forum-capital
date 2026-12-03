<?php

namespace App\Modules\ThreeD\Models;

use Illuminate\Database\Eloquent\Model;

class ThreeDSetting extends Model
{
    protected $table = 'three_d_settings';

    protected $fillable = [
        'enabled',
        'api_url',
        'img_url',
        'api_key',
        'project_id',
        'manager_id',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'project_id' => 'integer',
        'manager_id' => 'integer',
    ];

    public static function current(): self
    {
        $setting = static::query()->first();

        if ($setting) {
            return $setting;
        }

        return static::create(static::defaultAttributes());
    }

    public static function defaultAttributes(): array
    {
        return [
            'enabled' => true,
            'api_url' => env('THREED_API_URL', 'https://spinhouse-sample-api.devbase.pro'),
            'img_url' => env('THREED_IMG_URL', 'https://spinhouse-sample.devbase.pro'),
            'api_key' => env('THREED_API_KEY', 'HTb9EjiKdten7Bk3LLvCvphlZszbW5FMYVDQiKwoa54yNuHeanPSghDOQRBZ9NmqgytTr0'),
            'project_id' => (int) env('THREED_PROJECT_ID', 9),
            'manager_id' => env('THREED_MANAGER_ID') !== null ? (int) env('THREED_MANAGER_ID') : 1,
        ];
    }
}

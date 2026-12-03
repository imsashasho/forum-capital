<?php

namespace App\Modules\ThreeD\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ThreeD\Models\ThreeDAiAgentSetting;
use App\Modules\ThreeD\Support\ThreeDService;
use Illuminate\Support\Facades\Schema;

class ThreeDPageController extends Controller
{
    public function index(ThreeDService $service)
    {
        $structure = [];
        $flats = [];
        $error = null;

        try {
            $structure = $service->getStructure();
            $flats = $service->getFlats();
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $aiAgentEnabled = false;
        $aiAgentSettings = null;
        $aiAgentConfig = null;
        if (Schema::hasTable('three_d_ai_agent_settings')) {
            try {
                $aiAgentSettings = ThreeDAiAgentSetting::current();
                $aiAgentEnabled = (bool) $aiAgentSettings->enabled;
                $aiAgentConfig = [
                    'accentColor1' => $aiAgentSettings->accent_color_1,
                    'accentColor2' => $aiAgentSettings->accent_color_2,
                    'voiceLang' => $aiAgentSettings->voice_lang,
                ];
            } catch (\Throwable) {
                $aiAgentEnabled = false;
            }
        }

        return view('three-d.index', [
            'structure' => $structure,
            'flats' => $flats,
            'error' => $error,
            'threeDSettings' => \App\Modules\ThreeD\Models\ThreeDSetting::current(),
            'aiAgentEnabled' => $aiAgentEnabled,
            'aiAgentSettings' => $aiAgentSettings,
            'aiAgentConfig' => $aiAgentConfig,
        ]);
    }
}

<?php

namespace App\Modules\Leads\Filament\Resources\LeadSubmissionResource\Pages;

use App\Modules\Leads\Filament\Resources\LeadSubmissionResource;
use Filament\Resources\Pages\ListRecords;

class ListLeadSubmissions extends ListRecords
{
    protected static string $resource = LeadSubmissionResource::class;

    protected ?string $maxContentWidth = 'full';
}

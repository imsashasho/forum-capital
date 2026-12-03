<?php

namespace Tests\Feature;

use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LeadSubmissionsResilienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_panel_does_not_crash_if_lead_submissions_table_is_missing(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'lead-resilience@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        Schema::dropIfExists('lead_submissions');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();

        $response = $this->actingAs($admin)->get('/admin/lead-submissions');

        $this->assertContains($response->status(), [403, 404]);
    }
}


<?php

namespace Tests\Feature;

use App\Modules\Users\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_admin_manager_and_editor_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@example.com')->first();
        $manager = User::query()->where('email', 'manager@example.com')->first();
        $editor = User::query()->where('email', 'editor@example.com')->first();

        $this->assertNotNull($admin);
        $this->assertNotNull($manager);
        $this->assertNotNull($editor);

        $this->assertTrue(Hash::check('password', (string) $admin->password));
        $this->assertTrue(Hash::check('manager', (string) $manager->password));
        $this->assertTrue(Hash::check('editor', (string) $editor->password));

        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue($manager->hasRole('manager'));
        $this->assertTrue($editor->hasRole('editor'));
    }
}

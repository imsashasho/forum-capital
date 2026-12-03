<?php

namespace Tests\Feature;

use App\Modules\Users\Models\User;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAccessPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_access_by_flag_or_role(): void
    {
        $panel = \Mockery::mock(Panel::class);

        $byFlag = User::query()->create([
            'name' => 'Flag Admin',
            'email' => 'flag-admin@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $this->assertTrue($byFlag->canAccessPanel($panel));

        Role::findOrCreate('admin');

        $byRole = User::query()->create([
            'name' => 'Role Admin',
            'email' => 'role-admin@example.com',
            'password' => 'password',
            'is_admin' => false,
        ]);
        $byRole->assignRole('admin');

        $this->assertTrue($byRole->canAccessPanel($panel));

        $regular = User::query()->create([
            'name' => 'Regular User',
            'email' => 'regular@example.com',
            'password' => 'password',
            'is_admin' => false,
        ]);

        $this->assertFalse($regular->canAccessPanel($panel));
    }

    public function test_manager_and_editor_access_rules(): void
    {
        Role::findOrCreate('manager');
        Role::findOrCreate('editor');

        $manager = User::query()->create([
            'name' => 'Manager',
            'email' => 'manager@example.com',
            'password' => 'password',
            'is_admin' => false,
        ]);
        $manager->assignRole('manager');

        $editor = User::query()->create([
            'name' => 'Editor',
            'email' => 'editor@example.com',
            'password' => 'password',
            'is_admin' => false,
        ]);
        $editor->assignRole('editor');

        $panel = \Mockery::mock(Panel::class);

        $this->assertTrue($manager->canAccessPanel($panel));
        $this->assertTrue($editor->canAccessPanel($panel));

        $this->assertTrue($manager->canAccessContentCms());
        $this->assertTrue($editor->canAccessContentCms());
        $this->assertTrue($manager->canDeleteContentCms());
        $this->assertFalse($editor->canDeleteContentCms());
        $this->assertTrue($manager->canAccessLeadSubmissionsCms());
        $this->assertFalse($editor->canAccessLeadSubmissionsCms());
        $this->assertTrue($manager->canAccessContactsCms());
        $this->assertFalse($editor->canAccessContactsCms());

        $this->assertFalse($manager->canAccessAdminOnlyCms());
        $this->assertFalse($editor->canAccessAdminOnlyCms());
    }
}

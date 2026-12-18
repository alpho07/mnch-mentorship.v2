<?php

namespace Tests\Feature;

use App\Filament\Resources\RubricAssessmentResource;
use App\Filament\Resources\RubricManagementResource;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MentorSidebarTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRoles(string ...$roles): void
    {
        $user = User::factory()->create();
        foreach ($roles as $name) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            foreach (['view_any_rubric::management', 'view_any_rubric::assessment'] as $permission) {
                $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
            }
            $user->assignRole($role);
        }
        $this->actingAs($user);
    }

    public function test_rubric_menu_is_hidden_from_mentors(): void
    {
        $this->actingAsRoles('facility_mentor');

        $this->assertFalse(RubricManagementResource::shouldRegisterNavigation());
        $this->assertFalse(RubricAssessmentResource::shouldRegisterNavigation());
    }

    public function test_admin_who_also_mentors_keeps_the_rubric_menu(): void
    {
        $this->actingAsRoles('admin', 'facility_mentor');

        $this->assertTrue(RubricManagementResource::shouldRegisterNavigation());
        $this->assertTrue(RubricAssessmentResource::shouldRegisterNavigation());
    }

    public function test_training_management_follows_dashboards(): void
    {
        $groups = array_values(Filament::getPanel('admin')->getNavigationGroups());

        $this->assertSame(['Dashboards', 'Training Management'], array_slice($groups, 0, 2));
    }
}

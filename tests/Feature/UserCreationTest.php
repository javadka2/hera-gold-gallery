<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Notifications\UserVerificationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserCreationTest extends TestCase
{
    use RefreshDatabase;

    protected User $actor;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Notification::fake();

        $this->actor = User::factory()->create();
        $this->actor->assignRole(Role::firstOrCreate(['name' => 'Super-Admin']));
        $this->company = Company::factory()->create();

        $this->actingAs($this->actor)->withSession(['interface_mode' => 'management']);
    }

    public function test_management_dashboard_loads_without_role_administration_links(): void
    {
        $this->get(route('management.dashboard'))
            ->assertOk()
            ->assertSee(__('New users'))
            ->assertSee(__('Latest fiscal years'))
            ->assertDontSee(__('Users by role'))
            ->assertDontSee(__('Manage roles'))
            ->assertDontSee(__('Access control'));
    }

    public function test_management_user_list_shows_create_user_action(): void
    {
        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee(route('users.create'), false)
            ->assertSee(__('Create User'));
    }


    public function test_role_and_permission_administration_pages_are_removed(): void
    {
        $this->get('/management/roles')->assertNotFound();
        $this->get('/management/permissions')->assertNotFound();
    }

    public function test_management_navigation_keeps_users_without_role_or_permission_admin_links(): void
    {
        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee(__('Users'))
            ->assertDontSee('/management/roles')
            ->assertDontSee('/management/permissions');
    }

    public function test_super_admin_can_open_internal_user_creation_form(): void
    {
        $this->get(route('users.create'))
            ->assertOk()
            ->assertSee(route('users.store'), false)
            ->assertSee('name="role[]"', false);
    }

    public function test_management_user_list_still_displays_each_users_assigned_role(): void
    {
        $user = User::factory()->create(['name' => 'Accountant User']);
        $user->assignRole(Role::firstOrCreate(['name' => 'Accountant']));

        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('Accountant User')
            ->assertSee('Accountant');
    }

    public function test_super_admin_can_create_user_with_role_and_company_from_inside_the_app(): void
    {
        $role = Role::firstOrCreate(['name' => 'Seller']);

        $response = $this->post(route('users.store'), [
            'name' => 'New Internal User',
            'email' => 'new-internal-user@example.test',
            'password' => 'SecurePassword123',
            'password_confirmation' => 'SecurePassword123',
            'role' => [$role->name],
            'company' => [(string) $this->company->id],
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('success');

        $created = User::query()->where('email', 'new-internal-user@example.test')->firstOrFail();

        $this->assertSame('New Internal User', $created->name);
        $this->assertTrue($created->hasRole('Seller'));
        $this->assertTrue($created->companies()->whereKey($this->company->id)->exists());
        $this->assertTrue($created->fiscalYears()->where('legacy_company_id', $this->company->id)->exists());

        Notification::assertSentTo($created, UserVerificationNotification::class);
    }

    public function test_public_registration_remains_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }
}

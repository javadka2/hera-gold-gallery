<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class HeraWorkspaceNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        config([
            'gold.retail_ui' => true,
            'active-fiscal-year-id' => 1,
        ]);

        $user = User::factory()->create();

        $permissions = collect([
            'home.*',
            'customers.index',
            'reports.trial-balance',
            'warehouses.index',
            'gold.pieces.*',
            'gold.followups.*',
            'gold.settings.*',
            'access-super-admin-panel',
        ])->map(fn (string $name): Permission => Permission::firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]));

        $user->givePermissionTo($permissions);
        $this->actingAs($user);
    }

    public function test_accounting_menu_does_not_repeat_gold_or_platform_links(): void
    {
        $html = Blade::render('<x-menu />');

        foreach (['gold.pieces.index', 'gold.followups.index', 'gold.settings.index', 'users.index', 'companies.index'] as $name) {
            $this->assertStringNotContainsString('href="'.route($name).'"', $html);
        }

        foreach (['home', 'customers.index', 'reports.trial-balance', 'warehouses.index'] as $name) {
            $this->assertStringContainsString('href="'.route($name).'"', $html);
        }
    }

    public function test_gold_sidebar_contains_only_gold_destinations(): void
    {
        $html = view('gold.partials.navigation')->render();

        $this->assertStringContainsString('href="'.route('gold.followups.index').'"', $html);
        $this->assertStringContainsString('href="'.route('gold.settings.index').'"', $html);

        foreach (['home', 'customers.index', 'reports.trial-balance'] as $name) {
            $this->assertStringNotContainsString('href="'.route($name).'"', $html);
        }
    }

    public function test_active_workspace_is_selected_by_layout_not_dashboard_route(): void
    {
        foreach (['accounting' => 'home', 'gold' => 'gold.pieces.index', 'management' => 'management.dashboard'] as $workspace => $route) {
            $html = Blade::render('<x-hera-mode-links :workspace="$workspace" />', ['workspace' => $workspace]);

            $this->assertSame(1, substr_count($html, 'aria-current="page"'));

            $activeLinkPattern = '/<a\\b(?=[^>]*\\bhref="'.preg_quote(route($route), '/').'")(?=[^>]*\\baria-current="page")[^>]*>/s';
            $this->assertSame(
                1,
                preg_match($activeLinkPattern, $html),
                "Expected the {$workspace} workspace link to be marked as active."
            );
        }
    }
}

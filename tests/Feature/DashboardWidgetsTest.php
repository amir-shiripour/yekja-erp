<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Which widgets the user dashboard shows: the shared rows and the sub-account's own, never another's. In-memory database. */
class DashboardWidgetsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.widgets_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''], 'database.default' => 'widgets_test']);

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('name');
            $table->string('guard_name')->default('web');
        });
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });
        Schema::create('widget_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('role_id');
            $table->string('widget_key');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('user_dashboard_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->json('layout')->nullable();
        });

        // read by the permission check of the other widgets; empty = no permission
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
        });

        DB::table('roles')->insert([['id' => 2, 'name' => 'admin'], ['id' => 11, 'name' => 't200_sales']]);
    }

    /** @return array<string, array<int, string>> the widget keys each of the two dashboard files allows */
    private function widgets(int $userId, ?int $tenantId, int $roleId): array
    {
        DB::table('model_has_roles')->insert(['role_id' => $roleId, 'model_type' => User::class, 'model_id' => $userId]);
        $this->actingAs((new User())->forceFill(['id' => $userId, 'tenant_id' => $tenantId]));
        if ($tenantId) {
            app(TenantManager::class)->setTenant((new Tenant())->forceFill(['id' => $tenantId]));
        }

        $keys = [];
        foreach (['views/user', 'views/themes/admin-pro/overrides/user'] as $folder) {
            // only the file's own PHP block: the page around it needs the whole database
            preg_match('/@php(.*?)@endphp/s', file_get_contents(resource_path("$folder/dashboard.blade.php")), $block);
            $keys[$folder] = (static function (string $code): array {
                eval($code);

                return array_column($renderList, 'key');
            })($block[1]);
        }

        return $keys;
    }

    private function assertWidgets(array $expected, array $actual): void
    {
        foreach ($actual as $file => $keys) {
            $this->assertSame($expected, $keys, $file);
        }
    }

    public function test_sub_account_owner_gets_the_shared_calendar(): void
    {
        DB::table('widget_settings')->insert(['tenant_id' => null, 'role_id' => 2, 'widget_key' => 'calendar_widget']);

        $this->assertWidgets(['calendar_widget'], $this->widgets(90, 200, 2));
    }

    public function test_own_row_counts_and_another_sub_accounts_row_does_not(): void
    {
        DB::table('widget_settings')->insert(['tenant_id' => 200, 'role_id' => 11, 'widget_key' => 'calendar_widget']);

        $this->assertWidgets(['calendar_widget'], $this->widgets(91, 200, 11));
        $this->assertWidgets([], $this->widgets(92, 201, 11));
    }

    public function test_main_crm_user_gets_only_shared_rows_and_a_switched_off_one_stays_off(): void
    {
        DB::table('widget_settings')->insert([
            ['tenant_id' => null, 'role_id' => 2, 'widget_key' => 'calendar_widget', 'is_active' => true],
            ['tenant_id' => 200, 'role_id' => 2, 'widget_key' => 'today_reminders', 'is_active' => true],
            ['tenant_id' => null, 'role_id' => 2, 'widget_key' => 'client_quick_create', 'is_active' => false],
        ]);

        $this->assertWidgets(['calendar_widget'], $this->widgets(93, null, 2));
    }
}

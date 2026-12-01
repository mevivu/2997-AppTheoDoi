<?php

namespace Tests\Feature\Package;

use App\Admin\Http\Requests\Package\PackageRequest;
use App\Admin\Repositories\Package\PackageRepositoryInterface;
use App\Admin\Services\Package\PackageService;
use App\Admin\Services\User\UserServiceInterface;
use App\Api\V1\Http\Resources\Package\PackageResource;
use App\Enums\ActiveStatus;
use App\Enums\Package\PackageDiscountType;
use App\Enums\Package\PackageType;
use App\Models\Admin;
use App\Models\Package;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PackageValueMessageTest extends TestCase
{
    private function canConnectDatabase(): bool
    {
        try {
            DB::connection()->getPdo();
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function test_package_request_validates_value_message_max_500_chars(): void
    {
        $request = new PackageRequest();
        $method = new \ReflectionMethod($request, 'methodPost');
        $method->setAccessible(true);
        $rules = $method->invoke($request);

        $this->assertArrayHasKey('value_message', $rules);

        $basePayload = [
            'name' => 'Gói VIP 1 năm',
            'description' => ['Quyền lợi 1'],
            'price' => '360000',
            'days' => 365,
            'type' => PackageType::OneYear->value,
            'code' => 'vip_annual',
            'max_devices' => 5,
            'is_auto_renew' => true,
            'is_sale' => false,
            'discount_type' => PackageDiscountType::None->value,
            'discount_value' => 0,
        ];

        $valid = Validator::make(
            array_merge($basePayload, ['value_message' => 'Chỉ 1.000 đ/ngày - Giúp cha mẹ đồng hành cùng con.']),
            $rules,
            $request->messages(),
            $request->attributes()
        );
        $this->assertFalse($valid->fails());

        $tooLong = Validator::make(
            array_merge($basePayload, ['value_message' => str_repeat('a', 501)]),
            $rules,
            $request->messages(),
            $request->attributes()
        );
        $this->assertTrue($tooLong->fails());
        $this->assertStringContainsString('500', $tooLong->errors()->first('value_message'));
    }

    public function test_package_service_prepare_data_trims_and_nullifies_blank_value_message(): void
    {
        $service = new PackageService(
            $this->createMock(PackageRepositoryInterface::class),
            $this->createMock(UserServiceInterface::class)
        );
        $method = new \ReflectionMethod($service, 'prepareData');
        $method->setAccessible(true);

        $prepared = $method->invoke($service, [
            'description' => ['Quyền lợi 1'],
            'value_message' => '  {daily_price} - Đồng hành cùng con  ',
            'discount_type' => 'none',
            'is_auto_renew' => true,
            'is_sale' => false,
        ]);
        $this->assertSame('{daily_price} - Đồng hành cùng con', $prepared['value_message']);

        $cleared = $method->invoke($service, [
            'description' => ['Quyền lợi 1'],
            'value_message' => '     ',
            'discount_type' => 'none',
            'is_auto_renew' => true,
            'is_sale' => false,
        ]);
        $this->assertNull($cleared['value_message']);
    }

    public function test_package_resource_exposes_trimmed_value_message_and_null_when_blank(): void
    {
        $pkgWithMsg = new Package([
            'name' => 'Gói VIP 1 năm',
            'price' => 360000,
            'days' => 365,
            'description' => json_encode(['Quyền lợi A']),
            'value_message' => '  Chỉ 1.000 đ/ngày - Đồng hành cùng con  ',
            'type' => PackageType::OneYear->value,
            'code' => 'vip_annual',
            'discount_type' => PackageDiscountType::None->value,
            'discount_value' => 0,
            'max_devices' => 5,
            'is_auto_renew' => true,
            'is_sale' => false,
        ]);

        $arr = (new PackageResource($pkgWithMsg))->toArray(Request::create('/api/v1/packages'));
        $this->assertSame('Chỉ 1.000 đ/ngày - Đồng hành cùng con', $arr['value_message']);
        $this->assertSame(365, $arr['days']);

        $pkgBlank = new Package([
            'name' => 'Gói VIP 1 tháng',
            'price' => 60000,
            'days' => 30,
            'description' => json_encode(['Quyền lợi A']),
            'value_message' => '   ',
            'type' => PackageType::OneMonth->value,
            'code' => 'vip_monthly',
            'discount_type' => PackageDiscountType::None->value,
            'discount_value' => 0,
            'max_devices' => 5,
            'is_auto_renew' => true,
            'is_sale' => false,
        ]);

        $blankArr = (new PackageResource($pkgBlank))->toArray(Request::create('/api/v1/packages'));
        $this->assertNull($blankArr['value_message']);
    }

    public function test_migration_adds_value_message_and_seeds_paid_packages_safely_in_sqlite(): void
    {
        $originalDefault = Config::get('database.default');
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        try {
            Schema::create('packages', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('type');
                $table->decimal('price', 12, 2)->default(0);
                $table->text('description')->nullable();
                $table->string('discount_type')->default('none');
                $table->decimal('discount_value', 12, 2)->default(0);
            });

            DB::table('packages')->insert([
                [
                    'id' => 16,
                    'name' => 'Gói VIP 1 tháng',
                    'type' => '1',
                    'price' => 60000,
                    'discount_type' => 'none',
                    'discount_value' => 0,
                ],
                [
                    'id' => 14,
                    'name' => 'Gói VIP 1 năm',
                    'type' => '12',
                    'price' => 360000,
                    'discount_type' => 'none',
                    'discount_value' => 0,
                ],
                [
                    'id' => 15,
                    'name' => 'Sale VIP 1 Năm',
                    'type' => '12',
                    'price' => 360000,
                    'discount_type' => 'percent',
                    'discount_value' => 50,
                ],
                [
                    'id' => 1,
                    'name' => 'Gói Dùng thử',
                    'type' => '0',
                    'price' => 0,
                    'discount_type' => 'none',
                    'discount_value' => 0,
                ],
            ]);

            $migration = require database_path('migrations/2026_12_01_110000_add_value_message_to_packages_table.php');
            $migration->up();

            $this->assertTrue(Schema::hasColumn('packages', 'value_message'));
            $this->assertStringStartsWith(
                'Chỉ 2.000 đ/ngày - Giúp cha mẹ đồng hành',
                (string) DB::table('packages')->where('id', 16)->value('value_message')
            );
            $this->assertStringStartsWith(
                'Chỉ 1.000 đ/ngày - Giúp cha mẹ đồng hành',
                (string) DB::table('packages')->where('id', 14)->value('value_message')
            );
            $this->assertStringStartsWith(
                'Chỉ 500 đ/ngày - Giúp cha mẹ đồng hành',
                (string) DB::table('packages')->where('id', 15)->value('value_message')
            );
            $this->assertNull(DB::table('packages')->where('id', 1)->value('value_message'));

            // Idempotent re-run must not overwrite custom value_message
            DB::table('packages')->where('id', 14)->update(['value_message' => 'Custom CMS message']);
            $migration->up();
            $this->assertSame('Custom CMS message', DB::table('packages')->where('id', 14)->value('value_message'));

            $migration->down();
            $this->assertFalse(Schema::hasColumn('packages', 'value_message'));
        } finally {
            Config::set('database.default', $originalDefault);
            DB::purge('sqlite');
        }
    }

    public function test_cms_package_blade_views_compile_cleanly(): void
    {
        $views = [
            resource_path('views/admin/package/edit.blade.php'),
            resource_path('views/admin/package/create.blade.php'),
            resource_path('views/admin/package/forms/edit-left.blade.php'),
            resource_path('views/admin/package/forms/create-left.blade.php'),
            resource_path('views/admin/package/forms/edit-right.blade.php'),
            resource_path('views/admin/package/forms/create-right.blade.php'),
            resource_path('views/admin/package/forms/_app-preview-card.blade.php'),
            resource_path('views/admin/package/css/style.blade.php'),
            resource_path('views/admin/package/scripts/script.blade.php'),
        ];

        foreach ($views as $viewPath) {
            $compiled = Blade::compileString(file_get_contents($viewPath));
            $this->assertNotEmpty($compiled, "Blade compile rỗng: {$viewPath}");
        }

        $scriptCompiled = Blade::compileString(
            file_get_contents(resource_path('views/admin/package/scripts/script.blade.php'))
        );
        $this->assertStringContainsString('syncAllPreviews', $scriptCompiled);
        $this->assertStringContainsString('$valueMessageInput', $scriptCompiled);
    }

    public function test_admin_can_update_and_clear_value_message_and_api_returns_it(): void
    {
        if (!$this->canConnectDatabase()) {
            $this->markTestSkipped('MySQL cục bộ chưa bật.');
        }

        DB::beginTransaction();
        try {
            $package = Package::query()
                ->where('status', ActiveStatus::Active->value)
                ->where('is_sale', false)
                ->first();
            $admin = Admin::query()->first();

            if (!$package || !$admin) {
                $this->markTestSkipped('Thiếu dữ liệu package/admin mẫu.');
            }

            $customMessage = '{daily_price} - Thông điệp linh hoạt mới từ CMS!';

            $this->actingAs($admin, 'admin')
                ->put(route('admin.package.update'), [
                    'id' => $package->id,
                    'name' => $package->name,
                    'description' => json_decode((string) $package->description, true) ?: ['Quyền lợi'],
                    'value_message' => "  {$customMessage}  ",
                    'price' => (string) $package->price,
                    'days' => $package->days ?? 365,
                    'type' => $package->type?->value ?? PackageType::OneYear->value,
                    'status' => $package->status?->value ?? ActiveStatus::Active->value,
                    'code' => $package->code,
                    'max_devices' => $package->max_devices ?? 5,
                    'is_auto_renew' => $package->is_auto_renew ? 1 : 0,
                    'is_sale' => 0,
                    'discount_type' => $package->discount_type?->value ?? 'none',
                    'discount_value' => $package->discount_value ?? 0,
                    'discount_code' => $package->discount_code,
                ]);

            $package->refresh();
            $this->assertSame($customMessage, $package->value_message);

            $apiRes = $this->getJson('/api/v1/packages', [
                'X-TOKEN-ACCESS' => config('custom_api.X-TOKEN-ACCESS'),
            ]);
            $apiRes->assertStatus(200);
            $matched = collect($apiRes->json('data'))->firstWhere('id', $package->id);
            $this->assertNotNull($matched);
            $this->assertSame($customMessage, $matched['value_message']);
        } finally {
            DB::rollBack();
        }
    }
}

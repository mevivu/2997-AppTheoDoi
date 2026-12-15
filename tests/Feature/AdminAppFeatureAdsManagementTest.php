<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AppFeature;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AdminAppFeatureAdsManagementTest extends TestCase
{
    use DatabaseTransactions;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'username' => 'ads_admin_' . uniqid(),
            'fullname' => 'Ads CMS Admin',
            'email' => 'ads_admin_' . uniqid() . '@example.com',
            'phone' => '098' . rand(1000000, 9999999),
            'password' => bcrypt('password123'),
        ]);

        $perm = Permission::firstOrCreate([
            'name' => 'manageAppFeature',
            'guard_name' => 'admin',
        ]);
        $this->admin->givePermissionTo($perm);

        $this->seedAdFeatures();
    }

    private function seedAdFeatures(): void
    {
        $items = [
            ['code' => 'admob_banner', 'name' => 'Quảng cáo AdMob (Công tắc tổng)', 'sort_order' => 1],
            ['code' => 'admob_banner_home', 'name' => 'Banner Trang chủ (Tab Chăm con)', 'sort_order' => 2],
            ['code' => 'admob_banner_tool', 'name' => 'Banner Tab Công cụ', 'sort_order' => 3],
            ['code' => 'admob_banner_detail', 'name' => 'Thanh banner đáy trang nội dung', 'sort_order' => 4],
        ];

        foreach ($items as $item) {
            AppFeature::updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'group' => AppFeature::GROUP_ADS,
                    'enabled_android' => true,
                    'enabled_ios' => true,
                    'enabled_dev' => true,
                    'disabled_mode' => AppFeature::MODE_HIDE,
                    'disabled_message' => null,
                    'sort_order' => $item['sort_order'],
                ]
            );
        }

        AppFeature::flushCache();
    }

    public function test_admin_app_features_page_renders_dedicated_ads_management_section(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.app-feature.index'));

        $response->assertStatus(200);
        $response->assertSee('Quản lý Quảng cáo (AdMob)');
        $response->assertSee('admob_banner');
        $response->assertSee('admob_banner_home');
        $response->assertSee('admob_banner_tool');
        $response->assertSee('admob_banner_detail');
        $response->assertSee('Công tắc tổng');
    }

    public function test_admin_without_permission_cannot_access_ads_management(): void
    {
        $unauthorized = Admin::create([
            'username' => 'no_perm_' . uniqid(),
            'fullname' => 'No Perm Admin',
            'email' => 'no_perm_' . uniqid() . '@example.com',
            'phone' => '097' . rand(1000000, 9999999),
            'password' => bcrypt('password123'),
        ]);

        $this->actingAs($unauthorized, 'admin')
            ->get(route('admin.app-feature.index'))
            ->assertStatus(403);
    }

    public function test_updating_ad_feature_always_enforces_hide_mode_and_updates_public_api(): void
    {
        $homeFeature = AppFeature::where('code', 'admob_banner_home')->firstOrFail();

        // Tắt riêng Banner Trang chủ trên Android, cố tình gửi disabled_mode=maintenance để test server ép về hide
        $updateRes = $this->actingAs($this->admin, 'admin')
            ->putJson(route('admin.app-feature.update', $homeFeature->id), [
                'enabled_android' => false,
                'disabled_mode' => AppFeature::MODE_MAINTENANCE,
                'disabled_message' => 'Should be cleared',
            ]);

        $updateRes->assertStatus(200)
            ->assertJsonPath('data.enabled_android', false)
            ->assertJsonPath('data.disabled_mode', AppFeature::MODE_HIDE)
            ->assertJsonPath('data.disabled_message', null);

        // API Android: chỉ admob_banner_home bị tắt
        $headers = ['X-TOKEN-ACCESS' => config('custom_api.X-TOKEN-ACCESS')];
        $androidApi = $this->withHeaders($headers)->getJson('/api/v1/app-features?platform=android');
        $androidApi->assertStatus(200);
        $androidCodes = collect($androidApi->json('data.features'))->pluck('code')->all();
        $this->assertContains('admob_banner_home', $androidCodes);
        $this->assertNotContains('admob_banner', $androidCodes);
        $this->assertNotContains('admob_banner_tool', $androidCodes);
        $this->assertNotContains('admob_banner_detail', $androidCodes);

        // API iOS: chưa tắt -> không có mã quảng cáo nào trong danh sách tắt
        $iosApi = $this->withHeaders($headers)->getJson('/api/v1/app-features?platform=ios');
        $iosApi->assertStatus(200);
        $iosCodes = collect($iosApi->json('data.features'))->pluck('code')->all();
        $this->assertNotContains('admob_banner_home', $iosCodes);
    }

    public function test_disabling_master_ad_switch_disables_all_ad_placements_in_public_api(): void
    {
        $master = AppFeature::where('code', AppFeature::CODE_ADMOB_MASTER)->firstOrFail();

        $this->actingAs($this->admin, 'admin')
            ->putJson(route('admin.app-feature.update', $master->id), [
                'enabled_ios' => false,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.enabled_ios', false);

        // API iOS phải báo tắt toàn bộ công tắc tổng + 3 vị trí con với mode=hide
        $headers = ['X-TOKEN-ACCESS' => config('custom_api.X-TOKEN-ACCESS')];
        $iosApi = $this->withHeaders($headers)->getJson('/api/v1/app-features?platform=ios');
        $iosApi->assertStatus(200);
        $featuresByCode = collect($iosApi->json('data.features'))->keyBy('code');

        foreach (['admob_banner', 'admob_banner_home', 'admob_banner_tool', 'admob_banner_detail'] as $code) {
            $this->assertTrue($featuresByCode->has($code), "Expected {$code} to be disabled when master is off");
            $this->assertSame(AppFeature::MODE_HIDE, $featuresByCode[$code]['mode']);
            $this->assertNull($featuresByCode[$code]['message']);
        }

        // Android vẫn bật bình thường
        $androidApi = $this->withHeaders($headers)->getJson('/api/v1/app-features?platform=android');
        $androidApi->assertStatus(200);
        $androidCodes = collect($androidApi->json('data.features'))->pluck('code')->all();
        $this->assertNotContains('admob_banner', $androidCodes);
        $this->assertNotContains('admob_banner_home', $androidCodes);
    }

    public function test_admin_can_update_ad_unit_ids_and_public_api_reflects_immediately(): void
    {
        $page = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.app-feature.index'));
        $page->assertStatus(200)
            ->assertSee('Cấu hình Mã Đơn Vị Quảng Cáo (Ad Unit IDs)');

        $res = $this->actingAs($this->admin, 'admin')
            ->putJson(route('admin.app-feature.update-ad-units'), [
                'ad_units' => [
                    'admob_banner_home' => [
                        'android' => '  ca-app-pub-8355736719031297/1111111111  ',
                        'ios' => 'ca-app-pub-8355736719031297/2222222222',
                    ],
                    'admob_banner_tool' => [
                        'android' => 'ca-app-pub-8355736719031297/3333333333',
                        'ios' => 'ca-app-pub-8355736719031297/4444444444',
                    ],
                    'admob_banner_detail' => [
                        'android' => 'ca-app-pub-8355736719031297/5555555555',
                        'ios' => '',
                    ],
                ],
            ]);

        $res->assertStatus(200)
            ->assertJsonPath('data.admob.android.home', 'ca-app-pub-8355736719031297/1111111111')
            ->assertJsonPath('data.admob.android.tool', 'ca-app-pub-8355736719031297/3333333333')
            ->assertJsonPath('data.admob.android.detail', 'ca-app-pub-8355736719031297/5555555555')
            ->assertJsonPath('data.admob.ios.home', 'ca-app-pub-8355736719031297/2222222222')
            ->assertJsonPath('data.admob.ios.tool', 'ca-app-pub-8355736719031297/4444444444')
            ->assertJsonPath('data.admob.ios.detail', null);

        $headers = ['X-TOKEN-ACCESS' => config('custom_api.X-TOKEN-ACCESS')];
        $apiRes = $this->withHeaders($headers)->getJson('/api/v1/app-features?platform=dev');
        $apiRes->assertStatus(200)
            ->assertJsonPath('data.admob.android.home', 'ca-app-pub-8355736719031297/1111111111')
            ->assertJsonPath('data.admob.android.detail', 'ca-app-pub-8355736719031297/5555555555')
            ->assertJsonPath('data.admob.ios.home', 'ca-app-pub-8355736719031297/2222222222')
            ->assertJsonPath('data.admob.ios.detail', null);
    }

    public function test_update_ad_unit_ids_rejects_app_id_with_tilde_and_malformed_ids_and_unauthorized(): void
    {
        // Dán nhầm App ID (dấu ~) -> phải báo 422
        $this->actingAs($this->admin, 'admin')
            ->putJson(route('admin.app-feature.update-ad-units'), [
                'ad_units' => [
                    'admob_banner_home' => [
                        'android' => 'ca-app-pub-8355736719031297~9517276831',
                        'ios' => 'not-a-valid-id',
                    ],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'ad_units.admob_banner_home.android',
                'ad_units.admob_banner_home.ios',
            ]);

        // Admin không có quyền manageAppFeature -> 403
        $unauthorized = Admin::create([
            'username' => 'no_perm_adunit_' . uniqid(),
            'fullname' => 'No Perm Admin',
            'email' => 'no_perm_adunit_' . uniqid() . '@example.com',
            'phone' => '096' . rand(1000000, 9999999),
            'password' => bcrypt('password123'),
        ]);

        $this->actingAs($unauthorized, 'admin')
            ->putJson(route('admin.app-feature.update-ad-units'), [
                'ad_units' => [
                    'admob_banner_home' => [
                        'android' => 'ca-app-pub-8355736719031297/1111111111',
                    ],
                ],
            ])
            ->assertStatus(403);
    }
}

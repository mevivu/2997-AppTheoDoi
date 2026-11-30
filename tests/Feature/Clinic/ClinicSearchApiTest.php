<?php

namespace Tests\Feature\Clinic;

use App\Enums\ActiveStatus;
use App\Models\Clinic;
use App\Models\ClinicType;
use App\Models\Province;
use App\Models\Ward;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ClinicSearchApiTest extends TestCase
{
    use DatabaseTransactions;

    private function apiHeaders(): array
    {
        return [
            'X-TOKEN-ACCESS' => config('custom_api.X-TOKEN-ACCESS'),
            'Accept' => 'application/json',
        ];
    }

    public function test_search_clinics_supports_multi_field_tokens_and_trimmed_spaces(): void
    {
        $province = Province::query()->firstOrFail();
        $ward = Ward::query()->firstOrFail();
        $clinicType = ClinicType::query()->firstOrFail();

        $uniqueToken = 'ZXQ987123';
        $clinic = Clinic::create([
            'name' => "Phòng khám Nhi {$uniqueToken}",
            'address' => '123 Đường Nguyễn Trãi, Thanh Xuân',
            'hotline' => '0987654321',
            'opening_time' => '08:00:00',
            'closing_time' => '20:00:00',
            'status' => ActiveStatus::Active,
            'clinic_type_id' => $clinicType->id,
            'province_id' => $province->id,
            'ward_id' => $ward->id,
        ]);

        // Tìm kết hợp tên + địa chỉ + nhiều khoảng trắng thừa
        $response = $this->getJson(
            '/api/v1/clinics/search?name=' . urlencode("  {$uniqueToken}   Nguyễn   Trãi  ") . '&limit=10&page=1',
            $this->apiHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('status', 200);

        $clinics = $response->json('data.clinics') ?? [];
        $ids = array_column($clinics, 'id');
        $this->assertContains($clinic->id, $ids);

        // Tìm theo số hotline
        $hotlineRes = $this->getJson(
            '/api/v1/clinics/search?name=' . urlencode("0987654321 {$uniqueToken}"),
            $this->apiHeaders()
        );
        $hotlineRes->assertStatus(200);
        $this->assertContains($clinic->id, array_column($hotlineRes->json('data.clinics') ?? [], 'id'));
    }

    public function test_search_clinics_filters_24h_and_overnight_opening_time(): void
    {
        $province = Province::query()->firstOrFail();
        $ward = Ward::query()->firstOrFail();
        $clinicType = ClinicType::query()->firstOrFail();
        $uniqueToken = 'TIMEWRAP8842';

        $dayClinic = Clinic::create([
            'name' => "PK Ban Ngày {$uniqueToken}",
            'address' => '10 Lê Lợi',
            'hotline' => '0901112223',
            'opening_time' => '08:00:00',
            'closing_time' => '17:30:00',
            'status' => ActiveStatus::Active,
            'clinic_type_id' => $clinicType->id,
            'province_id' => $province->id,
            'ward_id' => $ward->id,
        ]);

        $overnightClinic = Clinic::create([
            'name' => "PK Cấp Cứu Đêm {$uniqueToken}",
            'address' => '20 Hai Bà Trưng',
            'hotline' => '0904445556',
            'opening_time' => '18:00:00',
            'closing_time' => '06:00:00',
            'status' => ActiveStatus::Active,
            'clinic_type_id' => $clinicType->id,
            'province_id' => $province->id,
            'ward_id' => $ward->id,
        ]);

        // 14:30 -> khớp phòng khám ban ngày, không khớp ca đêm
        $afternoonRes = $this->getJson(
            '/api/v1/clinics/search?name=' . urlencode($uniqueToken) . '&opening_time=14:30',
            $this->apiHeaders()
        );
        $afternoonRes->assertStatus(200);
        $afternoonIds = array_column($afternoonRes->json('data.clinics') ?? [], 'id');
        $this->assertContains($dayClinic->id, $afternoonIds);
        $this->assertNotContains($overnightClinic->id, $afternoonIds);

        // 02:15 -> khớp phòng khám mở qua đêm (18:00 -> 06:00), không khớp ca ngày
        $nightRes = $this->getJson(
            '/api/v1/clinics/search?name=' . urlencode($uniqueToken) . '&opening_time=02:15:00',
            $this->apiHeaders()
        );
        $nightRes->assertStatus(200);
        $nightIds = array_column($nightRes->json('data.clinics') ?? [], 'id');
        $this->assertContains($overnightClinic->id, $nightIds);
        $this->assertNotContains($dayClinic->id, $nightIds);
    }

    public function test_search_clinics_handles_legacy_district_id_without_crashing_when_districts_table_absent(): void
    {
        $response = $this->getJson(
            '/api/v1/clinics/search?district_id=999999&limit=10',
            $this->apiHeaders()
        );

        $response->assertStatus(200)
            ->assertJsonPath('status', 200);
        $this->assertIsArray($response->json('data.clinics'));
    }

    public function test_search_clinics_enforces_limit_max_50(): void
    {
        $response = $this->getJson(
            '/api/v1/clinics/search?limit=100',
            $this->apiHeaders()
        );

        $this->assertContains($response->status(), [400, 422]);
    }

    public function test_search_clinics_normalizes_nfd_vietnamese_keyword_to_nfc(): void
    {
        $province = Province::query()->firstOrFail();
        $ward = Ward::query()->firstOrFail();
        $clinicType = ClinicType::query()->firstOrFail();
        $uniqueToken = 'NFCSEARCH991';

        $clinic = Clinic::create([
            'name' => "Bệnh Viện Nhi {$uniqueToken}",
            'address' => '50 Võ Văn Kiệt, Bà Rịa',
            'hotline' => '0911223344',
            'opening_time' => '07:00:00',
            'closing_time' => '19:00:00',
            'status' => ActiveStatus::Active,
            'clinic_type_id' => $clinicType->id,
            'province_id' => $province->id,
            'ward_id' => $ward->id,
        ]);

        // Tạo từ khóa dạng NFD (tổ hợp dấu tách rời như bàn phím macOS/iOS copy-paste)
        $nfdKeyword = \Normalizer::normalize("Bệnh Viện {$uniqueToken}", \Normalizer::FORM_D);
        $response = $this->getJson(
            '/api/v1/clinics/search?name=' . rawurlencode($nfdKeyword) . '&limit=10',
            $this->apiHeaders()
        );

        $response->assertStatus(200);
        $ids = array_column($response->json('data.clinics') ?? [], 'id');
        $this->assertContains($clinic->id, $ids);
    }
}

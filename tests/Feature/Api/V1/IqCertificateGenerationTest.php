<?php

namespace Tests\Feature\Api\V1;

use App\Api\V1\Services\Rating\RatingServiceV2;
use Tests\TestCase;

class IqCertificateGenerationTest extends TestCase
{
    public function test_rating_service_v2_certificate_description_does_not_contain_v2(): void
    {
        $source = file_get_contents(app_path('Api/V1/Services/Rating/RatingServiceV2.php'));
        $this->assertIsString($source);
        $this->assertStringContainsString(
            'Bài kiểm tra IQ nâng cao của',
            $source
        );
        $this->assertStringNotContainsString(
            'Bài kiểm tra IQ nâng cao V2',
            $source
        );
    }

    public function test_certificate_template_has_no_white_background_box_around_logo(): void
    {
        $templatePath = public_path('assets/images/certificate_template.png');
        $this->assertFileExists($templatePath);

        $im = imagecreatefrompng($templatePath);
        $this->assertNotFalse($im);

        $width = imagesx($im);
        $height = imagesy($im);
        $this->assertSame(2541, $width);
        $this->assertSame(1788, $height);

        // Kiểm tra vùng từng chứa ô vuông nền trắng (x=1073..1456, y=198..581):
        // Không còn các pixel nền trắng tinh (255,255,255) như khung icon cũ
        $pureWhiteCount = 0;
        for ($y = 200; $y <= 580; $y += 4) {
            for ($x = 1075; $x <= 1455; $x += 4) {
                $rgb = imagecolorsforindex($im, imagecolorat($im, $x, $y));
                if ($rgb['red'] >= 254 && $rgb['green'] >= 254 && $rgb['blue'] >= 254) {
                    $pureWhiteCount++;
                }
            }
        }
        imagedestroy($im);

        $this->assertSame(
            0,
            $pureWhiteCount,
            'Template vẫn còn vùng nền trắng đặc quanh logo!'
        );
    }

    public function test_create_certificate_generates_valid_jpg_image(): void
    {
        /** @var RatingServiceV2 $service */
        $service = app(RatingServiceV2::class);

        $description = "Đã xuất sắc nhận được kết quả đánh giá trực tuyến\nbằng cách hoàn thành Bài kiểm tra IQ nâng cao của\nCHAMCON360.";
        $relativePath = $service->createCertificate(
            'Nguyễn Minh Huy',
            'IQ: 120',
            $description,
            '2026-12-01 14:00:00'
        );

        $this->assertStringStartsWith('/public/uploads/images/certificates/', $relativePath);
        $this->assertStringEndsWith('.jpg', $relativePath);

        $fullPath = base_path(ltrim($relativePath, '/'));
        try {
            $this->assertFileExists($fullPath);
            $info = getimagesize($fullPath);
            $this->assertNotFalse($info);
            $this->assertSame(2541, $info[0]);
            $this->assertSame(1788, $info[1]);
            $this->assertSame(IMAGETYPE_JPEG, $info[2]);
        } finally {
            if (file_exists($fullPath)) {
                @unlink($fullPath);
            }
        }
    }
}

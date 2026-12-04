<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicTermsAndDisclaimerPageTest extends TestCase
{
    public function test_public_terms_routes_display_full_disclaimer_and_six_sections(): void
    {
        foreach (['/terms', '/dieu-khoan-su-dung', '/privacy-policy?tab=terms'] as $url) {
            $response = $this->get($url);

            $response->assertStatus(200);
            $response->assertSee('Thông Báo Miễn Trừ Trách Nhiệm và Điều Khoản Sử Dụng Ứng Dụng Chăm Con 360');
            $response->assertSee('1. Mục đích sử dụng');
            $response->assertSee('2. Không thay thế tư vấn chuyên môn');
            $response->assertSee('3. Trách nhiệm của cha mẹ khi áp dụng');
            $response->assertSee('4. Hình ảnh và nội dung minh họa');
            $response->assertSee('5. Xác nhận của người sử dụng');
            $response->assertSee('6. Điều khoản sử dụng CHĂM CON 360');
            $response->assertSee('id="tab-terms" class="tab-content active"', false);
        }
    }
}

<?php


namespace Tests\Feature;

use Tests\TestCase;
use Tests\WithUploads;

class RefererRedirectTest extends TestCase
{
    use WithUploads;

    private const REFERER = ['Referer' => 'https://evil.example/page'];

    /** @test */
    public function deleting_with_a_wrong_token_goes_back_to_the_upload()
    {
        $this->createMedia($this->createUploader(), 'media', 'file.txt', 'content');

        $response = $this->post(route('public.delete', ['userCode' => 'abcd1', 'mediaCode' => 'media', 'token' => 'wrong']), [], [], self::REFERER);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('http://localhost/abcd1/media', $response->getHeaderLine('Location'));
    }

    /** @test */
    public function a_client_configuration_without_token_goes_back_to_the_user_page()
    {
        $adminId = (int) $this->createAdminUser();
        $userId = $this->createUploader(['token' => null]);

        foreach (['config.sharex', 'config.script', 'kde_config.script'] as $route) {
            $this->actingAs($userId);
            $response = $this->get(route($route, ['id' => $userId]), [], [], self::REFERER);
            $this->assertSame(route('profile'), $response->getHeaderLine('Location'));

            $this->actingAs($adminId);
            $response = $this->get(route($route, ['id' => $userId]), [], [], self::REFERER);
            $this->assertSame(route('user.edit', ['id' => $userId]), $response->getHeaderLine('Location'));
        }
    }
}

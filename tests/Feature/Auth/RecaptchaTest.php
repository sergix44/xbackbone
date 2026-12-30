<?php


namespace Tests\Feature\Auth;

use Tests\TestCase;

class RecaptchaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createAdminUser();
        $this->updateSetting('recaptcha_enabled', 'on');
        $this->updateSetting('recaptcha_secret_key', 'the-secret');

        stream_wrapper_unregister('https');
        stream_wrapper_register('https', FakeRecaptcha::class);
    }

    protected function tearDown(): void
    {
        stream_wrapper_restore('https');

        parent::tearDown();
    }

    public function answers(): array
    {
        return [
            'verified' => ['{"success": true, "score": 0.9}', true],
            'low score' => ['{"success": true, "score": 0.1}', false],
            'forged or expired token' => ['{"success": false, "error-codes": ["invalid-input-response"]}', false],
            'not a valid answer' => ['Bad gateway', false],
            'service not reachable' => [null, false],
        ];
    }

    /**
     * @test
     * @dataProvider answers
     */
    public function only_a_verified_user_can_login(?string $answer, bool $logged)
    {
        FakeRecaptcha::$answer = $answer;

        $this->post(route('login'), ['username' => 'admin', 'password' => 'admin', 'recaptcha_token' => 'token']);

        $this->assertSame($logged, $_SESSION['logged'] ?? false);
    }

    /** @test */
    public function the_token_cannot_replace_the_secret_of_the_request()
    {
        FakeRecaptcha::$answer = '{"success": true, "score": 0.9}';

        $this->post(route('login'), ['username' => 'admin', 'password' => 'admin', 'recaptcha_token' => 'token&secret=another']);

        parse_str(parse_url(FakeRecaptcha::$url, PHP_URL_QUERY), $query);
        $this->assertSame(['secret' => 'the-secret', 'response' => 'token&secret=another'], $query);
    }
}

/**
 * Answers to the https requests, in place of Google.
 */
class FakeRecaptcha
{
    /** @var string|null */
    public static $answer;

    /** @var string */
    public static $url;

    /** @var resource|null */
    public $context;

    /** @var string */
    private $unread;

    public function stream_open($path)
    {
        self::$url = $path;
        $this->unread = (string) self::$answer;

        return self::$answer !== null;
    }

    public function stream_read($count)
    {
        $chunk = substr($this->unread, 0, $count);
        $this->unread = (string) substr($this->unread, $count);

        return $chunk;
    }

    public function stream_eof()
    {
        return $this->unread === '';
    }

    public function stream_stat()
    {
        return [];
    }
}

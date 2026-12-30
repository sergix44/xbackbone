<?php


namespace Tests\Feature;

use App\Controllers\UpgradeController;
use Tests\TestCase;
use Tests\WithUploads;

class UpgradeTest extends TestCase
{
    use WithUploads;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs((int) $this->createAdminUser());
        $this->cleanDownloads();
    }

    protected function tearDown(): void
    {
        $this->cleanDownloads();
        parent::tearDown();
    }

    /**
     * @test
     * @dataProvider channels
     */
    public function it_installs_the_release_that_was_offered(string $prerelease, string $expected)
    {
        $this->fakeReleases([
            ['4.0.0', false],
            ['4.0.0-RC1', true],
            ['3.99.1-RC1', true],
            ['3.99.0', false],
            [PLATFORM_VERSION, false],
        ]);

        $check = $this->check($prerelease);

        $this->assertTrue($check->upgrade);
        $this->assertSame(lang('new_version_available', [$expected]), $check->message);

        $this->assertUpgradeStopsWith('file_size_no_match', $prerelease);
        $this->assertStringEqualsFile($this->downloadedFile(), $expected);
    }

    public function channels(): array
    {
        return [
            'stable' => ['false', '3.99.0'],
            'prerelease' => ['true', '3.99.1-RC1'],
        ];
    }

    /**
     * @test
     * @dataProvider newMajorReleases
     */
    public function it_never_installs_a_new_major_version(string $tag, bool $isPrerelease)
    {
        $this->fakeReleases([[$tag, $isPrerelease], [PLATFORM_VERSION, false]]);

        foreach (['false', 'true'] as $prerelease) {
            $this->assertFalse($this->check($prerelease)->upgrade);
            $this->assertUpgradeStopsWith('already_latest_version', $prerelease);
            $this->assertFileDoesNotExist($this->downloadedFile());
        }
    }

    public function newMajorReleases(): array
    {
        return [
            ['4.0.0-alpha1', true],
            ['4.0.0-beta1', true],
            ['4.0.0-RC1', true],
            ['4.0.0', false],
            ['4.1.0', false],
        ];
    }

    /**
     * The size of the files never matches, so the upgrade stops after the download, before touching the installation.
     */
    private function fakeReleases(array $releases): void
    {
        $releases = array_map(function ($release) {
            [$tag, $prerelease] = $release;
            $file = $this->fakeAssetPrefix().$tag;
            file_put_contents($file, $tag);

            return (object) [
                'tag_name' => $tag,
                'prerelease' => $prerelease,
                'assets' => [(object) ['browser_download_url' => $file, 'size' => -1]],
            ];
        }, $releases);

        $container = $this->app->getContainer();
        $container->set(UpgradeController::class, new class($container, $releases) extends UpgradeController {
            private $releases;

            public function __construct($container, array $releases)
            {
                parent::__construct($container);
                $this->releases = $releases;
            }

            protected function getApiJson()
            {
                return $this->releases;
            }
        });
    }

    private function check(string $prerelease)
    {
        return json_decode($this->get(route('system.checkForUpdates'), ['prerelease' => $prerelease])->getBody()->getContents());
    }

    private function assertUpgradeStopsWith(string $message, string $prerelease): void
    {
        $response = $this->post(route('system.upgrade'), ['prerelease' => $prerelease]);

        $this->assertSame(route('system'), $response->getHeaderLine('Location'));
        $alerts = $this->app->getContainer()->get('session')->getAlert();
        $this->assertCount(1, $alerts);
        $this->assertContains(lang($message), $alerts[0]);
    }

    private function downloadedFile(): string
    {
        return sys_get_temp_dir().DIRECTORY_SEPARATOR.'xbackbone_update.zip';
    }

    private function fakeAssetPrefix(): string
    {
        return sys_get_temp_dir().DIRECTORY_SEPARATOR.'xbackbone_test_release_';
    }

    private function cleanDownloads(): void
    {
        array_map('unlink', array_filter(array_merge([$this->downloadedFile()], glob($this->fakeAssetPrefix().'*')), 'is_file'));
    }
}

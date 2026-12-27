<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Laravel\Pennant\Feature;
use Sqids\Sqids;
use XBB\Installer\Actions\FinalizeInstallation;
use XBB\Installer\Support\InstallationState;
use XBB\Models\User;

beforeEach(function () {
    $this->originalConnection = config('database.default');

    $this->tempDir = sys_get_temp_dir().'/xbb-finalize-'.uniqid();
    mkdir($this->tempDir);
    mkdir($this->tempDir.'/storage', 0775, true);
    mkdir($this->tempDir.'/uploads', 0775, true);

    // Redirect env + storage writes to the temp dir so the real .env and
    // storage marker are never touched.
    $this->app->useEnvironmentPath($this->tempDir);
    $this->app->useStoragePath($this->tempDir.'/storage');

    // Stub the final optimize step: the real command runs config:cache, which
    // reloads the running config (dropping the runtime "install" connection) and
    // writes a cache file into the real bootstrap/cache. It is a best-effort
    // performance step, irrelevant to what these tests assert.
    Artisan::command('optimize', fn () => 0);

    // Mirror the pre-install runtime, which InstallerServiceProvider skips under
    // tests: Pennant defaults to the array store, and the database store has no
    // features registered on it.
    config(['pennant.default' => 'array']);
    Feature::forgetDrivers();
});

afterEach(function () {
    // FinalizeInstallation switches the default connection to "install"; restore
    // it before RefreshDatabase tears down so its rollback targets the right
    // connection and the in-memory transaction does not leak into later tests.
    config(['database.default' => $this->originalConnection]);
    DB::purge('install');

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($this->tempDir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterator as $file) {
        $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
    }

    @rmdir($this->tempDir);
});

it('performs a full install with sqlite and local storage', function () {
    $payload = [
        'appUrl' => 'https://files.example.com',
        'database' => [
            'driver' => 'sqlite',
            'sqlitePath' => $this->tempDir.'/xbb.db',
        ],
        'storage' => [
            'driver' => 'local',
            'root' => $this->tempDir.'/uploads',
        ],
        'admin' => [
            'name' => 'First Admin',
            'email' => 'admin@example.com',
            'password' => 'password123',
        ],
        'queue' => ['sync' => false],
        'import' => null,
    ];

    $admin = app(FinalizeInstallation::class)($payload);

    // The administrator is created, verified and flagged as admin.
    expect($admin->is_admin)->toBeTrue()
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(User::query()->where('email', 'admin@example.com')->where('is_admin', true)->exists())->toBeTrue()
        ->and(User::query()->count())->toBe(1);

    // The installation marker is written, deactivating the installer.
    expect(InstallationState::isInstalled())->toBeTrue()
        ->and(is_file($this->tempDir.'/storage/installed'))->toBeTrue();

    // The chosen configuration is persisted to the env file.
    $env = file_get_contents($this->tempDir.'/.env');

    // Env::writeVariables() quotes any value that is not purely alphanumeric,
    // so the URL is written double-quoted (phpdotenv reads it back unquoted).
    expect($env)
        ->toContain('APP_INSTALLED=true')
        ->toContain('APP_URL="https://files.example.com"')
        ->toContain('DB_CONNECTION=sqlite')
        ->toContain('SESSION_DRIVER=database')
        ->toContain('QUEUE_CONNECTION=database');

    // Every feature default is materialised into the database under the
    // "global" scope, so the null sentinel never reaches the scope column.
    $features = DB::table('features')->pluck('scope', 'name')->all();

    expect($features)->toHaveKeys(['id-alphabet', 'signup', 'default-theme', 'public-api-docs', 'markdown-remote-images', 'markdown-render-limit'])
        ->and(array_values(array_unique($features)))->toBe(['global']);

    // The Sqids alphabet is locked to a permutation of the default alphabet, so
    // resource codes stay collision-free for the life of the install.
    $alphabet = json_decode(DB::table('features')->where('name', 'id-alphabet')->value('value'));

    expect(mb_strlen($alphabet))->toBe(mb_strlen(Sqids::DEFAULT_ALPHABET))
        ->and(str_split($alphabet))->toEqualCanonicalizing(str_split(Sqids::DEFAULT_ALPHABET));
});

it('locks the id-alphabet on the first install and never changes it on re-run', function () {
    $payload = [
        'appUrl' => 'https://files.example.com',
        'database' => ['driver' => 'sqlite', 'sqlitePath' => $this->tempDir.'/xbb.db'],
        'storage' => ['driver' => 'local', 'root' => $this->tempDir.'/uploads'],
        'admin' => ['name' => 'First Admin', 'email' => 'admin@example.com', 'password' => 'password123'],
        'queue' => ['sync' => false],
        'import' => null,
    ];

    app(FinalizeInstallation::class)($payload);
    $first = DB::table('features')->where('name', 'id-alphabet')->value('value');

    app(FinalizeInstallation::class)($payload);
    $second = DB::table('features')->where('name', 'id-alphabet')->value('value');

    expect($first)->not->toBeNull()
        ->and($second)->toBe($first);
});

it('writes the synchronous queue connection when the operator opts out of a worker', function () {
    $payload = [
        'appUrl' => 'https://files.example.com',
        'database' => ['driver' => 'sqlite', 'sqlitePath' => $this->tempDir.'/xbb.db'],
        'storage' => ['driver' => 'local', 'root' => $this->tempDir.'/uploads'],
        'admin' => ['name' => 'First Admin', 'email' => 'admin@example.com', 'password' => 'password123'],
        'queue' => ['sync' => true],
        'import' => null,
    ];

    app(FinalizeInstallation::class)($payload);

    expect(file_get_contents($this->tempDir.'/.env'))->toContain('QUEUE_CONNECTION=sync');
});

it('is idempotent when re-run with the same administrator email', function () {
    $payload = [
        'appUrl' => 'https://files.example.com',
        'database' => ['driver' => 'sqlite', 'sqlitePath' => $this->tempDir.'/xbb.db'],
        'storage' => ['driver' => 'local', 'root' => $this->tempDir.'/uploads'],
        'admin' => ['name' => 'First Admin', 'email' => 'admin@example.com', 'password' => 'password123'],
        'queue' => ['sync' => false],
        'import' => null,
    ];

    app(FinalizeInstallation::class)($payload);
    app(FinalizeInstallation::class)($payload);

    expect(User::query()->where('email', 'admin@example.com')->count())->toBe(1);
});

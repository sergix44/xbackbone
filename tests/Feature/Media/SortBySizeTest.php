<?php


namespace Tests\Feature\Media;

use App\Database\Repositories\MediaRepository;
use Tests\TestCase;
use Tests\WithUploads;

class SortBySizeTest extends TestCase
{
    use WithUploads;

    /** @test */
    public function a_stored_file_name_is_never_run_as_sql()
    {
        $adminId = (int) $this->createAdminUser();
        $hash = $this->database()->query('SELECT `password` FROM `users` WHERE `id` = ?', $adminId)->fetch()->password;

        $userId = $this->createUploader();
        $mediaId = $this->createMedia($userId, 'real', 'real.txt', 'content');
        $this->tag($mediaId);

        // a file uploaded with an older version, when its name was not checked
        $this->createMedia($userId, 'evil', 'evil.txt', 'x', 'abcd1/x") UNION SELECT 999,1,\'c\',(SELECT `password` FROM `users` WHERE `id` = '.$adminId.'),\'abcd1\'||char(47)||\'real.txt\',1,\'t\',\'u\',\'n\' -- ');

        $this->actingAs($userId);

        foreach ([[], ['tag' => 1], ['search' => 'real']] as $filter) {
            $body = (string) $this->get(route('home'), ['sort' => 'size'] + $filter)->getBody();

            $this->assertStringNotContainsString($hash, $body);
            $this->assertStringContainsString('real.txt', $body);
        }
    }

    /** @test */
    public function the_uploads_are_sorted_filtered_and_limited_to_their_owner()
    {
        $userId = $this->createUploader();
        $otherId = $this->createUploader(['email' => 'other@example.com', 'username' => 'other', 'user_code' => 'vict1', 'token' => 'token_other']);

        $this->tag($this->createMedia($userId, 'small', 'small.txt', '1'));
        $this->createMedia($userId, 'big', 'big.txt', '12345');
        $this->tag($this->createMedia($userId, 'medium', 'medium', '123', 'abcd1/medium'));
        $this->tag($this->createMedia($otherId, 'other', 'other.txt', '1234', 'vict1/other.txt'));

        $this->assertSame(['small.txt', 'medium', 'big.txt'], $this->names($this->query($userId, 'ASC')));
        $this->assertSame(['big.txt', 'medium', 'small.txt'], $this->names($this->query($userId, 'DESC')));
        $this->assertSame(['small.txt', 'medium'], $this->names($this->query($userId, 'ASC')->filterByTag(1)));
        $this->assertSame(['big.txt'], $this->names($this->query($userId, 'ASC')->search('big')));
        $this->assertSame(['medium'], $this->names($this->query($userId, 'ASC')->search('m')->filterByTag(1)->search('med')));

        $this->assertSame(['small.txt', 'medium', 'other.txt', 'big.txt'], $this->names($this->query($userId, 'ASC', true)));
        $this->assertSame(['small.txt', 'medium', 'other.txt'], $this->names($this->query($userId, 'ASC', true)->filterByTag(1)));
        $this->assertSame(['other.txt'], $this->names($this->query($userId, 'ASC', true)->search('other')));
    }

    /** @test */
    public function an_empty_gallery_can_be_sorted_by_size()
    {
        $this->actingAs($this->createUploader());

        $this->assertSame(200, $this->get(route('home'), ['sort' => 'size'])->getStatusCode());
    }

    private function query(int $userId, string $order, bool $admin = false): MediaRepository
    {
        return make(MediaRepository::class, ['isAdmin' => $admin])
            ->withUserId($userId)
            ->orderBy(MediaRepository::ORDER_SIZE, $order);
    }

    private function names(MediaRepository $query): array
    {
        return array_column($query->run(0)->getMedia(), 'filename');
    }

    private function tag(int $mediaId): void
    {
        $this->database()->query('INSERT OR IGNORE INTO `tags`(`id`, `name`) VALUES (1, \'tag\')');
        $this->database()->query('INSERT INTO `uploads_tags`(`upload_id`, `tag_id`) VALUES (?, 1)', $mediaId);
    }
}

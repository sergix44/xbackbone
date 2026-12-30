<?php


namespace Tests\Feature\Media;

use Tests\TestCase;
use Tests\WithUploads;

class OembedTest extends TestCase
{
    use WithUploads;

    /** @test */
    public function the_file_extension_cannot_add_attributes_to_the_embedded_player()
    {
        $this->updateSetting('image_embeds', 'on');
        $this->createMedia($this->createUploader(), 'video', "clip.mp4' onload='alert(1)", "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom", 'abcd1/video');

        $data = json_decode($this->get(route('oembed'), ['url' => 'http://localhost/abcd1/video'])->getBody());

        $this->assertSame('video', $data->type);
        $this->assertStringNotContainsString("' onload='", $data->html);
    }
}

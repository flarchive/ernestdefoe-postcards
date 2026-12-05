<?php

declare(strict_types=1);

namespace ErnestDefoe\Postcards\Tests\integration\api;

use ErnestDefoe\Postcards\Tests\integration\PostcardsTestCase;
use PHPUnit\Framework\Attributes\Test;

class CoverUploadTest extends PostcardsTestCase
{
    #[Test]
    public function a_tag_cover_is_re_encoded_stored_and_replaced(): void
    {
        $first = $this->upload('POST', '/api/tags/1/postcards-cover', 1, $this->png());
        $this->assertSame(200, $first->getStatusCode(), (string) $first->getBody());
        $url = (string) $this->json($first)['data']['attributes']['postcardsCover'];
        $this->assertMatchesRegularExpression('~/postcards-tag-1-[0-9a-f]{12}\.(webp|jpg)$~', $url);
        $path = (string) $this->database()->table('postcards_tags')->where('tag_id', 1)->value('cover_path');
        $this->assertFileExists($this->assetsDir().'/'.$path);

        $second = $this->upload('POST', '/api/tags/1/postcards-cover', 1, $this->png(40, 40));
        $this->assertSame(200, $second->getStatusCode());
        $this->assertFileDoesNotExist($this->assetsDir().'/'.$path, 'The replaced cover is deleted.');

        $removed = $this->send($this->request('DELETE', '/api/tags/1/postcards-cover', ['authenticatedAs' => 1]));
        $this->assertSame(200, $removed->getStatusCode());
        $this->assertNull($this->json($removed)['data']['attributes']['postcardsCover']);
        $this->assertSame(0, $this->database()->table('postcards_tags')->count());
    }

    #[Test]
    public function a_file_that_is_not_an_image_is_refused_whatever_its_name(): void
    {
        $fake = $this->upload('POST', '/api/tags/1/postcards-cover', 1, '<?php echo "hi";', 'cover.png');
        $this->assertSame(422, $fake->getStatusCode());

        $svg = $this->upload('POST', '/api/forums/postcards-default-cover', 1, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'cover.png');
        $this->assertSame(422, $svg->getStatusCode());
    }

    #[Test]
    public function the_default_cover_reaches_the_forum(): void
    {
        $response = $this->upload('POST', '/api/forums/postcards-default-cover', 1, $this->png());
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $url = $this->json($response)['meta']['url'];

        $this->assertSame($url, $this->json($this->get('/api'))['data']['attributes']['postcards']['defaultCover']);

        $this->send($this->request('DELETE', '/api/forums/postcards-default-cover', ['authenticatedAs' => 1]));
        $this->assertNull($this->json($this->get('/api'))['data']['attributes']['postcards']['defaultCover']);
    }

    private function assetsDir(): string
    {
        return $this->app()->getContainer()->make(\Flarum\Foundation\Paths::class)->public.'/assets';
    }
}

<?php

declare(strict_types=1);

namespace ErnestDefoe\Postcards\Tests\integration;

use Carbon\Carbon;
use Flarum\Tags\Tag;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use Laminas\Diactoros\Stream;
use Laminas\Diactoros\UploadedFile;
use Psr\Http\Message\ResponseInterface;

/**
 * Members: 1 admin, 2 member, 3 another member. Tag 1 "General".
 */
abstract class PostcardsTestCase extends TestCase
{
    protected const BROWSER = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

    /** @var list<string> */
    protected array $alsoEnable = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->extension('flarum-tags', 'flarum-markdown', ...$this->alsoEnable, ...['ernestdefoe-postcards']);

        $this->prepareDatabase([
            User::class => [
                ['id' => 2, 'username' => 'member', 'email' => 'member@machine.local', 'is_email_confirmed' => 1, 'password' => 'x', 'joined_at' => Carbon::now()->subYear()],
                ['id' => 3, 'username' => 'other', 'email' => 'other@machine.local', 'is_email_confirmed' => 1, 'password' => 'x', 'joined_at' => Carbon::now()->subYear()],
            ],
            // No flood wait between the posts a test writes.
            'group_permission' => [['group_id' => 3, 'permission' => 'postWithoutThrottle']],
            Tag::class => [['id' => 1, 'name' => 'General', 'slug' => 'general', 'position' => 0, 'color' => '#5aa47e']],
        ]);
    }

    /** @return array<string, mixed> */
    protected function json(ResponseInterface $response): array
    {
        $decoded = json_decode((string) $response->getBody(), true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function get(string $path, ?int $as = null, array $query = [], string $agent = self::BROWSER): ResponseInterface
    {
        return $this->send(
            $this->request('GET', $path, $as ? ['authenticatedAs' => $as] : [])
                ->withQueryParams($query)
                ->withHeader('User-Agent', $agent)
        );
    }

    protected function start(int $as, string $title, string $content): int
    {
        $response = $this->send($this->request('POST', '/api/discussions', ['authenticatedAs' => $as, 'json' => ['data' => [
            'type' => 'discussions',
            'attributes' => ['title' => $title, 'content' => $content],
            'relationships' => ['tags' => ['data' => [['type' => 'tags', 'id' => '1']]]],
        ]]]));
        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());

        return (int) $this->json($response)['data']['id'];
    }

    /** @return array<string, mixed>|null the discussion's `postcards` as the list sends it */
    protected function cardInList(int $discussionId, ?int $as = null): ?array
    {
        foreach ($this->json($this->get('/api/discussions', $as))['data'] ?? [] as $row) {
            if ((int) $row['id'] === $discussionId) {
                return $row['attributes']['postcards'] ?? null;
            }
        }

        return null;
    }

    protected function upload(string $method, string $path, int $as, string $bytes, string $name = 'cover.png'): ResponseInterface
    {
        $stream = new Stream('php://temp', 'wb+');
        $stream->write($bytes);
        $stream->rewind();

        return $this->send(
            $this->request($method, $path, ['authenticatedAs' => $as])
                ->withUploadedFiles(['cover' => new UploadedFile($stream, strlen($bytes), UPLOAD_ERR_OK, $name, 'image/png')])
        );
    }

    protected function png(int $w = 80, int $h = 45): string
    {
        $image = imagecreatetruecolor($w, $h);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 200, 120, 40));
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}

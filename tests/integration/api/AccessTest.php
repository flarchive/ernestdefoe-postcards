<?php

declare(strict_types=1);

namespace ErnestDefoe\Postcards\Tests\integration\api;

use ErnestDefoe\Postcards\Tests\integration\PostcardsTestCase;
use Flarum\Api\Client;
use Flarum\User\Guest;
use PHPUnit\Framework\Attributes\Test;

/**
 * Every write is admin-only: guests get 401, members 403. Guests are sent
 * through Flarum's API client so the endpoint's own check answers (over HTTP a
 * session-less write stops at the CSRF check first).
 */
class AccessTest extends PostcardsTestCase
{
    #[Test]
    public function tools_and_covers_refuse_guests_and_members(): void
    {
        $writes = [
            ['POST', '/api/discussions/postcards-rebuild'],
            ['POST', '/api/discussions/postcards-import-views'],
            ['POST', '/api/forums/postcards-default-cover'],
            ['DELETE', '/api/forums/postcards-default-cover'],
            ['POST', '/api/tags/1/postcards-cover'],
            ['DELETE', '/api/tags/1/postcards-cover'],
        ];

        foreach ($writes as [$method, $path]) {
            $guest = $this->app()->getContainer()->make(Client::class)->withActor(new Guest())->withErrorHandling();
            $this->assertSame(401, $guest->send($method, substr($path, 4))->getStatusCode(), "guest $method $path");
            $this->assertSame(403, $this->send($this->request($method, $path, ['authenticatedAs' => 2]))->getStatusCode(), "member $method $path");
        }
    }

    #[Test]
    public function only_admins_change_a_tags_settings(): void
    {
        $body = ['json' => ['data' => ['type' => 'tags', 'id' => '1', 'attributes' => ['postcardsLayout' => 'wide']]]];

        $member = $this->send($this->request('PATCH', '/api/tags/1', ['authenticatedAs' => 2] + $body));
        $this->assertContains($member->getStatusCode(), [403, 404]);

        $admin = $this->send($this->request('PATCH', '/api/tags/1', ['authenticatedAs' => 1] + $body));
        $this->assertSame(200, $admin->getStatusCode(), (string) $admin->getBody());
        $this->assertSame('wide', $this->json($admin)['data']['attributes']['postcardsLayout']);
        $this->assertSame('wide', $this->json($this->get('/api/tags'))['data'][0]['attributes']['postcardsLayout']);

        $bad = $this->send($this->request('PATCH', '/api/tags/1', ['authenticatedAs' => 1, 'json' => ['data' => ['type' => 'tags', 'id' => '1', 'attributes' => ['postcardsLayout' => 'zigzag']]]]));
        $this->assertSame(422, $bad->getStatusCode());

        // Back to the default: the row goes away rather than holding nothing.
        $this->send($this->request('PATCH', '/api/tags/1', ['authenticatedAs' => 1, 'json' => ['data' => ['type' => 'tags', 'id' => '1', 'attributes' => ['postcardsLayout' => null]]]]));
        $this->assertSame(0, $this->database()->table('postcards_tags')->count());
    }

    #[Test]
    public function the_rebuild_queues_for_an_admin(): void
    {
        $response = $this->send($this->request('POST', '/api/discussions/postcards-rebuild', ['authenticatedAs' => 1]));
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        // No views extension here, so there's nothing to import.
        $import = $this->send($this->request('POST', '/api/discussions/postcards-import-views', ['authenticatedAs' => 1]));
        $this->assertSame(422, $import->getStatusCode(), (string) $import->getBody());
    }
}

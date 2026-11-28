<?php

declare(strict_types=1);

namespace ErnestDefoe\Postcards\Tests\integration\api;

use Carbon\Carbon;
use ErnestDefoe\Postcards\Card;
use ErnestDefoe\Postcards\Cover\UploadResolver;
use ErnestDefoe\Postcards\Extend\FirstBuild;
use ErnestDefoe\Postcards\Tests\integration\PostcardsTestCase;
use Flarum\Extension\ExtensionManager;
use PHPUnit\Framework\Attributes\Test;

/** fof/upload pictures stored only by uuid get their file's URL and size. */
class FofUploadTest extends PostcardsTestCase
{
    protected array $alsoEnable = ['fof-upload'];

    #[Test]
    public function the_build_on_enable_resolves_pictures_stored_by_uuid(): void
    {
        $id = $this->start(2, 'Upload', 'Words');
        $uuid = '0f8fad5b-d9cb-469f-a165-70867728950e';
        $this->database()->table('fof_upload_files')->insert([
            'actor_id' => 2, 'base_name' => 'a.png', 'url' => 'https://cdn.test/a.png', 'type' => 'image/png', 'size' => 10,
            'uuid' => $uuid, 'image_width' => 640, 'image_height' => 480, 'created_at' => Carbon::now(),
        ]);
        $postId = (int) $this->database()->table('discussions')->where('id', $id)->value('first_post_id');
        $this->database()->table('posts')->where('id', $postId)->update(['content' => '<r><UPL-IMAGE-PREVIEW uuid="'.$uuid.'"/> hi</r>']);
        Card::query()->delete();

        // As in the request that enables Postcards: its own binding isn't there yet.
        $container = $this->app()->getContainer();
        $container->offsetUnset(UploadResolver::class);
        (new FirstBuild())->onEnable($container, $container->make(ExtensionManager::class)->getExtension('ernestdefoe-postcards'));

        $card = Card::query()->find($id);
        $this->assertSame(['image', 'https://cdn.test/a.png', 640, 480], [$card?->kind, $card?->url, $card?->width, $card?->height]);
    }
}

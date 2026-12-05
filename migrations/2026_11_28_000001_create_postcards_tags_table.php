<?php

declare(strict_types=1);

use ErnestDefoe\Postcards\Cover\CoverStore;
use ErnestDefoe\Postcards\TagStyles;
use Flarum\Database\Migration;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

/*
 * Postcards' settings for one tag: its uploaded cover, when the cover is used,
 * and whether the tag shows cards and in which layout (null = the forum's).
 *
 * No foreign key to `tags`: flarum/tags is optional, and its table may not
 * exist. A deleted tag's row is removed by the Tags\Event\Deleting listener.
 */
$create = Migration::createTable('postcards_tags', function (Blueprint $table): void {
    $table->unsignedInteger('tag_id')->primary();
    $table->string('cover_path', 100)->nullable();
    // empty = only when the discussion has no picture or video; always = instead of it
    $table->string('cover_mode', 8)->default('empty');
    // on | off | null (inherit)
    $table->string('cards', 8)->nullable();
    // grid | masonry | wide | null (inherit)
    $table->string('layout', 8)->nullable();
});

return [
    'up' => $create['up'],
    // Purging the extension deletes the cover files it stored, their cached map, then the table.
    'down' => function (Builder $schema) use ($create): void {
        CoverStore::purge(resolve(Factory::class));
        resolve(Cache::class)->forget(TagStyles::CACHE_KEY);
        $create['down']($schema);
    },
];

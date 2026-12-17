<?php

declare(strict_types=1);

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

/*
 * One row per discussion: the cover picked from its first post, a plain-text
 * excerpt, and the built-in view count. A companion table, never columns on
 * `discussions`, so core's table is exactly core's.
 */
return Migration::createTable('postcards_cards', function (Blueprint $table): void {
    $table->unsignedInteger('discussion_id')->primary();
    // image | video | none
    $table->string('kind', 8)->default('none');
    $table->text('url')->nullable();
    $table->unsignedInteger('width')->nullable();
    $table->unsignedInteger('height')->nullable();
    $table->string('excerpt', 320)->nullable();
    $table->unsignedInteger('view_count')->default(0);
    $table->dateTime('updated_at')->nullable();

    $table->foreign('discussion_id')->references('id')->on('discussions')->cascadeOnDelete();
});

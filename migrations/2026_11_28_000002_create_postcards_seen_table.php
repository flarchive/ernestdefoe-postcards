<?php

declare(strict_types=1);

use Flarum\Database\Migration;
use Illuminate\Database\Schema\Blueprint;

/*
 * Who opened which discussion in the last half hour, so a reload doesn't count
 * twice. `viewer` is "u<id>" for a member or a salted hash for a guest: no IP
 * address or user agent is ever stored. Rows older than an hour are pruned
 * by the scheduled postcards:prune command.
 */
return Migration::createTable('postcards_seen', function (Blueprint $table): void {
    $table->unsignedInteger('discussion_id');
    $table->string('viewer', 40);
    $table->dateTime('seen_at');

    $table->primary(['discussion_id', 'viewer']);
    $table->index('seen_at');
});

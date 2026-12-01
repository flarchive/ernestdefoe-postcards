<?php

declare(strict_types=1);

use Flarum\Database\Migration;

// The salt guests' viewer hashes are made with: random per forum, never sent to a browser.
return Migration::addSettings([
    'ernestdefoe-postcards.salt' => bin2hex(random_bytes(16)),
]);

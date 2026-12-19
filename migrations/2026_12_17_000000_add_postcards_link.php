<?php

declare(strict_types=1);

use Flarum\Database\Migration;

// The first link of a first post that has no picture or video: a card can show
// that page's preview image (datlechin/flarum-link-preview).
return Migration::addColumns('postcards_cards', [
    'link' => ['string', 'length' => 2000, 'nullable' => true],
]);

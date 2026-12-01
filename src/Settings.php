<?php

namespace ErnestDefoe\Postcards;

/**
 * Every Postcards setting the forum reads, and how it is sent. The defaults
 * are registered once, in extend.php (as literals: extend.php must not read
 * this class at load time, or it fatals every request while a deploy is
 * mid-way through updating composer).
 */
final class Settings
{
    public const PREFIX = 'ernestdefoe-postcards.';

    /** key => how the forum gets it: string, int or bool ('1' / '0' stored). */
    public const KEYS = [
        'layout' => 'string',
        'masonry_order' => 'string',
        'columns' => 'int',
        'ratio' => 'string',
        'excerpt' => 'int',
        'avatar' => 'bool',
        'featured' => 'string',
        'show_index' => 'bool',
        'show_tags' => 'bool',
        'show_following' => 'bool',
        'show_search' => 'bool',
        'show_user' => 'bool',
        'toggle' => 'bool',
        'foot_replies' => 'bool',
        'foot_views' => 'bool',
        'foot_last' => 'bool',
    ];
}

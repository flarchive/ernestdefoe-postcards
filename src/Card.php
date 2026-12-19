<?php

namespace ErnestDefoe\Postcards;

use Carbon\Carbon;
use Flarum\Database\AbstractModel;

/**
 * A discussion's card: the cover picked from its first post, its excerpt and
 * its built-in view count. Keyed on the discussion id.
 *
 * @property int $discussion_id
 * @property string $kind image | video | none
 * @property string|null $url
 * @property int|null $width
 * @property int|null $height
 * @property string|null $excerpt
 * @property string|null $link the first link, on a card with no picture or video
 * @property int $view_count
 * @property Carbon|null $updated_at
 */
class Card extends AbstractModel
{
    protected $table = 'postcards_cards';

    protected $primaryKey = 'discussion_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['discussion_id', 'kind', 'url', 'width', 'height', 'excerpt', 'link', 'view_count', 'updated_at'];

    protected $casts = [
        'discussion_id' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'view_count' => 'integer',
        'updated_at' => 'datetime',
    ];
}

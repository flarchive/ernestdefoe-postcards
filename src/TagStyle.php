<?php

namespace ErnestDefoe\Postcards;

use Flarum\Database\AbstractModel;

/**
 * Postcards' settings for one tag. Keyed on the tag id.
 *
 * @property int $tag_id
 * @property string|null $cover_path a file on the flarum-assets disk
 * @property string $cover_mode empty | always
 * @property string|null $cards on | off | null (the forum's setting)
 * @property string|null $layout grid | masonry | wide | null (the forum's setting)
 */
class TagStyle extends AbstractModel
{
    public const MODES = ['empty', 'always'];

    public const CARDS = ['on', 'off'];

    public const LAYOUTS = ['grid', 'masonry', 'wide'];

    protected $table = 'postcards_tags';

    protected $primaryKey = 'tag_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['tag_id', 'cover_path', 'cover_mode', 'cards', 'layout'];

    protected $casts = ['tag_id' => 'integer'];

    protected $attributes = ['cover_mode' => 'empty'];

    /** A row that says nothing different from the defaults. */
    public function isEmpty(): bool
    {
        return $this->cover_path === null && $this->cover_mode === 'empty' && $this->cards === null && $this->layout === null;
    }
}

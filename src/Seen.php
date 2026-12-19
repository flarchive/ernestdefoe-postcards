<?php

namespace ErnestDefoe\Postcards;

use Carbon\Carbon;
use Flarum\Database\AbstractModel;

/**
 * One viewer's last counted view of one discussion. Only ever written and
 * pruned through queries; never loaded as a model.
 *
 * @property int $discussion_id
 * @property string $viewer
 * @property Carbon $seen_at
 */
class Seen extends AbstractModel
{
    protected $table = 'postcards_seen';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['discussion_id', 'viewer', 'seen_at'];
}

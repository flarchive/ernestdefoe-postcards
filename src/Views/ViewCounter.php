<?php

namespace ErnestDefoe\Postcards\Views;

use Carbon\Carbon;
use ErnestDefoe\Postcards\Card;
use ErnestDefoe\Postcards\Seen;
use Flarum\Discussion\Discussion;
use Flarum\Http\RequestUtil;
use Flarum\Settings\SettingsRepositoryInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * The built-in view counter. Only registered while no views extension is
 * enabled (extend.php), so there is never a second counter running.
 *
 * One view per viewer per discussion per half hour. Members are known by id;
 * a guest by a salted hash of IP address and browser, which is stored instead
 * of either. Crawlers and the discussion's author don't count.
 */
class ViewCounter
{
    public const WINDOW_MINUTES = 30;

    /** The same crawler list as Vantage: anything that isn't a person reading. */
    private const BOTS = '/bot|crawl|spider|slurp|archiver|scrape|headless|lighthouse|pagespeed|preview|monitor|uptime|curl|wget|python|httpclient|okhttp|java\/|go-http|axios|node-fetch|phantom|facebookexternalhit|facebookcatalog|embedly/i';

    public function __construct(private SettingsRepositoryInterface $settings)
    {
    }

    public function count(Discussion $discussion, ServerRequestInterface $request): void
    {
        // Cards that don't show the count don't need it kept: no write per visit.
        if ($this->settings->get('ernestdefoe-postcards.foot_views') === '0') {
            return;
        }

        $actor = RequestUtil::getActor($request);
        $agent = $request->getHeaderLine('User-Agent');

        if (($actor->id && $actor->id === $discussion->user_id) || ! str_contains($agent, 'Mozilla/') || preg_match(self::BOTS, $agent)) {
            return;
        }

        $viewer = $actor->isGuest()
            ? 'g'.substr(hash('sha256', $this->settings->get('ernestdefoe-postcards.salt').'|'.$request->getAttribute('ipAddress').'|'.$agent), 0, 32)
            : 'u'.$actor->id;

        if ($this->firstInWindow((int) $discussion->id, $viewer)) {
            $this->increment((int) $discussion->id);
        }
    }

    /**
     * Either an old view is renewed or a new one is inserted; two requests
     * racing for the same viewer can't both win the insert.
     */
    private function firstInWindow(int $discussionId, string $viewer): bool
    {
        $now = Carbon::now();

        $renewed = Seen::query()
            ->where('discussion_id', $discussionId)
            ->where('viewer', $viewer)
            ->where('seen_at', '<', $now->copy()->subMinutes(self::WINDOW_MINUTES))
            ->update(['seen_at' => $now]);

        if ($renewed > 0) {
            return true;
        }

        return Seen::query()->insertOrIgnore(['discussion_id' => $discussionId, 'viewer' => $viewer, 'seen_at' => $now]) > 0;
    }

    /** One indexed UPDATE; the row is created if the discussion has no card yet. */
    private function increment(int $discussionId): void
    {
        if (Card::query()->whereKey($discussionId)->increment('view_count') === 0) {
            Card::query()->insertOrIgnore(['discussion_id' => $discussionId, 'kind' => 'none', 'view_count' => 1]);
        }
    }
}

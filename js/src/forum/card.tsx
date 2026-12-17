import app from 'flarum/forum/app';
import type Component from 'flarum/common/Component';
import Link from 'flarum/common/components/Link';
import Avatar from 'flarum/common/components/Avatar';
import Icon from 'flarum/common/components/Icon';
import username from 'flarum/common/helpers/username';
import humanTime from 'flarum/common/helpers/humanTime';
import listItems from 'flarum/common/helpers/listItems';
import highlight from 'flarum/common/helpers/highlight';
import abbreviateNumber from 'flarum/common/utils/abbreviateNumber';
import { truncate } from 'flarum/common/utils/string';
import type DiscussionListItem from 'flarum/forum/components/DiscussionListItem';
import type Discussion from 'flarum/common/models/Discussion';
import type Mithril from 'mithril';
import { cardOf, config, type Layout, type PostcardsConfig } from './config';
import { coverFor, type Cover } from './cover';
import shortAgo from './shortAgo';

/** Info items the card draws elsewhere (footer, excerpt) or not at all. */
const DROPPED_INFO = ['terminalPost', 'excerpt', 'discussion-views', 'views', 'viewCount'];

/**
 * The card drawn inside core's DiscussionListItem, in place of its row content.
 * It reuses the item's own lists (badges, info, stats), so what other
 * extensions add there (tags, best answer, polls…) shows on the card too.
 *
 * A plain function, not a component: it is called, never used as a JSX tag.
 */
export default function cardView(item: DiscussionListItem, layout: Layout): Mithril.Children {
  const cfg = config() as PostcardsConfig;
  const discussion = item.attrs.discussion;
  const href = app.route.discussion(discussion, item.getJumpTo());
  const info = item.infoItems();

  DROPPED_INFO.forEach((key) => info.has(key) && info.remove(key));

  return (
    <div className="Postcard Slidable-content">
      {coverView(item, coverFor(discussion, layout), layout)}
      <div className="Postcard-body">
        {authorView(discussion, cfg)}
        <h2 className="Postcard-title">
          <Link href={href} className="Postcard-link">
            {highlight(discussion.title(), item.highlightRegExp)}
          </Link>
        </h2>
        {info.isEmpty() ? null : <ul className="Postcard-info">{listItems(info.toArray())}</ul>}
        {excerptView(item, cfg)}
        {footView(item, cfg)}
      </div>
    </div>
  );
}

function coverView(item: DiscussionListItem, cover: Cover, layout: Layout): Mithril.Children {
  const discussion = item.attrs.discussion;
  const style: Record<string, string> = {};

  if (cover.tag) style['--postcard-tag'] = cover.tag.color() || '';
  if (layout === 'masonry' && cover.url && cover.width && cover.height) {
    // The picture's own shape, but never taller than 2:3 or wider than 5:2.
    style['aspect-ratio'] = String(Math.min(2.5, Math.max(2 / 3, cover.width / cover.height)));
  }

  return (
    <div className={'Postcard-cover' + (cover.url ? '' : ' Postcard-cover--panel')} style={style}>
      <span
        className={
          'Postcard-panel ' +
          (lightText(cover.tag?.color() || app.forum.attribute<string>('themePrimaryColor')) ? 'Postcard-panel--onDark' : 'Postcard-panel--onLight')
        }
        // ernestdefoe/livery publishes --tag-text on [data-tag-vars="<slug>"]; the panel uses it when present.
        data-tag-vars={cover.tag ? cover.tag.slug() : undefined}
        aria-hidden="true"
      >
        <span className="Postcard-letter">{Array.from(discussion.title().trim())[0]?.toUpperCase()}</span>
        {cover.tag ? <span className="Postcard-tagName">{cover.tag.name()}</span> : null}
      </span>
      {cover.url ? (
        <img
          className="Postcard-img"
          src={cover.url}
          alt=""
          loading="lazy"
          decoding="async"
          width={cover.width ?? undefined}
          height={cover.height ?? undefined}
          onload={cover.width && cover.height ? undefined : sizeFromImage}
          onerror={brokenImage}
        />
      ) : null}
      {cover.video && config()?.play_badge !== false ? (
        <span className="Postcard-play" aria-hidden="true">
          <Icon name="fas fa-play" />
        </span>
      ) : null}
      {item.badgesView()}
    </div>
  );
}

/**
 * White text on the panel unless its color is light. A fixed threshold, not
 * core's isDark(): that one reads a CSS property dark mode changes, and the
 * panel's color is the tag's in every theme.
 */
function lightText(hex: string | null | undefined): boolean {
  const value = (hex || '').replace('#', '');
  const full = value.length === 3 ? value.replace(/./g, (c) => c + c) : value;

  if (!/^[0-9a-f]{6}$/i.test(full)) return true;

  const [r, g, b] = [0, 2, 4].map((i) => parseInt(full.slice(i, i + 2), 16));

  return (r * 299 + g * 587 + b * 114) / 1000 < 160;
}

/**
 * A picture stored without its size: the cover waits at 4:3, then takes the
 * picture's own shape (within 2:3 and 5:2) once it has loaded.
 */
function sizeFromImage(event: Event & { redraw?: boolean }) {
  const img = event.currentTarget as HTMLImageElement;

  event.redraw = false;
  if (img.naturalWidth && img.naturalHeight && img.parentElement) {
    img.parentElement.style.setProperty('--postcard-natural', String(Math.min(2.5, Math.max(2 / 3, img.naturalWidth / img.naturalHeight))));
  }
}

/** A picture that won't load leaves the tag-color panel showing, never a broken image. */
function brokenImage(event: Event & { redraw?: boolean }) {
  const img = event.currentTarget as HTMLImageElement;

  event.redraw = false;
  img.hidden = true;
  img.parentElement?.classList.add('Postcard-cover--panel', 'Postcard-cover--broken');
}

function authorView(discussion: Discussion, cfg: PostcardsConfig): Mithril.Children {
  const user = discussion.user();
  const avatar = <Avatar user={user || null} />;

  // With avatar_link the avatar is no link of its own, so a click on it falls
  // through to the card's link and opens the discussion.
  return (
    <div className={'Postcard-author' + (cfg.avatar ? '' : ' Postcard-author--inline')}>
      {user && !cfg.avatar_link ? (
        <Link className="Postcard-avatar" href={app.route.user(user)}>
          {avatar}
        </Link>
      ) : (
        <span className="Postcard-avatar Postcard-avatar--plain">{avatar}</span>
      )}
      <span className="Postcard-who">
        <span className="Postcard-name">{username(user)}</span>
        {cfg.show_started && discussion.createdAt() ? (
          <span className="Postcard-started">
            {' '}
            {app.translator.trans('ernestdefoe-postcards.forum.card.started', { ago: humanTime(discussion.createdAt() as Date) })}
          </span>
        ) : null}
      </span>
    </div>
  );
}

function excerptView(item: DiscussionListItem, cfg: PostcardsConfig): Mithril.Children {
  const discussion = item.attrs.discussion;

  if (item.attrs.params.q) {
    const post = item.attrs.post || discussion.mostRelevantPost();
    const text = post && post.contentType() === 'comment' ? post.contentPlain() : null;

    return text ? <p className="Postcard-excerpt">{highlight(text, item.highlightRegExp, 175)}</p> : null;
  }

  // "Unread sticky discussions" follows Flarum's Sticky: an excerpt only on a
  // sticky discussion the member has never read.
  if (cfg.excerpt_on === 'sticky' && !(discussion.attribute('isSticky') && !discussion.lastReadPostNumber())) return null;

  const excerpt = cardOf(discussion)?.excerpt;

  return excerpt && cfg.excerpt > 0 ? <p className="Postcard-excerpt">{truncate(excerpt, cfg.excerpt)}</p> : null;
}

function footView(item: DiscussionListItem, cfg: PostcardsConfig): Mithril.Children {
  const discussion = item.attrs.discussion;
  const views = cfg.foot_views ? viewCount(discussion) : null;
  const last = discussion.lastPostedUser();
  const showLast = cfg.foot_last && last && (discussion.replyCount() ?? 0) > 0;
  const Strip = participantStrip(discussion);

  return (
    <div className="Postcard-foot">
      {cfg.foot_replies ? item.statsItems().toArray() : null}
      {views !== null ? (
        <span className="Postcard-views" title={app.translator.trans('ernestdefoe-postcards.forum.card.views', { count: views }, true)}>
          <Icon name="far fa-eye" /> {abbreviateNumber(views)}
        </span>
      ) : null}
      <span className="Postcard-spacer" />
      {Strip ? <Strip discussion={discussion} placement="inline" /> : null}
      {showLast && !Strip ? (
        <span className="Postcard-last">
          <Avatar user={last} className="Postcard-mini" /> <span className="Postcard-lastName">{username(last)}</span>
          {' · '}
          {shortAgo(discussion.lastPostedAt())}
        </span>
      ) : null}
      {/* The reply count already marks an unread discussion, as in Flarum's list. */}
      {discussion.isUnread() && !cfg.foot_replies ? <span className="Postcard-unreadDot" aria-hidden="true" /> : null}
    </div>
  );
}

/**
 * ernestdefoe/discussion-participants' avatar strip, when that extension is
 * enabled and has participants for this discussion. It takes the place of
 * "who replied last" (the strip already shows everyone who posted).
 */
type ParticipantStrip = typeof Component & { shouldShow?(discussion: Discussion): boolean };

function participantStrip(discussion: Discussion): ParticipantStrip | null {
  if (!('ernestdefoe-discussion-participants' in flarum.extensions)) return null;

  // The registry returns the module's default export: the component itself.
  const Strip = flarum.reg.get('ernestdefoe-discussion-participants', 'forum/components/ParticipantStrip') as ParticipantStrip | undefined;

  return Strip?.shouldShow?.(discussion) ? Strip : null;
}

/**
 * The views extension's own number when one is enabled (its counter runs and
 * Postcards' doesn't), otherwise Postcards' built-in count.
 */
function viewCount(discussion: Discussion): number | null {
  if ('fof-discussion-views' in flarum.extensions) return discussion.attribute<number | undefined>('views') ?? null;
  if ('michaelbelgium-discussion-views' in flarum.extensions) return discussion.attribute<number | undefined>('viewCount') ?? null;

  return cardOf(discussion)?.views ?? null;
}

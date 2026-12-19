import type Discussion from 'flarum/common/models/Discussion';
import { config, cardOf, type CardData, type Layout } from './config';
import type Tag from 'ext:flarum/tags/common/models/Tag';
import { linkImage } from './linkPreview';

/** What the top of a card shows. `url` null means the tag-color panel. */
export interface Cover {
  url: string | null;
  width: number | null;
  height: number | null;
  video: boolean;
  tag: Tag | null;
}

/**
 * The discussion's tags in the order covers are looked for: the most specific
 * primary tag first (a child before its parent), then secondary tags.
 */
export function orderedTags(discussion: Discussion): Tag[] {
  const tags = ((discussion as unknown as { tags?: () => (Tag | undefined)[] | false }).tags?.() || []).filter((tag): tag is Tag => !!tag);
  const rank = (tag: Tag) => (tag.position() === null ? 2 : tag.parent() ? 0 : 1);

  return tags
    .map((tag, index) => ({ tag, index }))
    .sort((a, b) => rank(a.tag) - rank(b.tag) || a.index - b.index)
    .map(({ tag }) => tag);
}

/**
 * Picks the cover, in this order:
 *
 * 1. a tag set to "always": the admin asked for one look for that tag;
 * 2. the Marquee title the discussion is linked to: the movie, show, game,
 *    book or album it is about, chosen on purpose, where a picture in the post
 *    is often just one of several;
 * 3. the post's own first picture or video;
 * 4. the preview image of the page the post links to, when link preview
 *    covers are on (linkPreview.ts);
 * 5. the tag's Postcards cover, its Tag Covers banner, the forum's default
 *    cover, and finally the tag-color panel.
 *
 * A video keeps its play badge whatever picture stands in for it.
 */
export function coverFor(discussion: Discussion, layout: Layout): Cover {
  const card: CardData | null = cardOf(discussion);
  const tags = orderedTags(discussion);
  const tag = tags[0] ?? null;
  const video = card?.kind === 'video';
  const styled = tags.find((t) => t.attribute<string | null>('postcardsCover'));
  const tagCover = styled?.attribute<string>('postcardsCover') ?? null;

  if (styled && tagCover && styled.attribute<string>('postcardsCoverMode') === 'always') {
    return { url: tagCover, width: null, height: null, video, tag };
  }

  const marquee = marqueeArt(discussion, layout);

  if (marquee) {
    return { ...marquee, video, tag };
  }

  if (card?.url) {
    return { url: card.url, width: card.width, height: card.height, video, tag };
  }

  const preview = card?.kind === 'none' && card.link ? linkImage(card.link) : null;

  if (preview) {
    return { url: preview, width: null, height: null, video, tag };
  }

  return { url: tagCover ?? tagCoversBanner(tags) ?? config()?.defaultCover ?? null, width: null, height: null, video, tag };
}

/** ernestdefoe/tag-covers' banner, when that extension is enabled: it is already on the tag. */
function tagCoversBanner(tags: Tag[]): string | null {
  if (!('ernestdefoe-tag-covers' in flarum.extensions)) return null;

  return tags.map((t) => t.attribute<string | null>('coverUrl')).find((url): url is string => !!url) ?? null;
}

type PosterUrl = (path: string, size: string) => string | null;
type MarqueeMedia = { kind(): string; poster(): string | null };

/**
 * The art of the title a discussion is linked to with ernestdefoe/marquee,
 * when that extension is enabled. Marquee includes the title with every list
 * request, and exports posterUrl for companion extensions; nothing is fetched
 * here. Masonry on wider screens shows the poster (a tall card suits it);
 * phones, Grid and Wide show the wide backdrop (Api/Integration MarqueeFields), each falling back to the
 * other.
 */
function marqueeArt(discussion: Discussion, layout: Layout): Pick<Cover, 'url' | 'width' | 'height'> | null {
  if (!('ernestdefoe-marquee' in flarum.extensions)) return null;

  const media = (discussion as unknown as { marqueeMedia?: () => MarqueeMedia | false | undefined }).marqueeMedia?.();
  // The registry holds a default export as the function itself.
  const exported = flarum.reg.get('ernestdefoe-marquee', 'forum/utils/posterUrl');
  const posterUrl: PosterUrl | undefined = typeof exported === 'function' ? exported : exported?.default;

  if (!media || !posterUrl) return null;

  const backdrop = discussion.attribute<string | null | undefined>('postcardsBackdrop') ?? null;
  const poster = media.poster();
  // An uploaded background is already a URL; a stored one is a TMDB or IGDB path.
  const wide = backdrop && (/^https?:\/\//.test(backdrop) ? backdrop : posterUrl(backdrop, 'w780'));
  const tall = poster && posterUrl(poster, 'w342');
  const square = media.kind() === 'album';

  // Phones crop every cover to 2:1, which would leave a thin band of a poster.
  const portrait = layout === 'masonry' && !window.matchMedia('(max-width: 767px)').matches;

  if (tall && (portrait || !wide)) return { url: tall, width: square ? 1 : 2, height: square ? 1 : 3 };
  if (wide) return { url: wide, width: 16, height: 9 };

  return null;
}

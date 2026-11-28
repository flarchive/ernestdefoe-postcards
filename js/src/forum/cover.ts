import type Discussion from 'flarum/common/models/Discussion';
import { config, cardOf, type CardData } from './config';
import type Tag from 'ext:flarum/tags/common/models/Tag';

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
 * Picks the cover. A tag set to "always" wins over the post's own picture or
 * video; otherwise the post's picture; otherwise, in order, the tag's
 * Postcards cover, its Tag Covers banner, the forum's default cover, and
 * finally the tag-color panel. A video keeps its play badge whatever picture
 * stands in for it.
 */
export function coverFor(discussion: Discussion): Cover {
  const card: CardData | null = cardOf(discussion);
  const tags = orderedTags(discussion);
  const tag = tags[0] ?? null;
  const video = card?.kind === 'video';
  const styled = tags.find((t) => t.attribute<string | null>('postcardsCover'));
  const tagCover = styled?.attribute<string>('postcardsCover') ?? null;

  if (styled && tagCover && styled.attribute<string>('postcardsCoverMode') === 'always') {
    return { url: tagCover, width: null, height: null, video, tag };
  }

  if (card?.url) {
    return { url: card.url, width: card.width, height: card.height, video, tag };
  }

  return { url: tagCover ?? tagCoversBanner(tags) ?? config()?.defaultCover ?? null, width: null, height: null, video, tag };
}

/** ernestdefoe/tag-covers' banner, when that extension is enabled: it is already on the tag. */
function tagCoversBanner(tags: Tag[]): string | null {
  if (!('ernestdefoe-tag-covers' in flarum.extensions)) return null;

  return tags.map((t) => t.attribute<string | null>('coverUrl')).find((url): url is string => !!url) ?? null;
}

import app from 'flarum/forum/app';
import IndexPage from 'flarum/forum/components/IndexPage';
import type Discussion from 'flarum/common/models/Discussion';
import type Tag from 'ext:flarum/tags/common/models/Tag';
import type { DiscussionListParams } from 'flarum/forum/states/DiscussionListState';

export type Layout = 'grid' | 'masonry' | 'wide';

/** The forum's settings, as Api\ForumFields sends them. */
export interface PostcardsConfig {
  layout: Layout;
  masonry_order: 'across' | 'down';
  columns: number;
  ratio: string;
  excerpt: number;
  excerpt_on: 'all' | 'sticky';
  avatar: boolean;
  avatar_link: boolean;
  show_started: boolean;
  featured: 'off' | 'sticky' | 'first';
  show_index: boolean;
  show_tags: boolean;
  show_following: boolean;
  show_search: boolean;
  show_user: boolean;
  toggle: boolean;
  toggle_default: 'cards' | 'list';
  foot_replies: boolean;
  foot_views: boolean;
  foot_last: boolean;
  play_badge: boolean;
  hover_lift: boolean;
  link_previews: boolean;
  defaultCover: string | null;
}

/** A discussion's card, as Api\DiscussionFields sends it. */
export interface CardData {
  kind: 'image' | 'video' | 'none';
  url: string | null;
  width: number | null;
  height: number | null;
  excerpt: string | null;
  /** The first post's first link, sent only for a card with no picture or video when link preview covers are on. */
  link?: string | null;
  views: number;
}

/**
 * Themes that draw the discussion list themselves. Postcards stands down
 * wherever one of them is in the page's bundle: with ernestdefoe/wardrobe
 * only the member's own theme is, so a member on another theme still gets
 * cards.
 */
const OWNERS = ['ernestdefoe-cascade', 'ernestdefoe-studio', 'ernestdefoe-broadsheet', 'ernestdefoe-warren'];

export function config(): PostcardsConfig | null {
  return (app.forum.attribute<PostcardsConfig | undefined>('postcards') as PostcardsConfig | undefined) ?? null;
}

export function themeOwnsList(): boolean {
  return OWNERS.some((id) => id in flarum.extensions);
}

export function cardOf(discussion: Discussion): CardData | null {
  return discussion.attribute<CardData | null | undefined>('postcards') ?? null;
}

const STORAGE_KEY = 'postcards.view';

/**
 * The view this member sees where cards are on: their own choice, or the
 * forum's default view for members who haven't chosen (with the toggle on,
 * the forum can offer cards as an opt-in, flavour1 d/40540/10).
 */
export function currentView(): 'cards' | 'list' {
  const cfg = config();

  if (!cfg?.toggle) return 'cards';

  return viewPreference() ?? (cfg.toggle_default === 'list' ? 'list' : 'cards');
}

/** 'list' when this member chose the plain list over cards. */
export function viewPreference(): 'cards' | 'list' | null {
  const user = app.session.user;

  if (user) {
    const value = user.preferences()?.postcardsView;
    return value === 'list' || value === 'cards' ? value : null;
  }

  try {
    const value = localStorage.getItem(STORAGE_KEY);
    return value === 'list' || value === 'cards' ? value : null;
  } catch {
    // Storage blocked (private window): guests just get the forum's default.
    return null;
  }
}

export function setViewPreference(value: 'cards' | 'list'): void {
  const user = app.session.user;

  if (user) {
    user.savePreferences({ postcardsView: value }).catch(() => {
      /* app.request already showed the alert */
    });
    return;
  }

  try {
    localStorage.setItem(STORAGE_KEY, value);
  } catch {
    // Storage blocked: the choice lasts until the page is reloaded.
  }
}

export function findTag(slug: string): Tag | null {
  const all = app.store.all<Tag>('tags');
  return all.find((tag) => tag.slug().localeCompare(slug, undefined, { sensitivity: 'base' }) === 0) ?? null;
}

/** A tag's own setting, or its parent's when it says nothing. */
function tagSetting(tag: Tag | null, name: 'postcardsCards' | 'postcardsLayout'): string | null {
  for (let current: Tag | null | false = tag; current; current = current.parent()) {
    const value = current.attribute<string | null>(name);
    if (value) return value;
  }

  return null;
}

/**
 * Cards belong to the forum's own discussion list: the index (All
 * Discussions, tag pages, Following, search results) and a member's
 * Discussions tab. Every other list keeps Flarum's plain rows, above all the
 * pane that slides out beside an open discussion, which shares the index's
 * list state and would otherwise inherit its cards (Forogramero, Discuss
 * d/40540/7). The Discussions tab is a lazy page, so it is matched by path.
 */
function onCardsPage(): boolean {
  return app.current.matches(IndexPage) || app.current.matches('flarum/forum/components/DiscussionsUserPage');
}

/** Whether this list is cards at all, before the member's own choice. */
export function siteLayoutFor(params: DiscussionListParams & { tags?: string; onFollowing?: boolean }): Layout | null {
  const cfg = config();

  if (!cfg || themeOwnsList() || !onCardsPage()) return null;

  let on: boolean;

  if (params.q) on = cfg.show_search;
  else if (params.filter?.author) on = cfg.show_user;
  else if (params.onFollowing) on = cfg.show_following;
  else if (params.tags) on = cfg.show_tags;
  else on = cfg.show_index;

  const tag = params.tags ? findTag(params.tags) : null;
  const cards = tagSetting(tag, 'postcardsCards');

  if (cards === 'off') return null;
  if (cards === 'on') on = true;

  return on ? ((tagSetting(tag, 'postcardsLayout') as Layout | null) ?? cfg.layout) : null;
}

/** The layout this list is drawn in for this member, or null for core's list. */
export function layoutFor(params: DiscussionListParams): Layout | null {
  const layout = siteLayoutFor(params);

  if (!layout) return null;

  return currentView() === 'list' ? null : layout;
}

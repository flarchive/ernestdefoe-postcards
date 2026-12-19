import app from 'flarum/forum/app';
import { extend, override } from 'flarum/common/extend';
import DiscussionList from 'flarum/forum/components/DiscussionList';
import DiscussionListItem from 'flarum/forum/components/DiscussionListItem';
import IndexPage from 'flarum/forum/components/IndexPage';
import Button from 'flarum/common/components/Button';
import classList from 'flarum/common/utils/classList';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';
import type Discussion from 'flarum/common/models/Discussion';
import cardView from './card';
import MasonryPlacer from './masonry';
import { config, cardOf, currentView, layoutFor, setViewPreference, siteLayoutFor } from './config';
import { knownImage } from './linkPreview';

export { default as extend } from './extend';

/*
 * Core has no extender for the discussion list's markup, so the cards are
 * drawn by extending its components: the list gets the layout classes, and
 * each DiscussionListItem draws a card instead of its row. The item itself
 * (its slidable swipe actions, its controls menu) stays core's.
 */
app.initializers.add('ernestdefoe-postcards', () => {
  extend(DiscussionList.prototype, 'view', function (this: DiscussionList, vdom: Mithril.Vnode<any>) {
    const state = (this.attrs as { state: { getParams(): any; getPages(): { items: Discussion[] }[] } }).state;
    const layout = layoutFor(state.getParams());
    const cfg = config();

    if (!layout || !cfg || !vdom?.attrs || state.getPages().length === 0) return;

    vdom.attrs.className = classList(vdom.attrs.className, 'Postcards', `Postcards--${layout}`, `Postcards--cols-${cfg.columns}`, {
      'Postcards--still': !cfg.hover_lift,
    });
    vdom.attrs.style = { '--postcard-ratio': cfg.ratio.replace(':', ' / ') };
    markFeatured(vdom, state.getPages()[0]?.items ?? [], cfg.featured);
  });

  // Masonry that reads across: placed by script once the list is on the page,
  // and taken down again when the list stops being masonry (the member's
  // toggle) or goes away.
  extend(DiscussionList.prototype, 'oncreate', function (this: DiscussionList) {
    syncPlacer(this);
  });
  extend(DiscussionList.prototype, 'onupdate', function (this: DiscussionList) {
    syncPlacer(this);
  });
  extend(DiscussionList.prototype, 'onremove', function (this: DiscussionList) {
    placers.get(this)?.destroy();
    placers.delete(this);
  });

  // A card must be redrawn when the member switches view or the layout changes,
  // not only when the discussion does.
  extend(DiscussionListItem.prototype, 'oninit', function (this: DiscussionListItem) {
    this.subtree.check(() => layoutFor(this.attrs.params));
    // A link preview image that arrived after the card was drawn (linkPreview.ts).
    this.subtree.check(() => {
      const link = cardOf(this.attrs.discussion)?.link;

      return link ? knownImage(link) : null;
    });
  });

  extend(DiscussionListItem.prototype, 'elementAttrs', function (this: DiscussionListItem, attrs: { className?: string }) {
    if (!layoutFor(this.attrs.params)) return;

    const discussion = this.attrs.discussion;

    attrs.className = classList(attrs.className, 'Postcard-item', {
      'Postcard-item--unread': discussion.isUnread(),
      'Postcard-item--locked': !!discussion.attribute('isLocked'),
      'Postcard-item--sticky': !!discussion.attribute('isSticky'),
    });
  });

  override(DiscussionListItem.prototype, 'contentView', function (this: DiscussionListItem, original: () => Mithril.Children) {
    const layout = layoutFor(this.attrs.params);

    return layout ? cardView(this, layout) : original();
  });

  extend(IndexPage.prototype, 'actionItems', function (items: ItemList<Mithril.Children>) {
    if (!config()?.toggle || !app.discussions || !siteLayoutFor(app.discussions.getParams())) return;

    const list = currentView() === 'list';
    const label = app.translator.trans(
      list ? 'ernestdefoe-postcards.forum.toggle.show_cards' : 'ernestdefoe-postcards.forum.toggle.show_list',
      {},
      true
    );

    // Labelled like core's own toolbar buttons (Refresh, Mark All as Read): a
    // plain title, so no tooltip is left standing after a tap on a phone.
    items.add(
      'postcardsView',
      <Button
        className="Button Button--icon PostcardsToggle"
        icon={list ? 'fas fa-grip' : 'fas fa-list'}
        title={label}
        aria-label={label}
        onclick={() => setViewPreference(list ? 'cards' : 'list')}
      />,
      5
    );
  });
});

const placers = new WeakMap<DiscussionList, MasonryPlacer>();

function syncPlacer(list: DiscussionList) {
  const element = list.element as HTMLElement | undefined;
  const ul = element?.querySelector<HTMLElement>('.DiscussionList-discussions') ?? null;
  const wanted = !!ul && !!element?.classList.contains('Postcards--masonry') && config()?.masonry_order !== 'down';
  const current = placers.get(list);

  if (current && (!wanted || current.list !== ul)) {
    current.destroy();
    placers.delete(list);
  }

  if (ul && wanted && !placers.has(list)) placers.set(list, new MasonryPlacer(ul));
}

/**
 * The lead card: the first discussion, or the pinned sticky one, spans the
 * list's full width with a bigger cover. A sticky is pinned only while it
 * heads the list: on All Discussions Flarum pins unread stickies alone, and a
 * read one goes back to its place in the list as a normal card (flavour1,
 * d/40540/10).
 */
function markFeatured(vdom: Mithril.Vnode<any>, firstPage: Discussion[], mode: string) {
  const first = firstPage[0];
  const lead = mode === 'first' || (mode === 'sticky' && first?.attribute('isSticky')) ? first : undefined;

  if (!lead) return;

  const visit = (nodes: unknown): boolean => {
    for (const node of Array.isArray(nodes) ? nodes : [nodes]) {
      const vnode = node as Mithril.Vnode<any> | null;

      if (!vnode || typeof vnode !== 'object') continue;
      if (Array.isArray(vnode)) {
        if (visit(vnode)) return true;
        continue;
      }
      if (vnode.tag === 'li' && vnode.attrs?.['data-id'] === lead.id()) {
        vnode.attrs.className = classList(vnode.attrs.className, 'Postcard-featured');
        return true;
      }
      if (vnode.children && visit(vnode.children)) return true;
    }

    return false;
  };

  visit(vdom.children);
}

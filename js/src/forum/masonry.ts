const PLACED = 'data-postcards-placed';

/**
 * Masonry that reads ACROSS: each card goes into the shortest column, in list
 * order, so a "Latest" list reads left to right like the grid. Without this
 * script (or before it runs) the list falls back to CSS columns, which read
 * down each column.
 *
 * One read pass (every card's height) and one write pass (every card's
 * position) per animation frame, never interleaved, so placing never
 * thrashes layout. A ResizeObserver re-places the cards when the list's width
 * or a card's height changes (a picture loading, a phone turning); a
 * MutationObserver catches cards added by "Load more".
 *
 * The cards are core's `li` elements. Their position is set with an inline
 * transform, and the list is marked with an attribute rather than a class,
 * because Mithril owns the list's class names.
 */
export default class MasonryPlacer {
  private readonly resize: ResizeObserver;
  private readonly mutate: MutationObserver;
  private frame = 0;

  constructor(readonly list: HTMLElement) {
    this.resize = new ResizeObserver(() => this.schedule());
    this.mutate = new MutationObserver((records) => {
      // Cards Mithril removed are no longer watched; new ones are.
      records.forEach((record) => record.removedNodes.forEach((node) => node instanceof Element && this.resize.unobserve(node)));
      this.observeItems();
      this.schedule();
    });

    this.resize.observe(list);
    this.mutate.observe(list, { childList: true });
    this.observeItems();
    this.schedule();
  }

  destroy(): void {
    cancelAnimationFrame(this.frame);
    this.resize.disconnect();
    this.mutate.disconnect();
    this.reset();
  }

  private items(): HTMLElement[] {
    return Array.from(this.list.children) as HTMLElement[];
  }

  // Observing an element that is already observed does nothing, so this is safe to repeat.
  private observeItems(): void {
    this.items().forEach((item) => this.resize.observe(item));
  }

  private schedule(): void {
    this.frame ||= requestAnimationFrame(() => {
      this.frame = 0;
      this.place();
    });
  }

  private place(): void {
    const style = getComputedStyle(this.list);
    const columns = parseInt(style.getPropertyValue('--postcard-cols'), 10) || 1;

    // One column (phones) needs no placing: the plain flow is already right.
    if (columns < 2) return this.reset();

    this.list.setAttribute(PLACED, '');

    const gap = parseFloat(style.getPropertyValue('--postcard-gap')) || 16;
    // Cards are pinned at the start edge (the right in a right-to-left forum), so columns count from there.
    const sign = style.direction === 'rtl' ? -1 : 1;
    const width = (this.list.clientWidth - gap * (columns - 1)) / columns;
    const items = this.items();
    const heights = items.map((item) => item.offsetHeight); // read
    const tops: number[] = new Array(columns).fill(0);

    const positions = items.map((item, i) => {
      // The lead card spans every column, below everything placed so far.
      if (item.classList.contains('Postcard-featured')) {
        const top = Math.max(...tops);
        tops.fill(top + heights[i] + gap);
        return [0, top];
      }

      const column = tops.indexOf(Math.min(...tops));
      const position = [column * (width + gap), tops[column]];
      tops[column] += heights[i] + gap;
      return position;
    });

    items.forEach((item, i) => (item.style.transform = `translate(${sign * positions[i][0]}px, ${positions[i][1]}px)`)); // write
    this.list.style.height = `${Math.max(0, Math.max(...tops) - gap)}px`;
  }

  private reset(): void {
    this.list.removeAttribute(PLACED);
    this.list.style.height = '';
    this.items().forEach((item) => (item.style.transform = ''));
  }
}

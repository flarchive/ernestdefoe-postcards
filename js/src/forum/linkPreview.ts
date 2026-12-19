import app from 'flarum/forum/app';

/**
 * Preview images for cards whose first post has no picture or video but does
 * link somewhere (the server sends that link only when the admin turned link
 * preview covers on and datlechin/flarum-link-preview is enabled).
 *
 * Postcards fetches nothing itself: the links of a page are sent to Link
 * Preview's own batch endpoint, in one request, so its block list, allow
 * list, rate limit and cache all apply. A member who hid link previews in
 * their settings gets none here either.
 */

const BATCH = 20;

/** link → its image URL, or null when the page has none (or it failed). Kept for the visit. */
const images = new Map<string, string | null>();
/** Links already asked for (answered or not): each is asked for once per visit. */
const asked = new Set<string>();
const queued = new Set<string>();
let timer: ReturnType<typeof setTimeout> | null = null;

/** The preview image for `link`, or null (none, or not known yet: the card redraws when it is). */
export function linkImage(link: string): string | null {
  if (!wanted()) return null;
  if (asked.has(link)) return images.get(link) ?? null;

  queued.add(link);
  timer ??= setTimeout(flush, 0);

  return null;
}

/** What is known about `link` so far, without asking for it (for redraw checks). */
export function knownImage(link: string): string | null {
  return images.get(link) ?? null;
}

function wanted(): boolean {
  if (!('datlechin-link-preview' in flarum.extensions)) return false;
  if (app.session.user?.preferences()?.hideLinkPreviews) return false;

  // Link Preview answers crawlers with nothing; don't spend a request on them.
  return !/bot|crawl|spider|slurp|preview/i.test(navigator.userAgent);
}

function flush() {
  timer = null;
  const links = [...queued];
  queued.clear();
  links.forEach((link) => asked.add(link));

  for (let i = 0; i < links.length; i += BATCH) send(links.slice(i, i + BATCH));
}

type Answer = { data?: Record<string, { image?: { url?: unknown } | null } | undefined> };

function send(urls: string[]) {
  app
    .request<Answer>({
      method: 'POST',
      url: app.forum.attribute<string>('apiUrl') + '/datlechin-link-preview/batch',
      body: { urls },
      errorHandler: () => {},
    })
    .then((answer) => {
      let found = false;

      urls.forEach((url) => {
        const image = answer?.data?.[url]?.image?.url;
        const usable = typeof image === 'string' && /^https?:\/\//i.test(image);

        images.set(url, usable ? image : null);
        found ||= usable;
      });

      if (found) m.redraw();
    })
    // Link Preview refused or was unreachable (its rate limit, say): these
    // cards keep their usual cover for this visit, and nothing is retried.
    .catch(() => urls.forEach((url) => images.set(url, null)));
}

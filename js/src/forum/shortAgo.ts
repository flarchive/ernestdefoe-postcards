import app from 'flarum/forum/app';
import humanTime from 'flarum/common/utils/humanTime';

/** "3m", "2h", "4d", then core's own wording: a footer has no room for "3 minutes ago". */
export default function shortAgo(time: Date | null | undefined): string {
  if (!time) return '';

  const minutes = Math.max(0, Math.floor((Date.now() - time.getTime()) / 60000));

  if (minutes < 60) return app.translator.trans('ernestdefoe-postcards.forum.card.minutes', { count: Math.max(1, minutes) }, true);
  if (minutes < 1440) return app.translator.trans('ernestdefoe-postcards.forum.card.hours', { count: Math.floor(minutes / 60) }, true);
  if (minutes < 10080) return app.translator.trans('ernestdefoe-postcards.forum.card.days', { count: Math.floor(minutes / 1440) }, true);

  return humanTime(time);
}

import Extend from 'flarum/common/extenders';
import app from 'flarum/admin/app';
import CoversSetting from './CoversSetting';
import ToolsSetting from './ToolsSetting';

const t = (key: string) => app.translator.trans(`ernestdefoe-postcards.admin.settings.${key}`, {}, true) as unknown as string;
const key = (name: string) => `ernestdefoe-postcards.${name}`;
const options = (prefix: string, values: string[]) =>
  Object.fromEntries(values.map((value) => [value, t(`${prefix}_options.${value.replace(':', '_by_')}`)]));
const check = (name: string) => ({ setting: key(name), type: 'boolean', label: t(name) });

/*
 * Defaults come from extend.php (Extend\Settings()->default()), never
 * repeated here.
 */
export default [
  new Extend.Admin()
    .setting(
      () => ({
        setting: key('layout'),
        type: 'select',
        label: t('layout'),
        help: t('layout_help'),
        options: options('layout', ['masonry', 'grid', 'wide']),
      }),
      100
    )
    .setting(
      () => ({
        setting: key('masonry_order'),
        type: 'select',
        label: t('masonry_order'),
        help: t('masonry_order_help'),
        options: options('masonry_order', ['across', 'down']),
      }),
      97
    )
    .setting(
      () => ({ setting: key('columns'), type: 'select', label: t('columns'), help: t('columns_help'), options: { 2: '2', 3: '3', 4: '4' } }),
      95
    )
    .setting(
      () => ({
        setting: key('ratio'),
        type: 'select',
        label: t('ratio'),
        help: t('ratio_help'),
        options: options('ratio', ['16:9', '3:2', '1:1', '2:1']),
      }),
      90
    )
    .setting(() => ({ setting: key('excerpt'), type: 'number', label: t('excerpt'), help: t('excerpt_help'), min: 0, max: 300 }), 85)
    .setting(
      () => ({
        setting: key('excerpt_on'),
        type: 'select',
        label: t('excerpt_on'),
        help: t('excerpt_on_help'),
        options: options('excerpt_on', ['all', 'sticky']),
      }),
      84
    )
    .setting(
      () => ({
        setting: key('featured'),
        type: 'select',
        label: t('featured'),
        help: t('featured_help'),
        options: options('featured', ['off', 'sticky', 'first']),
      }),
      80
    )
    .setting(() => check('avatar'), 75)
    .setting(() => ({ ...check('avatar_link'), help: t('avatar_link_help') }), 74)
    .setting(() => check('show_started'), 73)
    .setting(() => ({ ...check('show_index'), help: t('show_help') }), 70)
    .setting(() => check('show_tags'), 69)
    .setting(() => check('show_following'), 68)
    .setting(() => check('show_search'), 67)
    .setting(() => check('show_user'), 66)
    .setting(() => ({ ...check('toggle'), help: t('toggle_help') }), 60)
    .setting(
      () => ({
        setting: key('toggle_default'),
        type: 'select',
        label: t('toggle_default'),
        help: t('toggle_default_help'),
        options: options('toggle_default', ['cards', 'list']),
      }),
      59
    )
    .setting(() => check('foot_replies'), 55)
    .setting(() => ({ ...check('foot_views'), help: t('foot_views_help') }), 54)
    .setting(() => check('foot_last'), 53)
    .setting(() => ({ ...check('play_badge'), help: t('play_badge_help') }), 52)
    .setting(() => ({ ...check('hover_lift'), help: t('hover_lift_help') }), 51)
    .setting(() => ({ ...check('link_previews'), help: t('link_previews_help') }), 50)
    .customSetting(() => m(CoversSetting), 40)
    .customSetting(() => m(ToolsSetting), 30),
];

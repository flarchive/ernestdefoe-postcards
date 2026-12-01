import app from 'flarum/admin/app';
import Component from 'flarum/common/Component';
import Button from 'flarum/common/components/Button';
import Select from 'flarum/common/components/Select';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import type Tag from 'ext:flarum/tags/common/models/Tag';
import type Mithril from 'mithril';
import { coverRequest, pickImage } from './request';

type Config = { defaultCover: string | null } & Record<string, unknown>;

const t = (key: string, params = {}) => app.translator.trans(`ernestdefoe-postcards.admin.covers.${key}`, params, true) as unknown as string;

/**
 * The forum's default cover and the per-tag table: cards on/off, layout, and
 * an uploaded cover with when to use it. Every change saves at once.
 */
export default class CoversSetting extends Component {
  tags: Tag[] | null = null;
  busy = new Set<string>();

  oninit(vnode: Mithril.Vnode) {
    super.oninit(vnode);

    if (!('flarum-tags' in flarum.extensions)) {
      this.tags = [];
      return;
    }

    app.store
      .find<Tag[]>('tags', { include: 'parent' })
      .then((tags) => {
        this.tags = sortTags(tags);
        m.redraw();
      })
      .catch(() => {
        /* app.request already showed the alert */
      });
  }

  view() {
    return (
      <div className="Form-group PostcardsCovers">
        <label>{t('default_heading')}</label>
        <p className="helpText">{t('default_help')}</p>
        {this.coverControls('default', this.config().defaultCover, (file) => this.saveDefault(file))}
        {'flarum-tags' in flarum.extensions ? this.tagTable() : null}
      </div>
    );
  }

  tagTable(): Mithril.Children {
    if (!this.tags) return <LoadingIndicator display="block" />;

    return [
      <label className="PostcardsCovers-heading">{t('tags_heading')}</label>,
      <p className="helpText">{t('tags_help')}</p>,
      <div className="PostcardsCovers-scroll">
        <table className="PostcardsCovers-table">
          <thead>
            <tr>
              <th>{t('tag')}</th>
              <th>{t('cards')}</th>
              <th>{t('layout')}</th>
              <th>{t('cover')}</th>
              <th>{t('use')}</th>
            </tr>
          </thead>
          <tbody>{this.tags.map((tag) => this.tagRow(tag))}</tbody>
        </table>
      </div>,
    ];
  }

  tagRow(tag: Tag): Mithril.Children {
    const cover = tag.attribute<string | null>('postcardsCover');
    const choice = (name: string, value: string | null, values: string[]) => (
      <Select
        value={value ?? ''}
        options={Object.fromEntries([['', t('inherit')], ...values.map((v) => [v, t(`${name}_${v}`)])])}
        disabled={this.busy.has(`tag-${tag.id()}`)}
        onchange={(next: string) => this.saveTag(tag, { [name === 'cards' ? 'postcardsCards' : 'postcardsLayout']: next || null })}
      />
    );

    return (
      <tr key={tag.id()}>
        <th scope="row" className={tag.parent() ? 'PostcardsCovers-child' : ''}>
          <span className="PostcardsCovers-dot" style={{ background: tag.color() || 'var(--control-bg)' }} />
          {tag.name()}
        </th>
        <td>{choice('cards', tag.attribute('postcardsCards'), ['on', 'off'])}</td>
        <td>{choice('layout', tag.attribute('postcardsLayout'), ['masonry', 'grid', 'wide'])}</td>
        <td>{this.coverControls(`tag-${tag.id()}`, cover, (file) => this.uploadTag(tag, file))}</td>
        <td>
          <Select
            value={tag.attribute('postcardsCoverMode') || 'empty'}
            options={{ empty: t('use_empty'), always: t('use_always') }}
            disabled={!cover || this.busy.has(`tag-${tag.id()}`)}
            onchange={(next: string) => this.saveTag(tag, { postcardsCoverMode: next })}
          />
        </td>
      </tr>
    );
  }

  /** A thumbnail with Upload/Replace and Remove; `file` null means remove. */
  coverControls(id: string, url: string | null, save: (file: File | null) => Promise<unknown>): Mithril.Children {
    const busy = this.busy.has(id);
    const run = (file: File | null) => {
      this.busy.add(id);
      save(file)
        .catch(() => {
          /* app.request already showed the alert */
        })
        .finally(() => {
          this.busy.delete(id);
          m.redraw();
        });
    };

    return (
      <div className="PostcardsCovers-cover">
        <span className="PostcardsCovers-thumb">{url ? <img src={url} alt="" /> : null}</span>
        <Button className="Button Button--text" loading={busy} disabled={busy} onclick={() => pickImage((file) => run(file))}>
          {url ? t('replace') : t('upload')}
        </Button>
        {url ? (
          <Button className="Button Button--text" disabled={busy} onclick={() => run(null)}>
            {t('remove')}
          </Button>
        ) : null}
      </div>
    );
  }

  config(): Config {
    return (app.forum.attribute<Config>('postcards') as Config) ?? { defaultCover: null };
  }

  saveDefault(file: File | null): Promise<unknown> {
    return coverRequest<{ meta: { url: string | null } }>(file ? 'POST' : 'DELETE', '/forums/postcards-default-cover', file ?? undefined).then(
      (response) => {
        app.forum.pushAttributes({ postcards: { ...this.config(), defaultCover: response.meta.url } });
      }
    );
  }

  uploadTag(tag: Tag, file: File | null): Promise<unknown> {
    return coverRequest<any>(file ? 'POST' : 'DELETE', `/tags/${tag.id()}/postcards-cover`, file ?? undefined).then((response) => {
      app.store.pushPayload(response);
    });
  }

  saveTag(tag: Tag, attributes: Record<string, string | null>) {
    const id = `tag-${tag.id()}`;

    this.busy.add(id);
    tag
      .save(attributes)
      .catch(() => {
        /* app.request already showed the alert */
      })
      .finally(() => {
        this.busy.delete(id);
        m.redraw();
      });
  }
}

/** Primary tags in their order with children under their parent, then secondary tags. */
function sortTags(tags: Tag[]): Tag[] {
  const primary = tags.filter((tag) => tag.position() !== null && !tag.parent()).sort((a, b) => (a.position() ?? 0) - (b.position() ?? 0));
  const ordered: Tag[] = [];

  primary.forEach((parent) => {
    ordered.push(parent);
    tags
      .filter((tag) => tag.parent() === parent)
      .sort((a, b) => (a.position() ?? 0) - (b.position() ?? 0))
      .forEach((child) => ordered.push(child));
  });

  return [...ordered, ...tags.filter((tag) => !ordered.includes(tag))];
}

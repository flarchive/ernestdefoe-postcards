import app from 'flarum/admin/app';
import Component from 'flarum/common/Component';
import Button from 'flarum/common/components/Button';

/** Rebuild covers, and import counts from a views extension. Both are queued jobs. */
export default class ToolsSetting extends Component {
  busy: string | null = null;

  view() {
    const t = (key: string) => app.translator.trans(`ernestdefoe-postcards.admin.tools.${key}`);

    return (
      <div className="Form-group PostcardsTools">
        <label>{t('heading')}</label>
        <p className="helpText">{t('rebuild_help')}</p>
        <Button
          className="Button"
          loading={this.busy === 'rebuild'}
          disabled={!!this.busy}
          onclick={() => this.run('rebuild', '/discussions/postcards-rebuild')}
        >
          {t('rebuild')}
        </Button>
        <p className="helpText">{t('import_help')}</p>
        <Button
          className="Button"
          loading={this.busy === 'import'}
          disabled={!!this.busy}
          onclick={() => this.run('import', '/discussions/postcards-import-views')}
        >
          {t('import')}
        </Button>
      </div>
    );
  }

  run(name: string, path: string) {
    this.busy = name;

    app
      .request({ method: 'POST', url: `${app.forum.attribute('apiUrl')}${path}` })
      .then(() => app.alerts.show({ type: 'success' }, app.translator.trans(`ernestdefoe-postcards.admin.tools.${name}_queued`)))
      .catch(() => {
        /* app.request already showed the alert */
      })
      .finally(() => {
        this.busy = null;
        m.redraw();
      });
  }
}

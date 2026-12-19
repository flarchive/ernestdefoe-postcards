# Postcards: working rules

- Commit straight to `main`. Never open a pull request on this repo. Commit subjects are `feat:` / `fix:`.
- `js/dist` is committed and is what forums load: after any change under `js/src`, `npm run build` in `js/` (from a fresh `npm ci`) and commit the bundle.
- Nothing is released or announced until Ernest has tested it on dev and said so; every change goes to the Command Center first. New extension: dev + showcase.ernestdefoe.online only.
- Scope, decisions and mockups: `~/github/scopes/discussion-cards/SCOPE.md`. Build scripts (local forum seed, screenshots): `~/github/scopes/discussion-cards/build/`. Local forum: `~/Herd/pcdev` (MySQL, prefix `pc_`).
- Floxum 100 from the first commit (`~/claude-memory/floxum_100_checklist.md`); run pre-floxum + ship-check before any release.
- Tests: `composer test:setup` then `composer test`. Without DB_DRIVER they run on SQLite; MySQL and PostgreSQL runs need the driver set and confirmed in `vendor/flarum/testing/src/integration/tmp/config.php`.

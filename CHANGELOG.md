# Changelog

All notable changes to `filament-jobs-monitor` will be documented in this file.

## 5.2.0 - 2026-12-16

Failures say why they happened, and colours and statuses stop contradicting each other. There is no
migration to run and no config to change, but the stylesheet changed: run `php artisan filament:assets`
after upgrading, unless your `composer.json` already runs `filament:upgrade`.

### Added

- **Configurable timestamps**: `->timestamps()` or the `resources.timestamps` config key shows dates relative to now or as a date and time, in the panel timezone and Filament's default format. `->timestampTooltip()` or `resources.timestamp_tooltip` adds a tooltip in either form. Both cover every table and the Started and Finished dates of the job Details modal; the failure and batch slide-overs and the chain timeline stay relative. The default is unchanged (relative, no tooltip), and a published config works without the new keys. Thanks @liborduda. (#203)
- **Complete Slovak translations**: `sk` covered 20 keys and fell back to English for the rest; it is now in full parity with `en`. Thanks @liborduda. (#197)

### Changed

- **Failures table columns**: Occurrences and Last seen come right after the exception, the job class sits under the exception instead of in its own column, and the message wraps. At 1440 px the row actions are now on screen without scrolling sideways. (#206)
- **The Failures table shows the message as it was raised**, taken from the latest occurrence, instead of the normalised form that replaces the useful values with `<str>`. The normalised form moves to the tooltip, is still what the search matches, and is shown again once the occurrences have been pruned. (#206)
- **The "Failed" stats card counts today's failures** ("3 new today") instead of the jobs pending in the queues, which had nothing to do with failures. The widget no longer asks every queue for its size. (#207)

### Fixed

- **The exception message of a failed job was only in the Raw tab of its stack trace.** The Details modal now opens on a banner with the exception class and the full message, and the Job History table shows the message under the job name, truncated to 100 characters. The Name column wraps to make room for it. (#205)
- **A batch that ran to the end with failures stayed on Processing**, with a Cancel action and no finish time. Laravel keeps failed jobs in `pending_jobs` until they are retried, so this hit any batch dispatched with `allowFailures()` that had one. Such a batch now shows as **Failed** once only failed jobs are left, without the Cancel action; the status filter follows, and, with the batches migration run, Finished shows when its last monitored job ended. (#207, #212)
- **A failed job had a green 100 % progress bar**; it is now drawn in the panel's danger colour. (#207)
- **The stats widget could run out of memory on a busy queue**: it loaded every job of the last 7 days to draw its charts, and now counts them per day in the database. This is one part of #190; the slow-jobs query still loads its whole window. Thanks @thettler. (#204)
- **The Details modal of a failed job overflowed a phone screen**, with its left side out of reach. The stack trace and the chain timeline now shrink to the screen, in the Failures slide-over too. (#208)
- **The navigation item ignored Filament's label settings**: `titleCaseModelLabel(false)` and `navigationLabel()` now apply to it. The label is the same as before with the shipped translations; a custom plural label keeps its own capitals, so `IT jobs` gives `IT Jobs` and no longer `It Jobs`. Thanks @liborduda. (#202)
- **The empty Job History table** has its own heading and description, like the Pending, Failures and Batches pages, instead of Filament's generic "No :model", which is ungrammatical in languages that inflect. Thanks @liborduda. (#198)

## 5.1.1 - 2026-10-31

A fix for the 500 that 5.1.0 could cause on MySQL. Upgrade if you ran the batches migration.

### Fixed

- **The Job History page returned a 500 on MySQL** once the batches migration had added `batch_id`, even with an empty `queue_monitors` table. The batch and chain filter options ran `select distinct batch_id ... order by started_at desc`, and MySQL rejects ordering a `DISTINCT` select by a column it does not select (error 3065, under the `ONLY_FULL_GROUP_BY` mode that Laravel's default `strict` connection enables). They now group by the id and order by `max(started_at)`, which leaves the options and their order unchanged. PostgreSQL has the same rule. Thanks @jcsoriano. (#189)

## 5.1.0 - 2026-10-04

Batches and chains become first-class (#133). Everything here is additive and opt-in: a package
left as is behaves exactly like 5.0.

### Added

- **Batch and chain tracking**: a publishable migration adds `batch_id` and `chain_id` to `queue_monitors`. `batch_id` is read from the payload Laravel writes for every job dispatched inside `Bus::batch()`, and `QueueMonitor::batch()` / `::chain()` expose the batch and the steps of a chain. The schema check is memoized, so a package whose migration has not been run behaves exactly as before. (#134, #182)
- **Batches page**, opt-in through `->enableBatchesPage()`: name, status, progress, failed and pending counts, started and finished, a status filter, and row actions to view the batch's monitored jobs, retry it (`queue:retry-batch`) or cancel it — each behind the matching ability. A header action prunes finished batches. The page reads `job_batches` instead of duplicating its state, and only registers when batches are stored in the database. (#135, #183)
- **Chain tracking**, opt-in through `->enableChainsTracking()`: every step of a chain gets the same `chain_id`. Laravel has none, and it cannot be derived afterwards, so the id is written into the payload when the chain starts and carried forward — the worker remembers the running job's id and the class its next step must have, and that expectation is consumed on the first match, so a job dispatched from inside a chained job does not join the chain. (#181, #184)
- **Chain timeline** in the job Details modal: one line per step with its state, the exception inline on the step that broke, and the steps that were never reached — read off the serialized chain the failed job still carries, since they left no row of their own. Chains past 50 steps link to the Jobs table. (#136, #185)
- **Batch and Chain filters** on the Jobs table, plus a Batch column linking to the Batches page. All three appear only once the new migration has been run.

### Fixed

- **A job class removed from the codebase** unserialized to an incomplete object, which threw on any property access; chain reading now treats it as untrackable. (#185)

## 5.0.0 - 2026-10-04

v5 targets Filament 5 only, puts every destructive action behind an ability, and fills the two
blind spots of the dashboard: the Details modal, and how long jobs take. See `UPGRADE.md` for the
v4 → v5 steps; `4.x` keeps receiving fixes on its own branch.

### Breaking

- **Filament 5, Laravel 12 or 13, PHP 8.3** are now required. Filament 4 and Laravel 11 users stay on `^4.0`, maintained on the [`4.x`](https://github.com/ultraviolettes/filament-jobs-monitor/tree/4.x) branch. Laravel 10 was advertised in `4.x` but could never be installed: every Filament 4 and 5 release requires Laravel 11.28+. (#170)
- **The sub-navigation sits on top by default**; `->subNavigationPosition(SubNavigationPosition::Start)` restores the side column. These three pages are wide tables. (#174)
- **The `queues` config key defaults to `null`**, which discovers the queues instead of listing them. An explicit array keeps working exactly as before, so a published config is unaffected. (#178)

### Added

- **Authorization**: six abilities — view, retry, delete, clear logs, delete a pending job, resolve a failure — each resolved through the plugin's `authorize*()` methods, a policy on the `QueueMonitor` model, a gate of the same name, then the `authorization.fallback` config key. Denied actions are hidden rather than failing on click, and a denied *view* closes the routes instead of only hiding the navigation entry. `fallback` is `true` by default, so nothing changes until the abilities are granted and it is set to `false`. (#141, #173, #175)
- **Job Details modal**, now at the level of the Failures slide-over: metadata (status, queue, attempts, duration, started, finished, job id, progress), stack trace with the app/all/raw toggle, payload tree, a link to the failure group and a Retry button. The stack-trace viewer is a partial shared with the Failures page. (#137, #176)
- **Duration column**, sorted in SQL on epoch seconds, plus `attempt` and `finished_at` columns hidden by default, a searchable job name, a queue filter and a `started_at` range filter. (#138, #177)
- **Queue discovery**: queues are read from `queue_monitors`, the `jobs` and `failed_jobs` tables, the configured connections and Horizon's supervisors, cached for `queue_discovery.cache_ttl`. Observed queues are what makes Redis and SQS usable here, since neither can enumerate its queues. (#140, #178)
- **Slow job detection**: a run is flagged over the absolute threshold or over `anomaly_multiplier` × its class median (once the class has `min_samples` runs), with a badge and tooltip on the duration column, a `Slow` filter option, a **Top slow jobs** widget (runs, median, p95, trend) and a `JobMonitorSlow` event. Medians and percentiles are computed in PHP from a single query. (#142, #179)
- **`->subNavigationPosition()`** on the plugin, and the config key now accepts the enum or its string value. (#143, #174)
- **Configurable table polling** for the Job History and Pending pages, through `resources.polling_interval`. (#163, #166)
- **PHPStan**: Larastan 3 is installed and actually runs, in CI and through `composer analyse`; models document their columns. `composer test` and `composer lint` scripts added. (#158)

### Changed

- **The stylesheet follows the panel's colours**: with the Tailwind 4 migration, `.text-primary-600` compiles to `color:var(--primary-600)` instead of a hardcoded amber, in light and dark mode. (#152, #171)
- **The asset build is reproducible**: `npm run build` no longer fetches Filament's stylesheet from GitHub at build time, and a CI job fails if the committed build is out of date. (#168, #169)
- **CI** covers Laravel 12 and 13 with a `prefer-lowest` job, behind a single `tests` status check. Every GitHub Action is pinned to a commit SHA, and Dependabot covers npm with an update cooldown. (#150, #157, #167, #170)
- Community health files refreshed: private vulnerability reporting, a Code of Conduct, a pull request template and a CONTRIBUTING guide matching the actual toolchain. (#160)

### Fixed

- **`resources.enabled` is honoured again** for the navigation: a strict comparison made the config fallback unreachable, so the key was ignored. (#159)
- **`SubNavigationPosition::Sidebar`** was referenced in the config comment, the README and `UPGRADE.md`; it does not exist in Filament 5 (the cases are `Start`, `End` and `Top`), so following that comment threw. (#174)
- **The `vendor:publish` tags** are covered by a test, and the dead `QueueMonitor` facade alias was removed. (#162, #165)
- **Localised resource labels**: a dedicated `plural_model_label` key, and the Job History sub-navigation no longer falls back to the class name. ([@saythe0](https://github.com/saythe0) — #149)

## 4.6.3 - 2026-10-01

### Fixed

- **Filament panels lost their spacing since 4.6.0**: the stylesheet wrapped in `@layer components` for #145 is printed by `@filamentStyles`, before the panel theme, so it was the first to name a layer and ranked `components` below `base`. Tailwind's preflight (`* { margin: 0; padding: 0 }`) then won over every `fi-*` component: topbar, sidebar, tables and forms lost their padding and gaps on every page of the panel. The build now prepends Tailwind's layer order (`@layer properties,theme,base,components,utilities;`), and a test checks it against the order of Filament's own theme.

## 4.6.2 - 2026-09-18

### Fixed

- **`resources.enabled` is honoured again for the navigation**: `shouldRegisterNavigation()` compared with `=== true` before a `??` fallback that could therefore never be reached, and the navigation flag defaulted to `true`, so the config key was ignored. When `enableNavigation()` is not called, the config key now decides (default `true`); the fluent method still takes precedence. **Upgrade note**: apps that published the config with `'enabled' => false` without calling `enableNavigation()` will now see the navigation item hidden, as that key intended. (#159)

### Changed

- **Declared compatibility matches what is tested**: `illuminate/contracts` is now `^11.28|^12.0|^13.0`. Laravel 10 was listed but could never be installed, since every Filament 4 and 5 release requires Laravel 11.28+. The CI now runs every Laravel 11/12/13 × Filament 4/5 pair, with `prefer-lowest` jobs, instead of Laravel 12 + Filament 5 only. (#157)
- **Static analysis actually runs**: Larastan 3 (PHPStan 2) is installed, the config was fixed, models document their columns with `@property`, and a PHPStan workflow runs on every push and PR. `composer analyse` and `composer test` scripts added. (#158)
- **Community health files**: vulnerabilities are now reported through GitHub private vulnerability reporting (see `SECURITY.md`), plus a Code of Conduct, a pull request template, a feature request issue template, and an updated CONTRIBUTING guide. (#160)

## 4.6.1 - 2026-09-18

### Fixed

- **Localised "Job History" sub-navigation label**: the first entry of the Jobs / Pending / Failures sub-navigation had no label of its own, so Filament derived an English "List Queue Monitors" from the page class name whatever the panel locale. `ListQueueMonitors` now uses the existing `queued_jobs` key, like its two siblings. ([@saythe0](https://github.com/saythe0) — #149)
- **Dedicated `plural_model_label` key**: `resources.plural_label` now defaults to `filament-jobs-monitor::translations.plural_model_label` instead of reusing `navigation_label`, and the key exists in all 15 locales. Published configs still pointing at `navigation_label` keep working unchanged. ([@saythe0](https://github.com/saythe0) — #149)

### Changed

- **Supply-chain hardening of the CI**: every GitHub Action is pinned to a full commit SHA, Dependabot now also covers the npm ecosystem (`package-lock.json`), and both ecosystems get an update cooldown. CI configuration only, no source change. (#150)

## 4.6.0 - 2026-08-24

### Added

- **Polish translations for the Failures page**: the 42 keys missing from `pl` (failure groups, stack-trace viewer, failure stats widgets) are now translated, bringing `pl` to full parity with `en`. ([@webard](https://github.com/webard) — #131)
- **Translation parity test**: `TranslationParityTest` asserts that every locale matches `en` key for key, keeps the same `:count` / `:minutes` / `:delta` placeholders, and keeps every pluralised string pluralised — in either of Laravel's notations, the explicit `{1} …|[2,*] …` intervals or the implicit `one|few|many` positional forms. How many forms a locale declares stays language-specific and is not asserted. Locales still behind — `ar`, `cs`, `de`, `es`, `fa`, `he`, `it`, `nl`, `pt_BR`, `sk` — are listed in an `INCOMPLETE_LOCALES` constant and reported as skipped; the test fails both when a covered locale drifts and when a listed one becomes complete, so the list has to shrink.
- **Russian translations**: a complete `ru` locale, in full parity with `en`. ([@saythe0](https://github.com/saythe0) — #146)
- **Translated "Clear logs" action**: the action label, confirmation modal (heading, description, submit button) and success notification were hardcoded English strings; they now go through the translation catalogue as `clear_logs`, `clear_logs_heading`, `clear_logs_description`, `clear_logs_confirm` and `logs_cleared`. Closes #139. ([@saythe0](https://github.com/saythe0) — #146)
- **Localised resource labels and navigation group**: `label`, `plural_label` and `navigation_group` now default to translation keys instead of hardcoded English, so they follow the panel locale. ([@saythe0](https://github.com/saythe0) — #146)
- **French and Polish translations** for the six keys added above (`model_label` and the five `clear_logs` / `logs_cleared` ones), keeping `fr` and `pl` in full parity with `en`.

### Changed

- **`navigation_group` keeps its `Settings` wording**: the key is now actually rendered (it previously existed in the locale files but was never read — the config shipped a hardcoded `'Settings'`). Its `en` value moved from `System` to `Settings`, and every locale was realigned on the local wording for *Settings*, so panels that never published the config keep the navigation group they have always shown, and now get it localised.

### Fixed

- **Configured labels no longer collide with the host JSON catalogue**: `label`, `plural_label` and `navigation_group` are only resolved through `__()` when they can address a translation file. A plain string such as `'Jobs'` carries neither a `::` namespace nor a `.` group, so Laravel would look it up in the application's `resources/lang/{locale}.json` and an unrelated entry there could silently rewrite a label configured by the user; such values are now used verbatim.
- **Plugin stylesheet no longer overrides the host application's Tailwind utilities**: `resources/dist/filament-jobs-monitor.css` is registered globally through `FilamentAsset`, so it loads on every page of every panel. It shipped bare utilities (`.block`, `.flex`, `.hidden`, `.w-full`, …) outside any cascade layer, and unlayered CSS outranks rules inside `@layer utilities` regardless of source order — which is where Filament emits the app's own utilities. The most visible symptom was `hidden md:block` staying hidden at every viewport. The build output is now wrapped in `@layer components`, so the app's utilities win again. ([@gmagnenat](https://github.com/gmagnenat) — #145)

## 4.5.0 - 2026-07-01

### Added

- **Sentry-style Failures page**: failed jobs are grouped by signature (exception class + job class + normalised message), with a stats overview, per-group 7-day sparklines, Open/Resolved/All tabs, a stack-trace detail slide-over, and actions to resolve/reopen/retry a whole group. Requires the new `add_failures_to_filament-jobs-monitor_table` migration; if it isn't run the plugin keeps working and simply skips grouping. (#119)
- **Dedicated pruning command** `php artisan filament-jobs-monitor:prune`: prunes the package's `QueueMonitor` records directly, since Laravel's `model:prune` only auto-discovers models under `app/Models`. ([@luiseduardobraschi](https://github.com/luiseduardobraschi) — #120)
- **Tenant ID discovery for queued events/listeners**: tenant detection now also covers `CallQueuedListener`, with a configurable `tenancy.payload_key` (default `tenant_id`). ([@zerdotre](https://github.com/zerdotre) — #115)
- **PHP 8.5 support**: added to the Composer constraint, with a Carbon deprecation fixed. ([@BjornKraft](https://github.com/BjornKraft) — #123)

### Fixed

- **Stats widget on SQLite/MySQL**: the execution-time aggregates (total/average) now convert datetimes to epoch seconds per driver (`strftime` on SQLite, `UNIX_TIMESTAMP` on MySQL/MariaDB, `EXTRACT(EPOCH …)` on PostgreSQL) instead of a raw datetime subtraction that returned `0` on SQLite. ([@mokhosh](https://github.com/mokhosh) — #55)
- **N+1 queries in the stats widget**: the per-day counters now run a single query and group in memory, which is also portable across database drivers. ([@webard](https://github.com/webard) — #121)
- **`prunable()` crash when pruning is disabled**: it returned `false`, which broke `pruneAll()` (`Call to a member function when() on false`); it now returns a query that matches nothing (safe no-op). (#120)
- **Duplicate config key**: removed the duplicated `sub_navigation_position` entry. ([@DanielFatkic](https://github.com/DanielFatkic) — #118)

### CI

- Add a `run-tests` workflow running Pest on PHP 8.4 and 8.5. (#125)
- Bump `actions/checkout` from 6 to 7. (#122)

## 4.4.1 - 2026-04-20

### Fixed

- **Details action modal crash**: Fixed `Attempt to read property "exception_message" on null` error when clicking the "Details" action on `QueueMonitorResource`. The closure parameter was renamed from `$queueMonitor` to `$record` to match Filament 5 conventions. ([@danielebarbaro](https://github.com/danielebarbaro) — #111)

### CI

- Bump `dependabot/fetch-metadata` from `3.0.0` to `3.1.0` (#112)
- Fix Dependabot auto-merge workflow: replace `--auto --merge` with `--squash` to work without the auto-merge repository setting

## 4.4.0 - 2026-04-13

### Added

- **`int|string` tenant ID support**: `scopeForTenant()` now accepts both integer and string tenant IDs, enabling compatibility with packages like `tenancyforlaravel` that use string-based UUIDs as tenant identifiers. The PHP payload serialization query has been updated accordingly. ([@zerdotre](https://github.com/zerdotre) — #106)
- **Clear logs button**: New "Clear all logs" header action in the queue monitor table, with a confirmation modal before truncating all records. ([@zerdotre](https://github.com/zerdotre) — #106)
- **Tenant ID column visibility**: The `tenant_id` column is now visible in the table when multi-tenancy is enabled in the config.

### Changed

- Migration stub: `tenant_id` column type changed from `unsignedBigInteger` to `string` (with index). This only affects **new installations** — existing users who need this change should create a new migration to alter the column type.

> **Note for existing multi-tenant users**: If you were using integer-based tenant IDs, the serialization format used in `scopeForTenant()` has changed from PHP integer format (`i:123;`) to PHP string format (`s:3:"123";`). Existing records in the `queue_monitors` table are not affected, but new jobs dispatched with string-typed `$tenantId` will be stored and queried using the string format.

## 3.0.0 - 2025-10-29

### Breaking Changes

This release adds support for Filament v4, which includes several breaking changes from Filament v3. Please see [UPGRADE.md](UPGRADE.md) for a complete migration guide.

- **Filament v4 Compatibility**: Updated minimum Filament version requirement from `^3.0` to `^4.0`
- **Form/Schema API**: Changed `form(Form $form)` method signature to `form(Schema $schema)` following Filament v4 conventions
- **Action Namespace**: Moved action imports from `Filament\Tables\Actions` to `Filament\Actions` namespace
- **Page Actions**: Renamed `getActions()` to `getHeaderActions()` in ListRecords pages (visibility changed from public to protected)
- **Widget Methods**: Renamed `getCards()` to `getStats()` in StatsOverviewWidget classes

### Added

- Added `HasNavigation` trait to resources for better navigation handling
- Added `sub_navigation_position` configuration option to customize sub-navigation placement (Top or Sidebar)
- Added comprehensive [UPGRADE.md](UPGRADE.md) migration guide

### Changed

- Updated all imports to use Filament v4 namespace structure
- Updated README with version 3.x compatibility information
- Enhanced configuration file with additional options and documentation

## 2.3.0 - 2024-03-26

https://github.com/croustibat/filament-jobs-monitor/releases/tag/2.3.0

## 2.2.0 - 2024-02-15

https://github.com/croustibat/filament-jobs-monitor/releases/tag/2.2.0

## 2.1.0 - 2023-12-08

https://github.com/croustibat/filament-jobs-monitor/releases/tag/2.1.0

## 2.0.0 - 2023-08-09

- Add support for Filament v3
- Implement a configurable panel plugin class
- Make table columns sortable
- Add a configurable navigation menu resource sort order
- Add a toggle to show a job count badge in the navigation menu
- Add a configuration option to customize the QueueMonitorResource model
- Split the resource label into singular and plural

## 1.4.0 - 2023-08-09

- Fix : apply sortable to Table (not Forms)
- Apply sortable on all columns
- Added getNavigationSort to Resource and config, and changed getNavigationGroup to work in default installation of package.

## 1.3.0 - 2023-07-13

- Jobs are sorted by started date from the most recent to the oldest
- New language file for spanish

https://github.com/croustibat/filament-jobs-monitor/releases/tag/1.3.0
Thanks to the contributors <3

## 1.2.0 - 2023-06-29

https://github.com/croustibat/filament-jobs-monitor/releases/tag/1.2.0
Thanks to the contributors <3
## 1.1.0 - 2023-06-13

- Thanks to @cntabana there's now a config file to enable/disable the navigation menu
## 1.0.0 - 2023-05-29

- Initial release : this FilamentPHP plugin contains files to monitor queue jobs. It is compatible with all drivers.

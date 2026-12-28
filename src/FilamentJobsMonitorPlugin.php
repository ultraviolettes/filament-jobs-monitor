<?php

namespace Croustibat\FilamentJobsMonitor;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Panel;
use Filament\Support\Concerns\EvaluatesClosures;
use UnitEnum;

class FilamentJobsMonitorPlugin implements Plugin
{
    use EvaluatesClosures;

    /**
     * Show a timestamp relative to now ("5 minutes ago").
     */
    public const TIMESTAMPS_RELATIVE = 'relative';

    /**
     * Show a timestamp as a date and time, in Filament's default date time format.
     */
    public const TIMESTAMPS_ABSOLUTE = 'absolute';

    /**
     * How timestamps are shown. Null falls back to the `resources.timestamps`
     * config key.
     */
    protected ?string $timestamps = null;

    /**
     * The tooltip shown on hover over a timestamp, null for none.
     */
    protected ?string $timestampTooltip = null;

    /**
     * Whether `timestampTooltip()` was called. Null is a valid tooltip (none),
     * so it cannot tell "not set" from "set to none" on its own.
     */
    protected bool $hasTimestampTooltip = false;

    /**
     * The resource label.
     */
    protected string|Closure|null $label = null;

    /**
     * The plural resource label.
     */
    protected string|Closure|null $pluralLabel = null;

    /**
     * The resource navigation status. Null falls back to the
     * `resources.enabled` config key.
     */
    protected bool|Closure|null $navigation = null;

    /**
     * The resource cluster.
     */
    protected ?string $cluster = null;

    /**
     * The resource navigation group.
     */
    protected string|UnitEnum|Closure|null $navigationGroup = null;

    /**
     * The resource navigation icon.
     */
    protected ?string $navigationIcon = null;

    /**
     * The resource navigation sorting order.
     */
    protected ?int $navigationSort = null;

    /**
     * The resource navigation count badge status.
     */
    protected ?bool $navigationCountBadge = null;

    /**
     * The position of the Job History / Pending / Failures sub-navigation.
     */
    protected SubNavigationPosition|Closure|null $subNavigationPosition = null;

    /**
     * The "Top slow jobs" widget status. Null falls back to the `slow.widget`
     * config key.
     */
    protected bool|Closure|null $slowJobsWidget = null;

    /**
     * The authorization callbacks, keyed by ability.
     *
     * @var array<string, bool|Closure>
     */
    protected array $authorization = [];

    /**
     * The pruning status.
     */
    protected ?bool $pruning = null;

    /**
     * The pruning retention.
     */
    protected ?int $pruningRetention = null;

    /**
     * The resource class.
     */
    protected ?string $resource = null;

    /**
     * Get the plugin identifier.
     */
    public function getId(): string
    {
        return 'filament-jobs-monitor';
    }

    /**
     * Register the plugin.
     */
    public function register(Panel $panel): void
    {
        $panel->resources([
            $this->getResource(),
        ]);
    }

    /**
     * Boot the plugin.
     */
    public function boot(Panel $panel): void
    {
        //
    }

    /**
     * Make a new instance of the plugin.
     */
    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * Get the plugin instance.
     */
    public static function get(): static
    {
        return app(static::class);
    }

    /**
     * Get the resource class.
     */
    public function getResource(): string
    {
        return $this->resource ?? config('filament-jobs-monitor.resources.resource');
    }

    /**
     * Set the resource class.
     */
    public function resource(string $resource): static
    {
        $this->resource = $resource;

        return $this;
    }

    /**
     * Get the resource label.
     */
    public function getLabel(): ?string
    {
        return $this->translate($this->evaluate($this->label) ?? config('filament-jobs-monitor.resources.label'));
    }

    /**
     * Set the resource label.
     */
    public function label(string|Closure $label): static
    {
        $this->label = $label;

        return $this;
    }

    /**
     * Get the plural resource label.
     */
    public function getPluralLabel(): ?string
    {
        return $this->translate($this->evaluate($this->pluralLabel) ?? config('filament-jobs-monitor.resources.plural_label'));
    }

    /**
     * Set the plural resource label.
     */
    public function pluralLabel(string|Closure $pluralLabel): static
    {
        $this->pluralLabel = $pluralLabel;

        return $this;
    }

    /**
     * Get the resource cluster name.
     */
    public function getClusterName(): ?string
    {
        return config('filament-jobs-monitor.resources.cluster');
    }

    /**
     * Get the resource navigation group.
     */
    public function getNavigationGroup(): null|string|UnitEnum
    {
        $group = $this->evaluate($this->navigationGroup) ?? config('filament-jobs-monitor.resources.navigation_group');

        return is_string($group) ? $this->translate($group) : $group;
    }

    /**
     * Set the resource navigation group.
     */
    public function navigationGroup(string|UnitEnum|Closure $navigationGroup): static
    {
        $this->navigationGroup = $navigationGroup;

        return $this;
    }

    /**
     * Get the resource icon.
     */
    public function getNavigationIcon(): ?string
    {
        return $this->navigationIcon ?? config('filament-jobs-monitor.resources.navigation_icon');
    }

    /**
     * Set the resource icon.
     */
    public function navigationIcon(string $navigationIcon): static
    {
        $this->navigationIcon = $navigationIcon;

        return $this;
    }

    /**
     * Get the resource sort.
     */
    public function getNavigationSort(): ?int
    {
        return $this->navigationSort ?? config('filament-jobs-monitor.resources.navigation_sort');
    }

    /**
     * Set the resource sort.
     */
    public function navigationSort(int $navigationSort): static
    {
        $this->navigationSort = $navigationSort;

        return $this;
    }

    /**
     * Get the resource navigation count badge status.
     */
    public function getNavigationCountBadge(): ?bool
    {
        return $this->navigationCountBadge ?? config('filament-jobs-monitor.resources.navigation_count_badge');
    }

    /**
     * Set the resource navigation count badge status.
     */
    public function navigationCountBadge(bool $navigationCountBadge = true): static
    {
        $this->navigationCountBadge = $navigationCountBadge;

        return $this;
    }

    /**
     * Determine whether the resource navigation is enabled.
     */
    public function shouldRegisterNavigation(): bool
    {
        return (bool) ($this->evaluate($this->navigation) ?? config('filament-jobs-monitor.resources.enabled', true));
    }

    /**
     * Enable the resource navigation.
     */
    public function enableNavigation(bool|Closure $callback = true): static
    {
        $this->navigation = $callback;

        return $this;
    }

    /**
     * Get the sub-navigation position.
     *
     * Defaults to `Top`: the three pages are wide tables, and a sidebar eats a
     * meaningful chunk of their horizontal space.
     */
    public function getSubNavigationPosition(): SubNavigationPosition
    {
        $position = $this->evaluate($this->subNavigationPosition)
            ?? config('filament-jobs-monitor.resources.sub_navigation_position');

        if ($position instanceof SubNavigationPosition) {
            return $position;
        }

        return filled($position)
            ? SubNavigationPosition::from($position)
            : SubNavigationPosition::Top;
    }

    /**
     * Set the sub-navigation position.
     */
    public function subNavigationPosition(SubNavigationPosition|Closure $position): static
    {
        $this->subNavigationPosition = $position;

        return $this;
    }

    /**
     * Get how timestamps are shown: `TIMESTAMPS_RELATIVE` (default) or
     * `TIMESTAMPS_ABSOLUTE`. An unknown value falls back to relative.
     */
    public function getTimestamps(): string
    {
        $timestamps = $this->timestamps ?? config('filament-jobs-monitor.resources.timestamps');

        return $timestamps === self::TIMESTAMPS_ABSOLUTE
            ? self::TIMESTAMPS_ABSOLUTE
            : self::TIMESTAMPS_RELATIVE;
    }

    /**
     * Set how timestamps are shown: `TIMESTAMPS_RELATIVE` or `TIMESTAMPS_ABSOLUTE`.
     */
    public function timestamps(string $timestamps): static
    {
        $this->timestamps = $timestamps;

        return $this;
    }

    /**
     * Get the tooltip shown on hover over a timestamp: null (default, none),
     * `TIMESTAMPS_RELATIVE` or `TIMESTAMPS_ABSOLUTE`. An unknown value falls
     * back to null.
     */
    public function getTimestampTooltip(): ?string
    {
        $tooltip = $this->hasTimestampTooltip
            ? $this->timestampTooltip
            : config('filament-jobs-monitor.resources.timestamp_tooltip');

        return in_array($tooltip, [self::TIMESTAMPS_RELATIVE, self::TIMESTAMPS_ABSOLUTE], true)
            ? $tooltip
            : null;
    }

    /**
     * Set the tooltip shown on hover over a timestamp: null (none),
     * `TIMESTAMPS_RELATIVE` or `TIMESTAMPS_ABSOLUTE`.
     */
    public function timestampTooltip(?string $tooltip): static
    {
        $this->timestampTooltip = $tooltip;
        $this->hasTimestampTooltip = true;

        return $this;
    }

    /**
     * Determine whether the "Top slow jobs" widget is shown.
     */
    public function hasSlowJobsWidget(): bool
    {
        return (bool) ($this->evaluate($this->slowJobsWidget) ?? config('filament-jobs-monitor.slow.widget', true));
    }

    /**
     * Show or hide the "Top slow jobs" widget. Slow runs are flagged either way.
     */
    public function slowJobsWidget(bool|Closure $condition = true): static
    {
        $this->slowJobsWidget = $condition;

        return $this;
    }

    /**
     * Enable chain tracking, which gives every step of a chain the same id.
     */
    public function enableChainsTracking(bool $status = true): static
    {
        config()->set('filament-jobs-monitor.chains.enabled', $status);

        return $this;
    }

    /**
     * Enable the Batches page.
     */
    public function enableBatchesPage(bool $status = true): static
    {
        config()->set('filament-jobs-monitor.batches.enabled', $status);

        return $this;
    }

    /**
     * Get the authorization callback configured for an ability, if any.
     */
    public function getAuthorization(string $ability): bool|Closure|null
    {
        return $this->authorization[$ability] ?? null;
    }

    /**
     * Authorize access to the resource and its pages.
     */
    public function authorize(bool|Closure $callback = true): static
    {
        return $this->authorizeAbility(Authorization::VIEW_ANY, $callback);
    }

    /**
     * Authorize retrying failed jobs, one by one, in bulk or all at once.
     */
    public function authorizeRetry(bool|Closure $callback = true): static
    {
        return $this->authorizeAbility(Authorization::RETRY, $callback);
    }

    /**
     * Authorize deleting monitor records.
     */
    public function authorizeDelete(bool|Closure $callback = true): static
    {
        return $this->authorizeAbility(Authorization::DELETE, $callback);
    }

    /**
     * Authorize the "Clear logs" action, which truncates the monitor table.
     */
    public function authorizeClearLogs(bool|Closure $callback = true): static
    {
        return $this->authorizeAbility(Authorization::CLEAR_LOGS, $callback);
    }

    /**
     * Authorize deleting queued jobs from the Pending page.
     */
    public function authorizeDeletePendingJob(bool|Closure $callback = true): static
    {
        return $this->authorizeAbility(Authorization::DELETE_PENDING_JOB, $callback);
    }

    /**
     * Authorize resolving and reopening failure groups.
     */
    public function authorizeResolveFailure(bool|Closure $callback = true): static
    {
        return $this->authorizeAbility(Authorization::RESOLVE_FAILURE, $callback);
    }

    protected function authorizeAbility(string $ability, bool|Closure $callback): static
    {
        $this->authorization[$ability] = $callback;

        return $this;
    }

    /**
     * Get the pruning status.
     */
    public function getPruning(): ?bool
    {
        return $this->pruning ?? config('filament-jobs-monitor.pruning.enabled');
    }

    /**
     * Set the pruning status.
     */
    public function enablePruning(bool $status = true): static
    {
        $this->pruning = $status;

        return $this;
    }

    /**
     * Get the pruning retention.
     */
    public function getPruningRetention(): ?int
    {
        return $this->pruningRetention ?? config('filament-jobs-monitor.pruning.retention_days');
    }

    /**
     * Set the pruning retention.
     */
    public function pruningRetention(int $pruningRetention): static
    {
        $this->pruningRetention = $pruningRetention;

        return $this;
    }

    /**
     * Get the resource breadcrumb.
     */
    public function getBreadcrumb(): string
    {
        return __('filament-jobs-monitor::translations.breadcrumb');
    }

    /**
     * Resolve a configured value that may be a translation key.
     *
     * Only strings that can actually address a translation file are handed to
     * `__()`. A string with neither a `::` namespace nor a `.` group is looked
     * up by Laravel in the host application's JSON catalogue, so translating it
     * would let an unrelated `resources/lang/{locale}.json` entry silently
     * override a literal label such as `Jobs` configured by the user.
     */
    protected function translate(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! str_contains($value, '::') && ! str_contains($value, '.')) {
            return $value;
        }

        $translated = __($value);

        return is_string($translated) ? $translated : $value;
    }
}

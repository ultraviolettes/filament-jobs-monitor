<?php

use Croustibat\FilamentJobsMonitor\Resources\QueueMonitorResource;

return [

    'connection' => null,

    'authorization' => [
        /**
         * What happens when an ability is covered by neither a policy on the
         * QueueMonitor model, a gate of the same name, nor an `authorize*()`
         * call on the plugin.
         *
         * true (default): everyone who can reach the panel can do everything,
         * as before v5.
         *
         * false (recommended): the ability is denied unless it is granted, so
         * reading job payloads — which routinely carry customer data — as well
         * as retrying, deleting and clearing the logs all have to be allowed
         * explicitly. Grant them with a policy, a gate or the plugin's
         * `authorize*()` methods; see the Authorization section of the README.
         */
        'fallback' => true,
    ],

    'resources' => [
        'enabled' => true,
        'label' => 'filament-jobs-monitor::translations.model_label',
        'plural_label' => 'filament-jobs-monitor::translations.plural_model_label',
        'navigation_group' => 'filament-jobs-monitor::translations.navigation_group',
        'navigation_icon' => 'heroicon-o-cpu-chip',
        'navigation_sort' => null,
        'navigation_count_badge' => false,
        'resource' => QueueMonitorResource::class,
        'cluster' => null,
        /**
         * Position of the Job History / Pending / Failures sub-navigation.
         * Options: Filament\Pages\Enums\SubNavigationPosition::Top, ::Start or
         * ::End (the `top`, `start` and `end` strings work too).
         * Default: null, which means Top — these pages are wide tables.
         */
        'sub_navigation_position' => null,
        /**
         * How timestamps are shown in the tables and the job details:
         * 'relative' ("5 minutes ago") or 'absolute' (Filament's default
         * date time format). An unknown value falls back to 'relative'.
         */
        'timestamps' => 'relative',
        /**
         * Tooltip shown on hover over a timestamp: null (none), 'relative' or
         * 'absolute'. An unknown value falls back to null.
         */
        'timestamp_tooltip' => null,
        /**
         * Table polling interval for the Job History and Pending jobs pages
         * (null to disable). Opt-in, because a poll also re-runs the four tab
         * count badges and the stats overview widget on the Job History page.
         */
        'polling_interval' => null,
    ],
    'failures' => [
        /**
         * Enable the "Failures" page: failed jobs grouped by signature
         * (exception class + job class + normalised message).
         */
        'enabled' => true,
        /**
         * Table polling interval (null to disable).
         */
        'polling_interval' => '10s',
    ],
    'pruning' => [
        'enabled' => true,
        'retention_days' => 7,
    ],
    /**
     * Queues the dashboard reports on. null discovers them from the monitor
     * table, the jobs and failed_jobs tables, the configured connections and
     * Horizon's supervisors; an explicit array short-circuits discovery.
     */
    'queues' => null,

    'chains' => [
        /**
         * Give every step of a job chain the same `chain_id`. Opt-in: it
         * unserializes the command of every dispatched job to see whether more
         * steps follow. Requires the batches migration.
         */
        'enabled' => false,
    ],

    'batches' => [
        /**
         * Opt-in Batches page, reading Laravel's `job_batches` table. It only
         * registers when batches are stored in the database.
         */
        'enabled' => false,
        /**
         * Table polling interval (null to disable).
         */
        'polling_interval' => '10s',
        /**
         * Age, in days, the "Prune finished batches" header action prunes past.
         */
        'retention_days' => 7,
    ],

    'slow' => [
        /**
         * Flag runs that take unusually long, and dispatch JobMonitorSlow.
         */
        'enabled' => true,
        /**
         * Show the "Top slow jobs" widget. When false, slow runs are still
         * flagged in the table and JobMonitorSlow is still dispatched.
         */
        'widget' => true,
        /**
         * Absolute limit, in seconds (null disables it).
         */
        'threshold_seconds' => 60,
        /**
         * Relative limit: a run slower than this multiple of its own class
         * median is flagged, once the class has `min_samples` finished runs.
         */
        'anomaly_multiplier' => 2.0,
        'min_samples' => 20,
        /**
         * Days of history the medians are computed over, and how long they are
         * cached for (0 disables the cache).
         */
        'window_days' => 7,
        'cache_ttl' => 300,
    ],

    'queue_discovery' => [
        /**
         * Seconds the discovered list is cached for. 0 disables the cache.
         */
        'cache_ttl' => 60,
    ],
    'tenancy' => [
        'enabled' => false,
        'model' => null,
        'column' => 'tenant_id',
        // Payload key inspected on queued jobs/listeners to resolve the tenant id
        // before falling back to the serialized command's `tenantId` property.
        'payload_key' => 'tenant_id',
    ],
];

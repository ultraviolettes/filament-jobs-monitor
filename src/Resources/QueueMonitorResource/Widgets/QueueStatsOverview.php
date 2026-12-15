<?php

namespace Croustibat\FilamentJobsMonitor\Resources\QueueMonitorResource\Widgets;

use Carbon\Carbon;
use Carbon\CarbonInterval;
use Closure;
use Croustibat\FilamentJobsMonitor\Models\QueueMonitor;
use Croustibat\FilamentJobsMonitor\QueueDiscovery;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Number;

class QueueStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $driver = DB::connection()->getConfig('driver');

        $aggregationColumns = [
            DB::raw('COUNT(*) as count'),
            DB::raw($this->buildAggregateMode('SUM', 'finished_at', 'started_at', $driver).' as total_time_elapsed'),
            DB::raw($this->buildAggregateMode('AVG', 'finished_at', 'started_at', $driver).' as average_time_elapsed'),
        ];

        $aggregatedInfo = resolve(QueueMonitor::class)::query()
            ->select($aggregationColumns)
            ->first();

        $queueSize = collect(QueueDiscovery::all())
            ->map(fn (string $queue): int => Queue::size($queue))
            ->sum();

        $totalJobs = Number::format($aggregatedInfo->count ?? 0);
        $executionTime = CarbonInterval::seconds((int) $aggregatedInfo->total_time_elapsed)->cascade()->forHumans(short: true, parts: 3);

        // Get job counts for the last 7 days for charts
        $jobsPerDay = $this->getJobsPerDay(7);
        $failedPerDay = $this->getFailedJobsPerDay(7);
        $succeededPerDay = $this->getSucceededJobsPerDay(7);

        $succeededCount = resolve(QueueMonitor::class)::whereNotNull('finished_at')->where('failed', false)->count();
        $failedCount = resolve(QueueMonitor::class)::whereNotNull('finished_at')->where('failed', true)->count();

        return [
            Stat::make(__('filament-jobs-monitor::translations.total_jobs'), $totalJobs)
                ->description(__('filament-jobs-monitor::translations.last_7_days'))
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->chart($jobsPerDay)
                ->color('primary'),
            Stat::make(__('filament-jobs-monitor::translations.succeeded'), Number::format($succeededCount))
                ->description(__('filament-jobs-monitor::translations.completed_successfully'))
                ->descriptionIcon('heroicon-m-check-circle')
                ->chart($succeededPerDay)
                ->color('success'),
            Stat::make(__('filament-jobs-monitor::translations.failed'), Number::format($failedCount))
                ->description($queueSize.' '.__('filament-jobs-monitor::translations.pending_in_queue'))
                ->descriptionIcon('heroicon-m-x-circle')
                ->chart($failedPerDay)
                ->color($failedCount > 0 ? 'danger' : 'gray'),
            Stat::make(__('filament-jobs-monitor::translations.average_time'), ceil((float) $aggregatedInfo->average_time_elapsed).'s')
                ->description($executionTime.' '.__('filament-jobs-monitor::translations.total'))
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),
        ];
    }

    private function getJobsPerDay(int $days): array
    {
        return $this->countPerDay($days);
    }

    private function getSucceededJobsPerDay(int $days): array
    {
        return $this->countPerDay($days, fn (Builder $query): Builder => $query
            ->whereNotNull('finished_at')
            ->where('failed', false));
    }

    private function getFailedJobsPerDay(int $days): array
    {
        return $this->countPerDay($days, fn (Builder $query): Builder => $query
            ->whereNotNull('finished_at')
            ->where('failed', true));
    }

    private function countPerDay(int $days, ?Closure $constrain = null): array
    {
        $query = resolve(QueueMonitor::class)::query()
            ->selectRaw('DATE(created_at) as day, COUNT(*) as c')
            ->where('created_at', '>=', Carbon::now()->subDays($days - 1)->startOfDay());

        if ($constrain !== null) {
            $query = $constrain($query);
        }

        $countsByDay = $query->groupByRaw('DATE(created_at)')
            ->pluck('c', 'day');

        $data = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->toDateString();
            $data[] = (int) $countsByDay->get($date, 0);
        }

        return $data;
    }

    private function buildAggregateMode($mode, string $col1, string $col2, $driver = null): string
    {
        // The epoch conversion lives on the model, which the duration column of
        // the table sorts with too.
        return sprintf(
            '%s%s%s',
            $mode,
            resolve(QueueMonitor::class)::elapsedSeconds($col2, $col1),
            ($driver === 'pgsql' ? '::int' : '')
        );
    }
}

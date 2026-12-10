<?php

use Croustibat\FilamentJobsMonitor\Models\QueueMonitor;
use Croustibat\FilamentJobsMonitor\Resources\QueueMonitorResource\Widgets\QueueStatsOverview;

beforeEach(function () {
    $migration = include __DIR__.'/../../database/migrations/create_filament-jobs-monitor_table.php.stub';
    $migration->up();
});

it('computes execution time stats on the current database driver', function () {
    // Two finished jobs lasting 10s and 20s -> total 30s, average 15s.
    QueueMonitor::create([
        'job_id' => 'uuid-a',
        'name' => 'App\Jobs\FooJob',
        'queue' => 'default',
        'started_at' => '2024-01-01 00:00:00',
        'finished_at' => '2024-01-01 00:00:10',
        'failed' => false,
        'attempt' => 1,
    ]);

    QueueMonitor::create([
        'job_id' => 'uuid-b',
        'name' => 'App\Jobs\FooJob',
        'queue' => 'default',
        'started_at' => '2024-01-01 00:00:00',
        'finished_at' => '2024-01-01 00:00:20',
        'failed' => false,
        'attempt' => 1,
    ]);

    $stats = (new ReflectionMethod(QueueStatsOverview::class, 'getStats'))
        ->invoke(new QueueStatsOverview);

    // The average execution time is computed by the database engine; with the
    // old SQLite-incompatible query this was "0s" (see issue #55).
    expect($stats)->toHaveCount(4)
        ->and($stats[3]->getValue())->toBe('15s');
});

it('counts jobs per day for the chart', function () {
    $this->travelTo(now()->setTime(12, 0));

    // 3 days of history inside the 7-day window: 1 job on day -6, 2 on day -4,
    // 5 on today. Days without jobs must come back as 0.
    $rows = [
        ['job_id' => 'uuid-1', 'started_at' => now()->subDays(6)->setTime(10, 0), 'finished_at' => now()->subDays(6)->setTime(10, 0, 5), 'failed' => false],
        ['job_id' => 'uuid-2', 'started_at' => now()->subDays(4)->setTime(9, 0), 'finished_at' => now()->subDays(4)->setTime(9, 0, 3), 'failed' => true],
        ['job_id' => 'uuid-3', 'started_at' => now()->subDays(4)->setTime(11, 30), 'finished_at' => now()->subDays(4)->setTime(11, 30, 12), 'failed' => false],
        ['job_id' => 'uuid-4', 'started_at' => now()->subHours(5), 'finished_at' => now()->subHours(4)->subMinutes(59), 'failed' => false],
        ['job_id' => 'uuid-5', 'started_at' => now()->subHours(3), 'finished_at' => now()->subHours(2)->subMinutes(58), 'failed' => true],
        ['job_id' => 'uuid-6', 'started_at' => now()->subHours(2), 'finished_at' => now()->subHour()->subMinutes(59), 'failed' => false],
        ['job_id' => 'uuid-7', 'started_at' => now()->subHour(), 'finished_at' => now()->subMinutes(58), 'failed' => false],
        ['job_id' => 'uuid-8', 'started_at' => now()->subMinutes(30), 'finished_at' => now()->subMinutes(29), 'failed' => false],
    ];

    foreach ($rows as $row) {
        $monitor = QueueMonitor::make($row + ['name' => 'App\Jobs\FooJob', 'queue' => 'default', 'attempt' => 1]);
        $monitor->created_at = $monitor->started_at;
        $monitor->save();
    }

    // A job from before the window must not be counted.
    $monitor = QueueMonitor::make([
        'job_id' => 'uuid-old',
        'name' => 'App\Jobs\FooJob',
        'queue' => 'default',
        'started_at' => now()->subDays(10)->setTime(8, 0),
        'finished_at' => now()->subDays(10)->setTime(8, 0, 2),
        'failed' => false,
        'attempt' => 1,
    ]);
    $monitor->created_at = $monitor->started_at;
    $monitor->save();

    $method = new ReflectionMethod(QueueStatsOverview::class, 'getJobsPerDay');
    $data = $method->invoke(new QueueStatsOverview, 7);

    expect($data)->toHaveCount(7)
        ->and($data[0])->toBe(1)   // day -6
        ->and($data[1])->toBe(0)
        ->and($data[2])->toBe(2)
        ->and($data[3])->toBe(0)   // day -4
        ->and($data[4])->toBe(0)
        ->and($data[5])->toBe(0)
        ->and($data[6])->toBe(5);  // today
});

it('counts succeeded and failed jobs per day for the charts', function () {
    $rows = [
        ['job_id' => 'uuid-1', 'started_at' => now()->subDays(2)->setTime(10, 0), 'finished_at' => now()->subDays(2)->setTime(10, 0, 5), 'failed' => false],
        ['job_id' => 'uuid-2', 'started_at' => now()->subDays(2)->setTime(11, 0), 'finished_at' => now()->subDays(2)->setTime(11, 0, 3), 'failed' => true],
        ['job_id' => 'uuid-3', 'started_at' => now(), 'finished_at' => now()->addSeconds(2), 'failed' => false],
        ['job_id' => 'uuid-4', 'started_at' => now(), 'finished_at' => now()->addSeconds(4), 'failed' => true],
    ];

    foreach ($rows as $row) {
        $monitor = QueueMonitor::make($row + ['name' => 'App\Jobs\FooJob', 'queue' => 'default', 'attempt' => 1]);
        $monitor->created_at = $monitor->started_at;
        $monitor->save();
    }

    $widget = new QueueStatsOverview;

    $succeeded = (new ReflectionMethod(QueueStatsOverview::class, 'getSucceededJobsPerDay'))->invoke($widget, 7);
    $failed = (new ReflectionMethod(QueueStatsOverview::class, 'getFailedJobsPerDay'))->invoke($widget, 7);

    expect($succeeded)->toHaveCount(7)
        ->and($succeeded[4])->toBe(1)  // day -2
        ->and($succeeded[6])->toBe(1); // today

    expect($failed)->toHaveCount(7)
        ->and($failed[4])->toBe(1)     // day -2
        ->and($failed[6])->toBe(1);    // today
});

it('does not hydrate every job of the window to count days', function () {
    // The old implementation loaded all rows of the last 7 days as Eloquent
    // models (->get(['created_at'])) just to bucket them by day. With a busy
    // queue that exhausts memory: this test keeps the row count high enough
    // that hydrating everything would need tens of megabytes, while a grouped
    // SQL count returns 7 rows.
    $rows = [];

    for ($i = 0; $i < 20_000; $i++) {
        $startedAt = now()->subDays(6)->addSeconds($i * 3); // spread over 7 days
        $rows[] = [
            'job_id' => "uuid-{$i}",
            'name' => 'App\Jobs\FooJob',
            'queue' => 'default',
            'started_at' => $startedAt,
            'finished_at' => $startedAt->copy()->addSeconds(1),
            'created_at' => $startedAt->copy(),
            'failed' => false,
            'attempt' => 1,
        ];
    }

    // Chunk insert because of SQLites Bind-Parametern Limit per Statement
    foreach (array_chunk($rows, 1_000) as $chunk) {
        QueueMonitor::insert($chunk);
    }

    gc_collect_cycles();
    $before = memory_get_usage(true);

    $method = new ReflectionMethod(QueueStatsOverview::class, 'getJobsPerDay');
    $data = $method->invoke(new QueueStatsOverview, 7);

    $delta = memory_get_usage(true) - $before;
    expect($data)->toHaveCount(7)
        ->and(array_sum($data))->toBe(20_000)
        // Hydrating 20k models would grow RSS by well over 16 MiB; a grouped
        // count stays in the low megabytes.
        ->and($delta)->toBeLessThan(16 * 1024 * 1024);
});

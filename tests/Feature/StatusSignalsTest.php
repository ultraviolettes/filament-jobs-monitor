<?php

use Croustibat\FilamentJobsMonitor\Models\QueueMonitor;
use Croustibat\FilamentJobsMonitor\Resources\QueueMonitorResource;
use Croustibat\FilamentJobsMonitor\Resources\QueueMonitorResource\Widgets\QueueStatsOverview;
use Filament\Support\Contracts\TranslatableContentDriver;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Livewire\Component;

/**
 * Colours and captions must agree with the status: a failed job is not a
 * green bar, and the Failed card does not talk about the pending queue.
 */
class StatusSignalsTableHost extends Component implements HasTable
{
    use InteractsWithTable;

    public function table(Table $table): Table
    {
        return QueueMonitorResource::table($table);
    }

    public function makeFilamentTranslatableContentDriver(): ?TranslatableContentDriver
    {
        return null;
    }
}

beforeEach(function () {
    $migration = include __DIR__.'/../../database/migrations/create_filament-jobs-monitor_table.php.stub';
    $migration->up();
});

function signalsMonitor(array $attributes = []): QueueMonitor
{
    return QueueMonitor::create(array_merge([
        'job_id' => 'job-1',
        'name' => 'App\\Jobs\\ImportOrders',
        'queue' => 'default',
        'started_at' => now()->subMinute(),
        'finished_at' => now(),
        'failed' => false,
        'attempt' => 1,
        'progress' => 100,
    ], $attributes));
}

function progressBarOf(QueueMonitor $record): string
{
    $livewire = new StatusSignalsTableHost;
    (fn () => $this->table = $this->table(Table::make($this)))->call($livewire);

    return $livewire->getTable()->getColumn('progress')->record($record)->toEmbeddedHtml();
}

it('draws the progress bar of a failed job in the danger colour, not green', function () {
    $failed = progressBarOf(signalsMonitor(['failed' => true]));
    $succeeded = progressBarOf(signalsMonitor(['job_id' => 'job-2']));

    expect($failed)->toContain('var(--danger-500)')->not->toContain('#22c55e')
        ->and($succeeded)->toContain('#22c55e')->not->toContain('var(--danger-500)');
});

it('captions the failed card with the failures of the day', function () {
    signalsMonitor(['failed' => true]);
    signalsMonitor(['job_id' => 'job-2', 'failed' => true]);
    signalsMonitor(['job_id' => 'job-3']);

    $stats = (new ReflectionMethod(QueueStatsOverview::class, 'getStats'))
        ->invoke(new QueueStatsOverview);

    expect($stats[2]->getDescription())->toBe(__('filament-jobs-monitor::translations.new_today', ['count' => 2]));
});

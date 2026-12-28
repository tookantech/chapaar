<?php

namespace TookanTech\Chapaar\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

class CleanSmsLogsCommand extends Command
{
    protected $signature = 'chapaar:clean-logs {--days= : Number of days of SMS logs to keep}';

    protected $description = 'Delete SMS log records older than the configured retention period';

    public function handle(): int
    {
        $days = $this->resolveKeepDays();

        if ($days === null) {
            $this->error('The keep days value must be a non-negative integer.');

            return self::FAILURE;
        }

        $modelClass = config('chapaar.logging.model');

        if (! is_string($modelClass) || ! is_a($modelClass, Model::class, true)) {
            $this->error('Configured chapaar.logging.model must be a valid Eloquent model class.');

            return self::FAILURE;
        }

        $cutoff = now()->subDays($days);

        $deleted = $modelClass::query()
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->info("Deleted {$deleted} SMS log record(s) older than {$days} day(s).");

        return self::SUCCESS;
    }

    protected function resolveKeepDays(): ?int
    {
        $rawDays = $this->option('days') ?? config('chapaar.logging.keep_days');

        if (is_int($rawDays) && $rawDays >= 0) {
            return $rawDays;
        }

        if (is_string($rawDays) && ctype_digit($rawDays)) {
            return (int) $rawDays;
        }

        return null;
    }
}

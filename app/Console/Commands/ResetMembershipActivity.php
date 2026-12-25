<?php

namespace App\Console\Commands;

use App\Services\Membership\ActivityReset;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ResetMembershipActivity extends Command
{
    protected $signature = 'membership:reset-activity {--apply : Permanently delete the previewed records and zero savings balances}';

    protected $description = 'Preview or reset Member App agent/member transactions, referral data and linked Accounts postings';

    public function handle(ActivityReset $reset): int
    {
        $apply = $this->option('apply');
        $database = DB::connection()->getDatabaseName();
        $this->line('Database: '.$database);

        try {
            $counts = DB::transaction(fn () => $reset->run(false));
            $this->table(['Affected records', 'Count'], collect($counts)->map(fn ($count, $name) => [$name, $count])->values());

            if (! $apply) {
                $this->info('Preview only. No data was changed.');

                return self::SUCCESS;
            }

            $this->warn('Back up the database and stop app, ERP and queue writes during the reset.');
            if (! $this->confirm('Permanently apply this reset to '.$database.'?')) {
                $this->info('Cancelled. No data was changed.');

                return self::FAILURE;
            }

            DB::transaction(function () use ($reset, $counts) {
                $reset->run(true, $counts);
            });
        } catch (RuntimeException $exception) {
            // Query exceptions can include SQL and data. Leave their details to Laravel's error log.
            if ($exception instanceof QueryException) {
                report($exception);
                $this->error('Database operation failed. See the Laravel log for details.');
            } else {
                $this->error($exception->getMessage());
            }
            $this->error('No reset changes were committed.');

            return self::FAILURE;
        }

        $this->info('Reset complete. Member and agent profiles and savings accounts were kept.');

        return self::SUCCESS;
    }
}

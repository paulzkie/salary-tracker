<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MarkMigrationsComplete extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate:mark-complete {--migrations=*}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark existing migrations as completed without running them';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $migrations = [
            '0001_01_01_000000_create_users_table',
            '0001_01_01_000001_create_cache_table',
            '0001_01_01_000002_create_jobs_table',
        ];

        foreach ($migrations as $migration) {
            $exists = DB::table('migrations')->where('migration', $migration)->exists();

            if (!$exists) {
                DB::table('migrations')->insert([
                    'migration' => $migration,
                    'batch' => 1,
                ]);
                $this->info("Marked as complete: $migration");
            } else {
                $this->comment("Already marked: $migration");
            }
        }

        $this->call('migrate');
    }
}

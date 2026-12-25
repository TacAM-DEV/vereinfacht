<?php

namespace App\Console\Commands;

use App\Enums\ServerUpdateStatusEnum;
use App\Models\ServerUpdate;
use App\Models\ServerUpdateCheck;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Interface for scripts/update.sh on the host. The script calls it with
 * "docker compose exec", so the app needs no access to Docker or the host.
 *
 *   check   store the latest version, changes on stdin: "<commit>\t<date>\t<subject>"
 *   claim   mark the requested update as running and print its id (nothing if there is none)
 *   start   record an update started on the server and print its id
 *   report  store step or result of an update
 */
class ServerUpdateAgent extends Command
{
    private const MAX_CHANGES = 50;

    protected $signature = 'app:server-update
                            {action : check, claim, start or report}
                            {id? : Id of the update (report)}
                            {--branch= : Branch the server follows (check)}
                            {--latest= : Latest commit of the branch (check)}
                            {--from= : Commit before the update}
                            {--to= : Commit after the update}
                            {--step= : Current step (report)}
                            {--status= : running, succeeded or failed (report)}
                            {--message= : Short message for the admin panel (report)}';

    protected $description = 'Used by scripts/update.sh on the host to exchange data about updates';

    public function handle(): int
    {
        return match ($this->argument('action')) {
            'check' => $this->check(),
            'claim' => $this->claim(),
            'start' => $this->start(),
            'report' => $this->report(),
            default => $this->invalid('Unknown action.'),
        };
    }

    private function check(): int
    {
        $latest = (string) $this->option('latest');

        if (! $this->isCommit($latest) || blank($this->option('branch'))) {
            return $this->invalid('--branch and --latest are required.');
        }

        ServerUpdateCheck::query()->updateOrCreate(['id' => 1], [
            'branch' => $this->option('branch'),
            'latest_commit' => $latest,
            'changes' => $this->readChanges(),
            'checked_at' => now(),
        ]);

        return self::SUCCESS;
    }

    private function claim(): int
    {
        ServerUpdate::closeStale();

        $update = ServerUpdate::query()
            ->where('status', ServerUpdateStatusEnum::PENDING)
            ->oldest('id')
            ->first();

        if ($update) {
            $update->update(['status' => ServerUpdateStatusEnum::RUNNING, 'started_at' => now()]);
            $this->line((string) $update->id);
        }

        return self::SUCCESS;
    }

    private function start(): int
    {
        $update = ServerUpdate::create(['status' => ServerUpdateStatusEnum::RUNNING, 'started_at' => now()]);
        $this->line((string) $update->id);

        return self::SUCCESS;
    }

    private function report(): int
    {
        $update = ServerUpdate::find($this->argument('id'));
        $status = ServerUpdateStatusEnum::tryFrom($this->option('status') ?? ServerUpdateStatusEnum::RUNNING->value);

        if (! $update || ! $status) {
            return $this->invalid('Unknown update or status.');
        }

        $isFinished = in_array($status, [ServerUpdateStatusEnum::SUCCEEDED, ServerUpdateStatusEnum::FAILED]);

        $update->update(array_filter([
            'status' => $status,
            'step' => in_array($this->option('step'), ServerUpdate::STEPS) ? $this->option('step') : null,
            'from_commit' => $this->isCommit($this->option('from')) ? $this->option('from') : null,
            'to_commit' => $this->isCommit($this->option('to')) ? $this->option('to') : null,
            'message' => $this->option('message') ? Str::limit($this->option('message'), 490) : null,
            'finished_at' => $isFinished ? now() : null,
        ]));

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{commit: string, date: string, subject: string}>
     */
    private function readChanges(): array
    {
        $input = stream_isatty(STDIN) ? '' : (string) stream_get_contents(STDIN);

        return collect(explode("\n", $input))
            ->map(fn (string $line) => explode("\t", trim($line), 3))
            ->filter(fn (array $parts) => count($parts) === 3 && $this->isCommit($parts[0]))
            ->take(self::MAX_CHANGES)
            ->map(fn (array $parts) => [
                'commit' => $parts[0],
                'date' => $parts[1],
                'subject' => Str::limit(mb_scrub($parts[2]), 200),
            ])
            ->values()
            ->all();
    }

    private function isCommit(?string $value): bool
    {
        return preg_match('/^[0-9a-f]{40}$/', (string) $value) === 1;
    }

    private function invalid(string $message): int
    {
        $this->error($message);

        return self::INVALID;
    }
}

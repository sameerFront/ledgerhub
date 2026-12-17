<?php

namespace Tests\Fixtures\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Tests\Fixtures\Models\Note;

/**
 * Carries a tenant-owned model, which the worker reloads before handle() runs.
 */
class RecordVisibleNotes implements ShouldQueue
{
    use Queueable;

    public function __construct(public Note $note) {}

    public function handle(): void
    {
        Cache::put('visible-notes', [
            'carried' => $this->note->body,
            'all' => Note::query()->orderBy('id')->pluck('body')->all(),
        ]);
    }
}

<?php

namespace App\Jobs;

use App\Models\LibraryBook;
use App\Models\PastPaper;
use App\Services\Tutor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;
use Throwable;

/** Counts the pages of a library book or past paper; for a paper, also reads out its questions. */
class PreparePdf implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $tries = 1;

    public function __construct(public Model $item) {}

    public function handle(Tutor $tutor): void
    {
        ini_set('memory_limit', '512M');
        $data = ['pages' => count((new Parser)->parseFile(Storage::path($this->item->path))->getPages()), 'status' => 'ready'];

        if ($this->item instanceof PastPaper) {
            $data['questions'] = $tutor->paperQuestions(base64_encode(Storage::get($this->item->path)));
        }
        $this->item->update($data);
    }

    public function failed(?Throwable $e): void
    {
        $this->item->update(['status' => 'failed']);
    }
}

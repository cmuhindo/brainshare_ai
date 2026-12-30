<?php

namespace App\Jobs;

use App\Models\Book;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;
use Throwable;

class IndexBook implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $tries = 1;

    public function __construct(public Book $book) {}

    public function handle(): void
    {
        ini_set('memory_limit', '512M');

        $pages = (new Parser)->parseFile(Storage::path($this->book->path))->getPages();
        $this->book->chunks()->delete();
        $found = 0;

        foreach ($pages as $number => $page) {
            $text = trim(preg_replace('/\s+/u', ' ', mb_scrub($page->getText())));

            // About 1,200 characters per passage, split at word boundaries.
            foreach (explode("\n", wordwrap($text, 1200, "\n")) as $piece) {
                if (strlen($piece) > 80) {
                    $this->book->chunks()->create(['page' => $number + 1, 'content' => $piece]);
                    $found++;
                }
            }
        }

        $this->book->update([
            'pages' => count($pages),
            'status' => $found ? 'ready' : 'failed',
            'error' => $found ? null : 'No text found. Scanned books need OCR before upload.',
        ]);
    }

    public function failed(?Throwable $e): void
    {
        $this->book->update(['status' => 'failed', 'error' => mb_substr((string) $e?->getMessage(), 0, 250)]);
    }
}

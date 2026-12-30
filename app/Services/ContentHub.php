<?php

namespace App\Services;

use App\Models\BookChunk;

/** The primary knowledge source: passages from the PDFs the admin uploaded. */
class ContentHub
{
    private const STOPWORDS = ['the', 'and', 'for', 'are', 'was', 'what', 'how', 'why', 'does', 'with', 'from', 'that',
        'this', 'about', 'can', 'you', 'explain', 'between', 'into', 'its', 'when', 'where', 'which', 'who', 'give',
        'tell', 'please', 'define', 'describe', 'their', 'they', 'have', 'has'];

    public static function terms(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]{3,}/u', mb_strtolower($text), $m);

        return array_slice(array_values(array_unique(array_diff($m[0], self::STOPWORDS))), 0, 12);
    }

    /** @return array<int, array{title:string, page:int, text:string}> */
    public function search(string $query, string $level, int $limit = 6): array
    {
        $terms = self::terms($query);
        if (! $terms) {
            return [];
        }

        // Rank in SQL by how many distinct search words each passage contains.
        $score = implode(' + ', array_fill(0, count($terms), '(CASE WHEN LOWER(book_chunks.content) LIKE ? THEN 1 ELSE 0 END)'));
        $likes = array_map(fn ($t) => "%{$t}%", $terms);

        return BookChunk::query()
            ->join('books', 'books.id', '=', 'book_chunks.book_id')
            ->where('books.status', 'ready')
            ->whereRaw("({$score}) >= ?", [...$likes, min(2, count($terms))])
            ->orderByRaw("({$score}) DESC", $likes)
            ->orderByRaw('CASE WHEN books.level = ? THEN 0 ELSE 1 END', [$level])
            ->limit($limit)
            ->get(['books.title', 'book_chunks.page', 'book_chunks.content'])
            ->map(fn ($r) => ['title' => $r->title, 'page' => (int) $r->page, 'text' => $r->content])
            ->all();
    }
}

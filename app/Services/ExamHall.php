<?php

namespace App\Services;

use App\Jobs\MarkAttempt;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Support\Level;
use Illuminate\Support\Facades\DB;

/** Exam rules, shared by the web portal and the mobile API. */
class ExamHall
{
    public static function level(User $user): string
    {
        return Level::detect((string) $user->class_level) ?? trim((string) $user->class_level);
    }

    public static function today(): string
    {
        return now(config('brainshare.exam_timezone'))->toDateString();
    }

    public function papers(User $user): array
    {
        $exams = Exam::where('level', self::level($user))->where('status', 'ready')
            ->where('day', '<=', self::today())->orderByDesc('day')->orderBy('subject')->limit(40)->get();
        $attempts = ExamAttempt::where('user_id', $user->id)->whereIn('exam_id', $exams->pluck('id'))->get()->keyBy('exam_id');

        return $exams->map(function (Exam $exam) use ($attempts) {
            $attempt = $attempts->get($exam->id);
            $closed = now()->gte($exam->closes_at);
            $state = match (true) {
                $attempt && $closed => 'results',
                $attempt && $attempt->open() => 'continue',
                (bool) $attempt => 'submitted',
                $closed => 'missed',
                now()->lt($exam->opens_at) => 'not open yet',
                default => 'start',
            };

            return [
                'id' => $exam->id, 'subject' => $exam->subject, 'day' => substr((string) $exam->day, 0, 10),
                'minutes' => $exam->minutes, 'state' => $state,
                'opens' => $this->clock($exam->opens_at), 'closes' => $this->clock($exam->closes_at),
            ];
        })->filter(fn ($p) => $p['state'] !== 'missed')->values()->all();
    }

    /** Starts the clock, or returns the sitting already under way. */
    public function start(User $user, int $examId): ExamAttempt
    {
        $exam = Exam::where('status', 'ready')->where('level', self::level($user))->findOrFail($examId);
        $existing = ExamAttempt::where('exam_id', $exam->id)->where('user_id', $user->id)->first();
        if ($existing) {
            return $existing;
        }
        abort_unless(now()->gte($exam->opens_at) && now()->lt($exam->closes_at), 422, 'This exam is not open.');

        // Same questions for everyone, in a different order for each student.
        $layout = $exam->questions()->get()->shuffle()->map(fn ($q) => [
            'id' => $q->id,
            'options' => $q->type === 'choice' ? collect(array_keys($q->options))->shuffle()->values()->all() : [],
        ])->values()->all();
        abort_unless($layout, 422, 'This exam has no questions.');

        return ExamAttempt::createOrFirst(['exam_id' => $exam->id, 'user_id' => $user->id], [
            'layout' => $layout,
            'total' => count($layout),
            'started_at' => now(),
            'deadline_at' => now()->addMinutes($exam->minutes)->min($exam->closes_at),
        ]);
    }

    public function attempt(User $user, int $examId): ExamAttempt
    {
        return ExamAttempt::with('exam')->where('user_id', $user->id)->where('exam_id', $examId)->firstOrFail();
    }

    /** The paper while sitting it, or the results once the exam has closed. */
    public function view(User $user, int $examId): array
    {
        $attempt = $this->attempt($user, $examId);
        $closed = now()->gte($attempt->exam->closes_at);
        $sitting = $attempt->open();
        $data = [
            'id' => $examId, 'subject' => $attempt->exam->subject,
            'state' => $sitting ? 'sitting' : ($closed && $attempt->score !== null ? 'results' : 'waiting'),
            'closes' => $this->clock($attempt->exam->closes_at),
            'seconds_left' => $sitting ? max(0, (int) now()->diffInSeconds($attempt->deadline_at, false)) : 0,
            'score' => null, 'total' => $attempt->total, 'questions' => [],
        ];
        if ($data['state'] === 'waiting') {
            return $data;
        }

        $questions = $attempt->exam->questions()->get()->keyBy('id');
        $answers = $attempt->answers ?? [];
        foreach ($attempt->layout as $row) {
            $q = $questions->get($row['id']);
            if (! $q) {
                continue;
            }
            $item = [
                'id' => $q->id, 'type' => $q->type, 'question' => $q->question,
                'options' => array_map(fn ($i) => ['value' => (string) $i, 'text' => $q->options[$i]], $row['options']),
                'given' => (string) ($answers[$q->id] ?? ''),
            ];
            if (! $sitting) {
                $item['right'] = (bool) ($attempt->marks[$q->id] ?? false);
                $item['answer'] = $q->type === 'choice' ? $q->options[(int) $q->answer] : $q->answer;
                $item['explanation'] = $q->explanation;
            }
            $data['questions'][] = $item;
        }
        if (! $sitting) {
            $data['score'] = $attempt->score;
        }

        return $data;
    }

    /** Saves answers during the sitting. The app sends them all, so a dropped connection repairs itself. */
    public function save(User $user, int $examId, array $answers): ExamAttempt
    {
        return DB::transaction(function () use ($user, $examId, $answers) {
            $attempt = ExamAttempt::where('user_id', $user->id)->where('exam_id', $examId)->lockForUpdate()->firstOrFail();
            abort_unless($attempt->open(), 422, 'Time is up for this exam.');

            $saved = $attempt->answers ?? [];
            foreach ($attempt->layout as $row) {
                if (array_key_exists($row['id'], $answers)) {
                    $saved[$row['id']] = mb_substr((string) $answers[$row['id']], 0, 500);
                }
            }
            $attempt->update(['answers' => $saved]);

            return $attempt;
        });
    }

    public function finish(ExamAttempt $attempt): void
    {
        $end = now()->min($attempt->deadline_at);
        // Only the first caller submits, so an attempt is never marked twice by accident.
        $claimed = ExamAttempt::whereKey($attempt->id)->whereNull('submitted_at')->update([
            'submitted_at' => now(),
            'seconds' => (int) abs($attempt->started_at->diffInSeconds($end)),
        ]);
        if ($claimed) {
            MarkAttempt::dispatch($attempt);
        }
    }

    /** Ranks students on closed exams: total points (percentage per paper), then least time. */
    public function leaderboard(User $viewer, array $filters): array
    {
        $from = match ($filters['period'] ?? 'month') {
            'day' => now(config('brainshare.exam_timezone'))->subDay()->toDateString(),
            'week' => now(config('brainshare.exam_timezone'))->subDays(7)->toDateString(),
            'month' => now(config('brainshare.exam_timezone'))->startOfMonth()->toDateString(),
            'term' => config('brainshare.term_start'),
            default => null,
        };

        $rows = DB::table('exam_attempts as a')
            ->join('exams as e', 'e.id', '=', 'a.exam_id')
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->whereNotNull('a.score')->where('e.closes_at', '<=', now())->where('e.status', 'ready')
            ->when($from, fn ($q) => $q->where('e.day', '>=', $from))
            ->when($filters['level'] ?? null, fn ($q, $v) => $q->where('e.level', $v))
            ->when($filters['subject'] ?? null, fn ($q, $v) => $q->where('e.subject', $v))
            ->when(($filters['scope'] ?? '') === 'school', fn ($q) => $viewer->school_id
                ? $q->where('u.school_id', $viewer->school_id)->whereNotNull('u.approved_at')
                : $q->where('u.school', $viewer->school)->where('u.district', $viewer->district)->where('u.country', $viewer->country))
            ->groupBy('u.id', 'u.name', 'u.school', 'u.leaderboard_hidden')
            ->selectRaw('u.id, u.name, u.school, u.leaderboard_hidden, COUNT(*) as papers, SUM(a.score * 100.0 / a.total) as points, SUM(a.seconds) as seconds')
            ->orderByDesc('points')->orderBy('seconds')->limit(50)->get();

        return $rows->values()->map(function ($r, $i) use ($viewer) {
            $mine = (int) $r->id === $viewer->id;
            $hidden = $r->leaderboard_hidden && ! $mine;

            return [
                'rank' => $i + 1,
                // First name and initial only: these are children.
                'name' => $hidden ? 'Anonymous student' : $this->shortName($r->name),
                'school' => $hidden ? '' : $r->school,
                'papers' => (int) $r->papers,
                'points' => (int) round($r->points),
                'average' => (int) round($r->points / $r->papers),
                'you' => $mine,
                // Needed only to award prizes.
                ...($viewer->role === 'admin' ? ['id' => (int) $r->id] : []),
            ];
        })->all();
    }

    private function shortName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));

        return count($parts) > 1 ? $parts[0].' '.mb_substr(end($parts), 0, 1).'.' : $parts[0];
    }

    private function clock($time): string
    {
        return $time->copy()->setTimezone(config('brainshare.exam_timezone'))->format('j M H:i');
    }
}

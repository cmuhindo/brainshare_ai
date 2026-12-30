<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateExam;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\ExamSubject;
use App\Services\ExamHall;
use App\Support\Level;
use Illuminate\Http\Request;

class AdminExamController extends Controller
{
    public function index()
    {
        return view('admin.exams', [
            'subjects' => ExamSubject::orderBy('level')->orderBy('subject')->get(),
            'exams' => Exam::where('day', '>=', ExamHall::today())->withCount('questions')->orderBy('day')->get(),
        ]);
    }

    public function addSubject(Request $request)
    {
        $data = $request->validate(['subject' => 'required|string|max:60', 'level' => 'required|string|max:30']);
        ExamSubject::firstOrCreate([
            'subject' => ucwords(strtolower(trim($data['subject']))),
            'level' => Level::detect($data['level']) ?? trim($data['level']),
        ]);

        return back()->with('status', 'Added. Its papers will be written within a few minutes.');
    }

    public function removeSubject(ExamSubject $subject)
    {
        $subject->delete();

        return back()->with('status', 'No new papers will be set for it.');
    }

    public function show(Exam $exam)
    {
        return view('admin.exam', ['exam' => $exam->load('questions')]);
    }

    public function removeQuestion(ExamQuestion $question)
    {
        $this->mustBeUnopened(Exam::findOrFail($question->exam_id));
        $question->delete();

        return back()->with('status', 'Question removed.');
    }

    public function regenerate(Exam $exam)
    {
        $this->mustBeUnopened($exam);
        $exam->update(['status' => 'pending']);
        GenerateExam::dispatch($exam);

        return redirect('/admin/exams')->with('status', 'Writing a new paper.');
    }

    /** A faulty paper can be withdrawn at any time. It then drops off the leaderboard. */
    public function withdraw(Exam $exam)
    {
        $exam->update(['status' => 'withdrawn']);

        return redirect('/admin/exams')->with('status', 'Paper withdrawn.');
    }

    private function mustBeUnopened(Exam $exam): void
    {
        abort_if($exam->attempts()->exists(), 422, 'Students have started this paper. Withdraw it instead.');
    }
}

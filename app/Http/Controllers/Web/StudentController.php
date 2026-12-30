<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\StudyController;
use App\Http\Controllers\Controller;
use App\Services\Tutor;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use JsonException;
use RuntimeException;

/** Web pages for students. The rules live in the API's StudyController, so web and mobile behave alike. */
class StudentController extends Controller
{
    public function __construct(private StudyController $study) {}

    public function learn(Request $request)
    {
        return view('student.learn', [
            'courses' => $this->study->courses($request),
            'conversations' => $this->study->conversations($request),
            'notes' => $this->study->notes($request),
        ]);
    }

    /** "What do you want to learn about today?" The two buttons choose questions or a full course. */
    public function start(Request $request, Tutor $tutor)
    {
        $topic = $request->validate(['topic' => 'required|string|max:200', 'choice' => 'required|in:ask,course'])['topic'];

        if ($request->input('choice') === 'course') {
            $request->merge(['text' => $topic]);

            return view('student.confirm', ['topic' => $topic, 'level' => $this->study->level($request)['level']]);
        }

        $request->merge(['question' => $topic]);

        return $this->ask($request, $tutor);
    }

    public function chat(Request $request, ?int $id = null)
    {
        return view('student.chat', ['conversation' => $id ? $this->study->conversation($request, $id) : null]);
    }

    public function ask(Request $request, Tutor $tutor)
    {
        set_time_limit(600);

        try {
            $reply = $this->study->ask($request, $tutor);
        } catch (RequestException|ConnectionException|JsonException|RuntimeException $e) {
            // Database errors are also RuntimeExceptions; report everything so it reaches the log.
            report($e);
            $id = (int) $request->input('conversation_id');

            return redirect($id ? "/chat/{$id}" : '/chat')
                ->withInput(['question' => $request->input('question')])
                ->withErrors(['question' => 'BrainShare could not answer just now. Please send it again.']);
        }

        return redirect("/chat/{$reply['conversation_id']}#latest");
    }

    public function createCourse(Request $request)
    {
        return redirect('/courses/'.$this->study->createCourse($request)->id);
    }

    public function course(Request $request, int $id)
    {
        return view('student.course', ['course' => $this->study->course($request, $id)]);
    }

    public function retry(Request $request, int $id)
    {
        $this->study->retryCourse($request, $id);

        return redirect("/courses/{$id}");
    }

    public function lesson(Request $request, int $id)
    {
        return view('student.lesson', ['lesson' => $this->study->lesson($request, $id)]);
    }

    public function quiz(Request $request, int $id)
    {
        $result = $this->study->submitQuiz($request, $id);

        return redirect("/lessons/{$id}#test")->with('result', $result)->withInput();
    }
}

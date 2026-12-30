<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\OversightController as Oversight;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Web pages for parents and teachers, using the same access rules as the mobile app. */
class OversightController extends Controller
{
    public function __construct(private Oversight $oversight) {}

    public function students(Request $request)
    {
        return view('oversight.students', ['students' => $this->oversight->students($request)]);
    }

    public function link(Request $request)
    {
        try {
            $child = $this->oversight->link($request);
        } catch (NotFoundHttpException $e) {
            return back()->withErrors(['link_code' => 'No student has that code. Check it and try again.']);
        }

        return redirect('/students')->with('status', "{$child['name']} added.");
    }

    public function progress(Request $request, int $id)
    {
        return view('oversight.progress', $this->oversight->progress($request, $id));
    }

    public function note(Request $request, int $id)
    {
        $this->oversight->note($request, $id);

        return redirect("/students/{$id}")->with('status', 'Guidance saved.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\SpartanKnowledge;
use Illuminate\Http\Request;

class SpartanController extends Controller
{
    public function page()
    {
        return view('pages.ask_spartan', ['pageTitle' => 'Ask Spartan']);
    }

    public function chat(Request $request)
    {
        $message = $request->input('message');
        if (!is_string($message) || trim($message) === '') {
            return response()->json(['error' => 'Please enter a question.'], 422);
        }
        if (mb_strlen($message) > 2000) {
            return response()->json(['error' => 'Keep your question within 2,000 characters.'], 422);
        }
        $previous = $request->boolean('reset_context') ? null : $request->session()->get('spartan.topic');
        $answer = SpartanKnowledge::answer(trim($message), is_string($previous) ? $previous : null);
        if ($answer['topic']) $request->session()->put('spartan.topic', $answer['topic']);
        if ($request->boolean('reset_context') && !$answer['topic']) $request->session()->forget('spartan.topic');
        $user = current_user();
        if ($answer['topic'] === 'track_application' && ($user['role'] ?? '') === 'student') {
            $answer['reply'] = spartan_personalized_track_reply($user, getDB()) ?? $answer['reply'];
            $answer['sources'] = ['Your signed-in ARTEMIS application records'];
        }
        if (($user['role'] ?? '') !== 'student') {
            foreach ($answer['actions'] as &$action) {
                if (str_starts_with($action['path'], '/student/')) {
                    $action['path'] = '/login';
                    $action['label'] = 'Sign in to student services';
                }
            }
            unset($action);
        }
        return response()->json($answer + ['time' => now()->format('H:i'), 'mode' => 'oca-guidance'])
            ->header('Cache-Control', 'no-store, private');
    }
}

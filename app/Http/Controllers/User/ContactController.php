<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index(Request $request)
    {
        if ($request->user()) {
            return redirect()->route($request->user()->isAdmin() ? 'admin.support-chat' : 'support-chat');
        }

        return view('shared.contact');
    }

    public function store(Request $request)
    {
        abort_if($request->user() !== null, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'subject' => ['nullable', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
        ]);

        ContactMessage::create($data);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Your message is on its way. We usually reply within one working day.'], 201);
        }

        return back()->with('success', 'Your message is on its way. We usually reply within one working day.');
    }
}

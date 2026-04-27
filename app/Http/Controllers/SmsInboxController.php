<?php

namespace App\Http\Controllers;

use App\Models\SmsMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SmsInboxController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        $messages = SmsMessage::where('user_id', $user->id)
            ->latest()
            ->paginate(15);

        return view('inbox.index', compact('messages'));
    }

    public function show($id)
    {
        $message = SmsMessage::where('user_id', Auth::id())->findOrFail($id);
        return view('inbox.show', compact('message'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IntentController extends Controller
{
    /**
     * A logged-out user tapped a gated action (Follow/Save). Stash the intent + where to return,
     * then send them to log in. CompletesAuthFlow performs it and returns them here after auth.
     */
    public function start(Request $request): RedirectResponse
    {
        $action = $request->query('action');
        $id = (int) $request->query('id');
        $return = $request->query('return');
        $return = (is_string($return) && str_starts_with($return, '/')) ? $return : null;

        if (in_array($action, ['follow', 'save'], true) && $id) {
            $label = null;
            if ($action === 'follow') {
                $label = optional(User::find($id))->username;
            }
            session(['auth_intent' => compact('action', 'id', 'label', 'return')]);
        }

        return redirect()->route('login');
    }
}

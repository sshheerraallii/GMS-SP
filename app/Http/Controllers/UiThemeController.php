<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ApplyUiTheme;
use Illuminate\Http\Request;

/** V9-P1: the "new look / classic look" switch in the header. */
class UiThemeController extends Controller
{
    public function switch(Request $request)
    {
        $data = $request->validate([
            'theme' => 'required|in:classic,v2',
        ]);

        $user = $request->user();
        $user->forceFill(['ui_theme' => $data['theme']])->save();

        return back()->with(
            'success',
            $data['theme'] === ApplyUiTheme::V2
                ? 'Switched to the new look. The button in the header takes you back any time.'
                : 'Back on the classic look.'
        );
    }
}

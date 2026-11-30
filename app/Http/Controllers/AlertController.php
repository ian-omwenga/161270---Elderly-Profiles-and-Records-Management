<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use Illuminate\Support\Facades\Auth;

class AlertController extends Controller
{
    /* Mark alert as read */
    public function markAsRead(Alert $alert)
    {
        /* Verify alert belongs to current family user */
        if ($alert->family_user_id !== Auth::id()) {
            abort(403);
        }

        $alert->update([
            'is_read' => true,
        ]);

        return back()->with('success', 'Alert marked as read.');
    }
}

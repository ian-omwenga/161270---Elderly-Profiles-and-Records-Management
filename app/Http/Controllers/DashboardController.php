<?php

namespace App\Http\Controllers;

use App\Models\CareVisit;
use App\Models\ElderProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        /* Redirect user to their role-specific dashboard */
        if ($user->role === 'caregiver') {
            return redirect()->route('caregiver.dashboard');
        }
        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        /* Fetch elder profiles belonging to this family member */
        $allFamilyElders = ElderProfile::where('created_by', $user->id)->get();

        if ($allFamilyElders->isEmpty()) {
            return redirect()
                ->route('elder.create')
                ->with('info', 'Please complete an elder care profile to get started.');
        }

        $selectedId = $request->query('elder_id', $allFamilyElders->first()->id);
        $elder = $allFamilyElders->firstWhere('id', (int) $selectedId) ?? $allFamilyElders->first();
        $elder->load(['medicationList', 'allergyList', 'assignedCaregiver']);

        /* Most recent care visit */
        $latestVisit = CareVisit::where('elder_id', $elder->id)
            ->with(['caregiver', 'sentimentResult'])
            ->orderByDesc('visit_date')
            ->first();

        /* Recent care visit history */
        $recentVisits = CareVisit::where('elder_id', $elder->id)
            ->with(['caregiver', 'sentimentResult'])
            ->orderByDesc('visit_date')
            ->limit(5)
            ->get();

        /* Health trend scores across visits */
        $healthTrends = CareVisit::where('elder_id', $elder->id)
            ->orderBy('visit_date')
            ->limit(10)
            ->get([
                'visit_date',
                'mood_score',
                'appetite_score',
                'pain_level',
            ]);

        /* Unread alerts for this family account */
        $alerts = DB::table('alerts')
            ->where('family_user_id', $user->id)
            ->where('is_read', false)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        /* Calculate medication adherence percentage */
        $medicationTotal = CareVisit::where('elder_id', $elder->id)->count();
        $medicationTaken = CareVisit::where('elder_id', $elder->id)
            ->where('medication_taken', true)
            ->count();

        $medicationAdherence = $medicationTotal > 0
            ? round(($medicationTaken / $medicationTotal) * 100)
            : null;

        /* Latest recorded health scores */
        $latestMood = $latestVisit?->mood_score;
        $latestAppetite = $latestVisit?->appetite_score;
        $latestPain = $latestVisit?->pain_level;

        return view('dashboard', compact(
            'elder',
            'allFamilyElders',
            'latestVisit',
            'recentVisits',
            'healthTrends',
            'alerts',
            'medicationAdherence',
            'latestMood',
            'latestAppetite',
            'latestPain'
        ));
    }
}

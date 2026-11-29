<?php

namespace App\Http\Controllers;

use App\Models\CareVisit;
use App\Models\ElderProfile;
use App\Services\SentimentAnalysisService;
use Illuminate\Support\Facades\Auth;

class CaregiverDashboardController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $caregiver */
        $caregiver = Auth::user();

        // Ensure all notes issued by this caregiver have accurate VADER polarity scores
        app(SentimentAnalysisService::class)->ensureVisitsScored($caregiver->id);

        // Elders assigned specifically to this caregiver ONLY
        $query = ElderProfile::with(['medicationList', 'allergyList']);

        if ($caregiver->role !== 'admin') {
            $query->where('assigned_caregiver_id', $caregiver->id);
        }

        $assignedElders = $query->get();

        $myVisits = CareVisit::where('caregiver_id', $caregiver->id)
            ->with(['elder', 'sentimentResult'])
            ->orderByDesc('visit_date')
            ->get();

        $stats = [
            'total_assigned_elders' => $assignedElders->count(),
            'visits_conducted' => $myVisits->count(),
            'visits_this_week' => CareVisit::where('caregiver_id', $caregiver->id)
                ->where('visit_date', '>=', now()->startOfWeek())
                ->count(),
            'alerts_triggered' => CareVisit::where('caregiver_id', $caregiver->id)
                ->whereHas('sentimentResult', fn($q) => $q->where('flagged', true))
                ->count(),
        ];

        return view('caregiver.dashboard', compact('caregiver', 'assignedElders', 'myVisits', 'stats'));
    }
}

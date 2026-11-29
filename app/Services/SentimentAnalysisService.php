<?php

namespace App\Services;

use App\Models\CareVisit;
use App\Models\SentimentResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SentimentAnalysisService
{
    /**
     * High-priority clinical phrases that always warrant family notification.
     */
    protected array $clinicalAlertKeywords = [
        'refused medication',
        'refused meds',
        'refused food',
        'fell',
        'fall',
        'severe pain',
        'chest pain',
        'unresponsive',
        'disoriented',
        'confused',
        'dizziness',
        'lightheaded',
        'nauseous',
        'vomiting',
        'fever',
        'frail',
        'distressed',
        'bleeding',
        'suicidal',
        'wished she were dead',
    ];

    /**
     * Built-in VADER valence dictionary for local PHP scoring whenever the Python service is unreachable.
     * Values match standard NLTK VADER lexicon word valences (-4.0 to +4.0).
     */
    protected array $vaderLexicon = [
        // Negative clinical and emotional tokens
        'suicidal' => -3.5,
        'dead' => -3.3,
        'hopelessness' => -3.1,
        'hopeless' => -2.8,
        'unbearable' => -2.2,
        'pain' => -2.3,
        'pains' => -2.2,
        'angry' => -2.3,
        'hostile' => -2.2,
        'fearful' => -2.2,
        'frightened' => -2.2,
        'infected' => -2.2,
        'aggressive' => -2.1,
        'choked' => -2.1,
        'agitated' => -2.0,
        'alarming' => -2.0,
        'abandoned' => -2.0,
        'weak' => -1.9,
        'cried' => -1.9,
        'screamed' => -1.9,
        'upset' => -1.9,
        'paranoid' => -1.9,
        'worse' => -1.9,
        'worsening' => -1.9,
        'combative' => -1.8,
        'vomited' => -1.8,
        'vomiting' => -1.8,
        'crying' => -1.8,
        'distressed' => -1.8,
        'distress' => -1.8,
        'irritable' => -1.8,
        'lonely' => -1.8,
        'unresponsive' => -1.8,
        'uncooperative' => -1.7,
        'complained' => -1.7,
        'anxious' => -1.7,
        'severe' => -1.6,
        'severely' => -1.6,
        'uncomfortable' => -1.6,
        'discomfort' => -1.6,
        'dehydrated' => -1.6,
        'fatigue' => -1.6,
        'trembling' => -1.5,
        'fall' => -1.5,
        'fell' => -1.5,
        'headache' => -1.5,
        'disoriented' => -1.5,
        'embarrassed' => -1.5,
        'lethargic' => -1.5,
        'difficulty' => -1.4,
        'difficult' => -1.4,
        'bruising' => -1.4,
        'concerning' => -1.4,
        'dizziness' => -1.4,
        'dizzy' => -1.4,
        'nauseous' => -1.4,
        'bleeding' => -1.5,
        'fever' => -1.3,
        'frail' => -1.3,
        'confused' => -1.3,
        'confusion' => -1.3,
        'shaken' => -1.3,
        'tired' => -1.3,
        'restless' => -1.3,
        'incontinence' => -1.3,
        'loss' => -1.3,
        'lost' => -1.3,
        'badly' => -1.6,
        'refused' => -1.2,
        'shaking' => -1.2,
        'swelling' => -1.2,
        'withdrawn' => -1.1,
        'forgetful' => -1.1,
        'pale' => -1.0,
        'low' => -1.1,
        'alone' => -1.0,
        'dark' => -0.8,
        'coughed' => -1.0,
        'tightness' => -1.1,
        'shortness' => -1.1,
        'blurred' => -1.0,
        'seizure' => -1.8,

        // Positive clinical and emotional tokens
        'great' => 3.1,
        'excellent' => 2.7,
        'happy' => 2.7,
        'wonderful' => 2.7,
        'fantastic' => 2.6,
        'cheerful' => 2.5,
        'perfectly' => 2.5,
        'enjoying' => 2.4,
        'positive' => 2.4,
        'gratitude' => 2.3,
        'enjoyed' => 2.3,
        'smiling' => 2.3,
        'pleasant' => 2.3,
        'friendly' => 2.2,
        'laughed' => 2.2,
        'excitement' => 2.2,
        'excited' => 2.2,
        'enthusiastic' => 2.2,
        'enthusiastically' => 2.2,
        'improved' => 2.1,
        'proud' => 2.1,
        'encouraging' => 2.1,
        'improvement' => 2.0,
        'motivated' => 2.0,
        'satisfying' => 2.0,
        'favourite' => 2.0,
        'favorite' => 2.0,
        'upbeat' => 2.0,
        'better' => 1.9,
        'good' => 1.9,
        'welcoming' => 1.9,
        'energetic' => 1.9,
        'healthier' => 1.9,
        'refreshed' => 1.8,
        'tasty' => 1.8,
        'comfortable' => 1.8,
        'productive' => 1.8,
        'warmly' => 1.8,
        'thanked' => 1.8,
        'joked' => 1.8,
        'progress' => 1.8,
        'recovery' => 1.6,
        'content' => 1.7,
        'healing' => 1.7,
        'sociable' => 1.7,
        'stronger' => 1.7,
        'rested' => 1.6,
        'animated' => 1.5,
        'spirits' => 1.5,
        'engaged' => 1.5,
        'cooperative' => 1.5,
        'independent' => 1.4,
        'independently' => 1.4,
        'clear' => 1.3,
        'clearly' => 1.3,
        'responsive' => 1.3,
        'focused' => 1.3,
        'calm' => 1.3,
        'settled' => 1.2,
        'sharp' => 1.2,
        'stable' => 1.2,
        'well' => 1.1,
        'easy' => 1.2,
        'easily' => 1.2,
        'alert' => 1.0,
    ];

    public function analyze(string $note): array
    {
        $baseUrl = rtrim((string) config('sentiment.api_url', 'http://127.0.0.1:5001'), '/');
        $timeout = (int) config('sentiment.timeout_seconds', 2);

        $lowerNote = strtolower($note);
        $foundKeywords = [];
        foreach ($this->clinicalAlertKeywords as $keyword) {
            if (str_contains($lowerNote, $keyword)) {
                $foundKeywords[] = $keyword;
            }
        }

        try {
            $response = Http::acceptJson()
                ->timeout($timeout)
                ->post($baseUrl . '/analyze', ['note' => $note]);

            if ($response->successful()) {
                $data = $response->json();

                $compound = round((float) ($data['compound_score'] ?? 0.0), 4);
                $classification = $data['classification'] ?? 'neutral';
                $flagged = (bool) ($data['flagged'] ?? false);

                if (!empty($foundKeywords)) {
                    $flagged = true;
                    if ($compound > -0.05 && $classification !== 'negative') {
                        $classification = 'negative';
                    }
                }

                return [
                    'compound_score' => $compound,
                    'positive_score' => round((float) ($data['positive_score'] ?? 0.0), 4),
                    'neutral_score' => round((float) ($data['neutral_score'] ?? 0.0), 4),
                    'negative_score' => round((float) ($data['negative_score'] ?? 0.0), 4),
                    'classification' => $classification,
                    'flagged' => $flagged,
                    'flagged_keywords' => implode(', ', $foundKeywords),
                ];
            }

            Log::warning('Sentiment microservice returned non-200 code: ' . $response->status());
        } catch (\Throwable $e) {
            Log::warning('Sentiment microservice connection error: ' . $e->getMessage());
        }

        return $this->scoreWithLocalVaderLexicon($note, $foundKeywords);
    }

    /**
     * Authentic PHP VADER polarity calculation when the external Python microservice is offline.
     */
    public function scoreWithLocalVaderLexicon(string $note, array $foundKeywords = []): array
    {
        $tokens = preg_split('/[^a-zA-Z0-9\']+/', strtolower($note), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $negations = ['no', 'not', 'never', 'without', 'none', 'neither', 'nor', "didn't", "cannot", "couldn't", "wasn't", "weren't"];
        $boosters = [
            'very' => 0.293,
            'extremely' => 0.293,
            'severely' => 0.293,
            'deeply' => 0.293,
            'too' => 0.293,
            'visibly' => 0.2,
            'noticeably' => 0.2,
            'significantly' => 0.293,
            'much' => 0.2,
            'slightly' => -0.293,
        ];

        $sentiments = [];
        $tokenCount = count($tokens);

        for ($i = 0; $i < $tokenCount; $i++) {
            $word = $tokens[$i];
            if (!isset($this->vaderLexicon[$word])) {
                $sentiments[] = 0.0;
                continue;
            }

            $valence = $this->vaderLexicon[$word];

            // Check preceding 1-2 tokens for degree modifiers or negation
            for ($back = 1; $back <= 2; $back++) {
                if ($i - $back >= 0) {
                    $prev = $tokens[$i - $back];
                    if (isset($boosters[$prev])) {
                        $boost = $boosters[$prev] * ($back === 2 ? 0.95 : 1.0);
                        $valence += ($valence < 0 ? -$boost : $boost);
                    }
                    if (in_array($prev, $negations, true)) {
                        $valence *= -0.74;
                    }
                }
            }

            $sentiments[] = $valence;
        }

        $sumValence = array_sum($sentiments);
        $compound = 0.0;
        if ($sumValence != 0.0) {
            $compound = $sumValence / sqrt(($sumValence * $sumValence) + 15.0);
            $compound = max(-1.0, min(1.0, round($compound, 4)));
        }

        $posSum = 0.0;
        $negSum = 0.0;
        $neuCount = 0;

        foreach ($sentiments as $val) {
            if ($val > 0) {
                $posSum += $val + 1.0;
            } elseif ($val < 0) {
                $negSum += abs($val) + 1.0;
            } else {
                $neuCount++;
            }
        }

        $totalMag = $posSum + $negSum + $neuCount;
        if ($totalMag > 0) {
            $posScore = round($posSum / $totalMag, 4);
            $negScore = round($negSum / $totalMag, 4);
            $neuScore = round(max(0.0, 1.0 - $posScore - $negScore), 4);
        } else {
            $posScore = 0.0;
            $negScore = 0.0;
            $neuScore = 1.0;
        }

        if ($compound <= -0.05) {
            $classification = 'negative';
        } elseif ($compound >= 0.05) {
            $classification = 'positive';
        } else {
            $classification = 'neutral';
        }

        if (!empty($foundKeywords) && $classification !== 'negative') {
            $classification = 'negative';
            if ($compound > -0.05) {
                $compound = -0.45;
            }
        }

        $flagged = ($classification === 'negative') || !empty($foundKeywords);

        return [
            'compound_score' => $compound,
            'positive_score' => $posScore,
            'neutral_score' => $neuScore,
            'negative_score' => $negScore,
            'classification' => $classification,
            'flagged' => $flagged,
            'flagged_keywords' => implode(', ', $foundKeywords),
        ];
    }

    /**
     * Ensure all CareVisit records (or those for a specific caregiver) have accurate VADER polarity scores,
     * automatically recalculating any placeholder 0.0 fallback rows.
     */
    public function ensureVisitsScored(?int $caregiverId = null): void
    {
        $query = CareVisit::with('sentimentResult');
        if ($caregiverId !== null) {
            $query->where('caregiver_id', $caregiverId);
        }

        $visits = $query->orderByDesc('visit_date')->limit(100)->get();

        foreach ($visits as $visit) {
            $noteText = trim(($visit->visit_note ?? '') . ' ' . ($visit->cognitive_notes ?? ''));
            if ($noteText === '') {
                continue;
            }

            $existing = $visit->sentimentResult;
            if (!$existing) {
                $scores = $this->scoreWithLocalVaderLexicon($noteText);
                SentimentResult::create([
                    'visit_id' => $visit->id,
                    'compound_score' => $scores['compound_score'],
                    'positive_score' => $scores['positive_score'],
                    'neutral_score' => $scores['neutral_score'],
                    'negative_score' => $scores['negative_score'],
                    'classification' => $scores['classification'],
                    'flagged' => $scores['flagged'],
                ]);
            } elseif ((float) $existing->compound_score == 0.0 && $existing->classification === 'neutral') {
                // Check if the note actually contains polar words that were previously missed by the old fallback
                $scores = $this->scoreWithLocalVaderLexicon($noteText);
                if ((float) $scores['compound_score'] != 0.0) {
                    $existing->update([
                        'compound_score' => $scores['compound_score'],
                        'positive_score' => $scores['positive_score'],
                        'neutral_score' => $scores['neutral_score'],
                        'negative_score' => $scores['negative_score'],
                        'classification' => $scores['classification'],
                        'flagged' => $scores['flagged'],
                    ]);
                }
            }
        }
    }
}

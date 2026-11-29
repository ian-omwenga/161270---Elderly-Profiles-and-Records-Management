@extends('layouts.app')

@section('title', 'AI Sentiment Analysis')

@section('content')
<link rel="stylesheet" href="{{ asset('css/sentiment.css') }}">

@php
    $isAdminView = $isAdmin ?? (auth()->check() && auth()->user()->role === 'admin');
    $isCaregiverView = $isCaregiver ?? (auth()->check() && auth()->user()->role === 'caregiver');
    $totalIssuedNotes = array_sum($distribution);
@endphp

<div class="sentiment-page">
    <div class="sentiment-page-heading">
        <div>
            @if($isAdminView)
                <div class="eyebrow">Admin Console / Platform Sentiment Analytics</div>
                <h1>Platform Sentiment Analytics</h1>
                <p>Aggregate VADER classification counts and caregiver submission records. Clinical note text is hidden to protect patient privacy.</p>
            @elseif($isCaregiverView)
                <div class="eyebrow">Caregiver Portal / Sentiment Insights</div>
                <h1>Issued Caregiver Notes & Sentiment Polarity</h1>
                <p>Complete record of all clinical visit notes you have issued and their VADER sentiment polarity scores.</p>
            @else
                <div class="eyebrow">Dashboard / Family Overview</div>
                <h1>AI Sentiment Analysis</h1>
                <p>Review emotional language and potential concerns in caregiver visit notes.</p>
            @endif
        </div>
        <div class="heading-actions">
            <a class="button button-light" href="{{ route('sentiment.index', [], false) }}">Reset filters</a>
            <a class="button button-primary" href="{{ route('sentiment.export', [], false) }}">Export report</a>
        </div>
    </div>

    @if(session('status'))
        <div class="sentiment-message">{{ session('status') }}</div>
    @endif

    @if($flaggedCount > 0)
        <section class="flag-banner" aria-live="polite">
            <div class="flag-icon">!</div>
            <div class="flag-content">
                @if($isAdminView)
                    <h2>{{ $flaggedCount }} caregiver note{{ $flaggedCount === 1 ? '' : 's' }} flagged across the platform</h2>
                    <p>VADER classified one or more visit submissions as negative. Individual clinical note content remains encrypted and restricted to authorized family members and assigned caregivers.</p>
                @elseif($isCaregiverView)
                    <h2>{{ $flaggedCount }} of your issued note{{ $flaggedCount === 1 ? '' : 's' }} registered negative polarity</h2>
                    <p>VADER detected negative clinical or emotional polarity (compound score &le; -0.05) and notified the respective family dashboard.</p>
                @else
                    <h2>{{ $flaggedCount }} note{{ $flaggedCount === 1 ? '' : 's' }} flagged for family review</h2>
                    <p>VADER detected negative sentiment in one or more notes. Review the original observations and contact the caregiver when clarification is needed.</p>
                @endif
            </div>
            <a class="button button-danger" href="#recent-results">Review notes</a>
        </section>
    @else
        <section class="calm-banner">
            <div>
                <h2>No negative-sentiment notes are currently flagged</h2>
                <p>New analyses will appear here after caregiver notes have been processed.</p>
            </div>
        </section>
    @endif

    <form class="filter-panel" method="GET" action="{{ route('sentiment.index', [], false) }}">
        <div class="filter-field">
            <label for="from">From date</label>
            <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}">
        </div>
        <div class="filter-field">
            <label for="to">To date</label>
            <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}">
        </div>
        <div class="filter-field">
            <label for="classification">Sentiment Polarity</label>
            <select id="classification" name="classification">
                <option value="">All classifications</option>
                @foreach(['negative' => 'Negative', 'neutral' => 'Neutral', 'positive' => 'Positive'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['classification'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="button button-primary" type="submit">Apply filters</button>
    </form>

    @if($isAdminView)
        <section class="metric-grid">
            <article class="metric-card">
                <div class="metric-label">Total notes flagged</div>
                <div class="metric-value">{{ number_format($flaggedCount) }}</div>
                <div class="metric-note">Triggered negative VADER alert</div>
            </article>
            <article class="metric-card">
                <div class="metric-label">Positive notes</div>
                <div class="metric-value">{{ number_format($distribution['positive'] ?? 0) }}</div>
                <div class="metric-note">Compound score &ge; +0.05</div>
            </article>
            <article class="metric-card">
                <div class="metric-label">Neutral notes</div>
                <div class="metric-value">{{ number_format($distribution['neutral'] ?? 0) }}</div>
                <div class="metric-note">Compound score between -0.05 and +0.05</div>
            </article>
            <article class="metric-card">
                <div class="metric-label">Negative notes</div>
                <div class="metric-value">{{ number_format($distribution['negative'] ?? 0) }}</div>
                <div class="metric-note">Compound score &le; -0.05</div>
            </article>
        </section>
    @elseif($isCaregiverView)
        <section class="metric-grid">
            <article class="metric-card">
                <div class="metric-label">Total notes issued</div>
                <div class="metric-value">{{ number_format($totalIssuedNotes) }}</div>
                <div class="metric-note">All care notes submitted by you</div>
            </article>
            <article class="metric-card">
                <div class="metric-label">Positive polarity notes</div>
                <div class="metric-value">{{ number_format($distribution['positive'] ?? 0) }}</div>
                <div class="metric-note">Compound score &ge; +0.05</div>
            </article>
            <article class="metric-card">
                <div class="metric-label">Neutral polarity notes</div>
                <div class="metric-value">{{ number_format($distribution['neutral'] ?? 0) }}</div>
                <div class="metric-note">Compound score between -0.05 and +0.05</div>
            </article>
            <article class="metric-card">
                <div class="metric-label">Negative polarity notes</div>
                <div class="metric-value">{{ number_format($distribution['negative'] ?? 0) }}</div>
                <div class="metric-note">Compound score &le; -0.05 (Flagged)</div>
            </article>
        </section>
    @else
        <section class="metric-grid">
            <article class="metric-card">
                <div class="metric-label">Average compound score</div>
                <div class="metric-value">{{ $averageScore === null ? '—' : number_format($averageScore, 2) }}</div>
                <div class="metric-note">Last 48 hours · range −1 to +1</div>
            </article>
            <article class="metric-card">
                <div class="metric-label">Flagged notes</div>
                <div class="metric-value">{{ number_format($flaggedCount) }}</div>
                <div class="metric-note">Negative VADER classification</div>
            </article>
            <article class="metric-card">
                <div class="metric-label">Unread family alerts</div>
                <div class="metric-value">{{ number_format($unreadAlerts) }}</div>
                <div class="metric-note">Alerts awaiting review</div>
            </article>
            <article class="metric-card">
                <div class="metric-label">Last analysis</div>
                <div class="metric-value metric-value-small">
                    {{ $latestAnalysis ? \Carbon\Carbon::parse($latestAnalysis)->diffForHumans() : 'No analyses yet' }}
                </div>
                <div class="metric-note">Based on saved analysis records</div>
            </article>
        </section>
    @endif

    <section class="chart-grid">
        <article class="panel chart-panel">
            <div class="panel-heading">
                <div>
                    <h2>7-day sentiment polarity trend</h2>
                    <p>Average compound polarity score by visit date. Empty dates are shown as gaps.</p>
                </div>
                <span class="score-key">Compound score</span>
            </div>
            <div class="chart-wrap">
                <canvas id="sentimentTrendChart" aria-label="Seven-day sentiment trend chart"></canvas>
                <p id="trendEmpty" class="chart-empty" hidden>No analysed visits in the last seven days.</p>
            </div>
        </article>

        <article class="panel chart-panel distribution-panel">
            <div class="panel-heading">
                <div>
                    <h2>Polarity distribution</h2>
                    <p>Total notes classified under positive, neutral, and negative polarity.</p>
                </div>
            </div>
            <div class="distribution-list">
                @foreach(['negative' => 'Negative', 'neutral' => 'Neutral', 'positive' => 'Positive'] as $key => $label)
                    @php
                        $totalAnalyses = array_sum($distribution);
                        $percentage = $totalAnalyses > 0 ? round(($distribution[$key] / $totalAnalyses) * 100) : 0;
                    @endphp
                    <div class="distribution-row">
                        <div class="distribution-label">
                            <span class="sentiment-dot dot-{{ $key }}"></span>
                            <span>{{ $label }}</span>
                            <strong>{{ $distribution[$key] }}</strong>
                        </div>
                        <div class="distribution-track">
                            <div class="distribution-fill fill-{{ $key }}" style="width: {{ $percentage }}%"></div>
                        </div>
                        <span class="distribution-percent">{{ $percentage }}%</span>
                    </div>
                @endforeach
            </div>
            <p class="privacy-note">Sentiment reflects wording polarity, not a medical diagnosis.</p>
        </article>
    </section>

    <section class="panel results-panel" id="recent-results">
        <div class="panel-heading">
            <div>
                @if($isAdminView)
                    <h2>Caregiver sentiment submission log</h2>
                    <p>Showing caregiver attribution and VADER classification metrics (raw clinical note text hidden for privacy).</p>
                @elseif($isCaregiverView)
                    <h2>All issued caregiver notes & polarity scores</h2>
                    <p>Showing all visit notes you have issued alongside their VADER compound and component polarity scores.</p>
                @else
                    <h2>Recent visit-note analyses</h2>
                    <p>Showing up to 100 records matching your filters.</p>
                @endif
            </div>
            <span class="result-count">{{ $results->count() }} records</span>
        </div>

        @if($results->isEmpty())
            <div class="empty-state">
                <h3>No sentiment results found</h3>
                <p>Once a caregiver submits a visit note and VADER analyses it, the saved result and polarity score will appear here.</p>
            </div>
        @else
            <div class="table-scroll">
                <table class="sentiment-table">
                    <thead>
                        <tr>
                            <th>Visit date</th>
                            <th>Elder</th>
                            @if($isAdminView)
                                <th>Caregiver</th>
                                <th>Note privacy status</th>
                            @elseif($isCaregiverView)
                                <th>Issued caregiver note</th>
                                <th>Polarity breakdown (Pos / Neu / Neg)</th>
                            @else
                                <th>Caregiver</th>
                                <th>Caregiver note</th>
                            @endif
                            <th>Compound polarity</th>
                            <th>Classification</th>
                            <th>Flag status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($results as $result)
                            <tr>
                                <td>{{ $result->visit_date ? \Carbon\Carbon::parse($result->visit_date)->format('d M Y') : '—' }}</td>
                                <td><strong>{{ $result->elder_name }}</strong></td>
                                @if($isAdminView)
                                    <td>
                                        <strong style="display:block; color:#0f172a;">{{ $result->caregiver_name ?? 'Assigned Caregiver' }}</strong>
                                        @if(!empty($result->caregiver_email))
                                            <span style="font-size:11.5px; color:#64748b;">{{ $result->caregiver_email }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span style="display:inline-block; padding:4px 10px; border-radius:6px; background:#f8fafc; border:1px solid #e2e8f0; color:#64748b; font-size:11.5px; font-style:italic;">
                                            Protected clinical record (Note hidden for patient privacy)
                                        </span>
                                    </td>
                                @elseif($isCaregiverView)
                                    <td class="note-cell" style="max-width:420px; color:#1e293b; font-weight:500;">
                                        "{{ $result->visit_note ?: 'No clinical note text recorded.' }}"
                                    </td>
                                    <td style="font-family:monospace; font-size:12px; color:#475569;">
                                        Pos: {{ number_format((float) ($result->positive_score ?? 0), 2) }} ·
                                        Neu: {{ number_format((float) ($result->neutral_score ?? 0), 2) }} ·
                                        Neg: {{ number_format((float) ($result->negative_score ?? 0), 2) }}
                                    </td>
                                @else
                                    <td>
                                        <strong style="display:block; color:#0f172a;">{{ $result->caregiver_name ?? 'Assigned Caregiver' }}</strong>
                                    </td>
                                    <td class="note-cell">{{ \Illuminate\Support\Str::limit($result->visit_note ?? '', 180) }}</td>
                                @endif
                                <td class="score-cell">
                                    <strong>{{ ((float) $result->compound_score > 0 ? '+' : '') . number_format((float) $result->compound_score, 4) }}</strong>
                                </td>
                                <td><span class="sentiment-pill pill-{{ $result->classification }}">{{ ucfirst($result->classification) }}</span></td>
                                <td>
                                    @if($result->flagged)
                                        <span class="review-status review-needed">Flagged</span>
                                    @else
                                        <span class="review-status">Not flagged</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <p class="disclaimer">This feature is decision support only. VADER sentiment classifications assist in monitoring home-care visit trends while protecting patient privacy.</p>
</div>

<script>
    window.elderCareSentimentData = {
        labels: @json($trendLabels),
        scores: @json($trendScores)
    };
</script>
<script src="{{ asset('js/sentiment.js') }}" defer></script>
@endsection

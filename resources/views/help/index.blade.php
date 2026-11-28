@extends('layouts.app')
@section('title', 'Help & User Guide')
@section('content')
<link rel="stylesheet" href="{{ asset('css/help.css') }}?v=20261027a">
<div class="user-guide" id="user-guide">
    <header class="guide-heading">
        <div>
            <p class="guide-eyebrow">YOUR WORKSPACE HANDBOOK</p>
            <h1>Help &amp; User Guide</h1>
            <p class="guide-intro">{{ $guide['intro'] }}</p>
            <span class="guide-role"><span class="material-symbols-outlined" aria-hidden="true">badge</span>{{ $guide['label'] }}</span>
        </div>
        <div class="guide-heading-actions">
            <a class="guide-button" href="{{ route($guide['start'], $guide['query']) }}"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>Open my dashboard</a>
            <button class="guide-button" type="button" id="guide-print"><span class="material-symbols-outlined" aria-hidden="true">print</span>Print / Save PDF</button>
        </div>
    </header>

    <section class="guide-journey" aria-labelledby="guide-journey-title">
        <div class="guide-section-heading"><div><p class="guide-eyebrow">START HERE</p><h2 id="guide-journey-title">Your workflow at a glance</h2></div><span class="guide-small">Follow the steps. Open a topic for the details.</span></div>
        <ol class="guide-flow">
            @foreach($guide['journey'] as $step)<li><span>{{ $loop->iteration }}</span><strong>{{ $step }}</strong></li>@endforeach
        </ol>
        <div class="guide-legend" aria-label="Reading the interface"><span><i class="guide-dot guide-dot-blue"></i>Filled bronze button: primary action</span><span><i class="guide-dot guide-dot-amber"></i>Amber: pending or needs attention</span><span><i class="guide-dot guide-dot-red"></i>Red: warning or removal — read the label</span></div>
    </section>

    <div class="guide-tools">
        <div class="guide-search-wrap"><span class="material-symbols-outlined" aria-hidden="true">search</span><label class="guide-sr-only" for="guide-search">Search this role’s guide</label><input id="guide-search" type="search" placeholder="Search actions, buttons or problems…" autocomplete="off" aria-describedby="guide-search-status"></div>
        <div class="guide-tool-actions"><button type="button" class="guide-text-button" id="guide-expand">Expand all</button><button type="button" class="guide-text-button" id="guide-collapse">Collapse all</button></div>
    </div>
    <p id="guide-search-status" class="guide-small" role="status" aria-live="polite">{{ collect($guide['sections'])->sum(fn($s) => count($s['articles'])) }} instructions for {{ $guide['label'] }}. Search includes steps and troubleshooting.</p>
    <div class="guide-layout">
        <nav class="guide-toc" aria-label="Guide topics"><h2>In this guide</h2>
            @foreach($guide['sections'] as $section)<a href="#{{ $section['id'] }}" data-guide-toc="{{ $section['id'] }}"><span class="material-symbols-outlined" aria-hidden="true">{{ $section['icon'] }}</span><span>{{ $section['title'] }}</span><small>{{ count($section['articles']) }}</small></a>@endforeach
            <a href="#guide-visual-title"><span class="material-symbols-outlined" aria-hidden="true">image</span><span>Visual reference &amp; screenshot</span></a>
            <p>Only the guide for your signed-in role is shown. Instructions explain the current system; they do not perform actions.</p>
        </nav>
        <div class="guide-content">
            <p id="guide-no-results" class="guide-empty" hidden>No matching instructions. Try “upload”, “study plan” or “password”, or clear the search.</p>
            @foreach($guide['sections'] as $section)
                <section class="guide-topic" id="{{ $section['id'] }}" data-guide-section>
                    <div class="guide-topic-heading"><span class="guide-topic-icon material-symbols-outlined" aria-hidden="true">{{ $section['icon'] }}</span><h2>{{ $section['title'] }}</h2>
                        @if($section['route'])<a href="{{ route($section['route'], $section['query']) }}" class="guide-page-link">Open page<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a>@endif
                    </div>
                    @foreach($section['articles'] as $article)
                        <details class="guide-article" data-guide-article @if($loop->parent->first && $loop->first) open @endif>
                            <summary><span class="guide-article-number">{{ $loop->parent->iteration }}.{{ $loop->iteration }}</span><span><strong>{{ $article['title'] }}</strong><span class="guide-article-description">{{ $article['summary'] }}</span></span><span class="material-symbols-outlined guide-chevron" aria-hidden="true">expand_more</span></summary>
                            <div class="guide-article-body">
                                <ol class="guide-steps">@foreach($article['steps'] as $step)<li>{{ $step }}</li>@endforeach</ol>
                                <div class="guide-outcome"><span class="material-symbols-outlined" aria-hidden="true">task_alt</span><p><strong>What happens next</strong>{{ $article['result'] }}</p></div>
                                @if($article['note'])<aside class="guide-note"><span class="material-symbols-outlined" aria-hidden="true">info</span><p><strong>Before you continue</strong>{{ $article['note'] }}</p></aside>@endif
                            </div>
                        </details>
                    @endforeach
                </section>
            @endforeach
            <section class="guide-visual" aria-labelledby="guide-visual-title">
                <div><p class="guide-eyebrow">VISUAL REFERENCE</p><h2 id="guide-visual-title">How to read a screen</h2><p>These illustrations explain the controls without using student records. They are examples, not a live form.</p></div>
                <div class="guide-screen" role="img" aria-label="Screen illustration: sidebar for navigation, page title, filters, record area and a primary action">
                    <div class="guide-screen-nav"><strong>1 · Navigate</strong><span>Overview</span><span>Your role’s tools</span><span class="guide-screen-active">Help &amp; User Guide</span></div>
                    <div class="guide-screen-body"><div class="guide-screen-title">2 · Check the page &amp; record</div><div class="guide-screen-filter">3 · Search / filter to find the right item</div><div class="guide-screen-record">4 · Review fields, evidence &amp; status</div><div class="guide-screen-action">5 · Save → read the confirmation</div></div>
                </div>
                <div class="guide-visual-pair"><div><span class="guide-role">Pending review</span><p>A submission is waiting for a decision.</p></div><div><span class="guide-role guide-role-green">Approved</span><p>A decision was recorded. Check its scope and evidence.</p></div></div>
                @if(file_exists(public_path('images/help/'.$guide['key'].($guide['key']==='pd'?'.jpg':'.png'))))
                    <details class="guide-screenshot"><summary>View an actual {{ $guide['label'] }} screen</summary><figure><a href="{{ asset('images/help/'.$guide['key'].($guide['key']==='pd'?'.jpg':'.png')) }}" target="_blank" rel="noopener"><img src="{{ asset('images/help/'.$guide['key'].($guide['key']==='pd'?'.jpg':'.png')) }}" alt="{{ $guide['label'] }} screen captured using a labeled local demo account. The guide is available from Support in the sidebar." loading="lazy" width="1093" height="827"></a><figcaption>Earlier local demo interface, retained as a visual reference. Current spacing and control labels may differ. Demo identities and empty states are intentional; the screenshot does not certify PLO data or university configuration. Open the image to enlarge it.</figcaption></figure></details>
                @endif
                @if(file_exists(public_path('images/help/communication.png')))
                    <details class="guide-screenshot"><summary>See notification priority controls</summary><figure><a href="{{ asset('images/help/communication.png') }}" target="_blank" rel="noopener"><img src="{{ asset('images/help/communication.png') }}" alt="Private notification drawer showing the High priority filter and My Activity tab, with no fabricated alerts." loading="lazy" width="1093" height="827"></a><figcaption>The shared notification controls are available to all roles. This local demo capture contains no private message content or real academic results.</figcaption></figure></details>
                @endif
            </section>
            <footer class="guide-footer">Need more help? Contact your university’s portal administrator with the page, action and error message. Use an approved channel for student documents. Never include passwords or reset links.</footer>
        </div>
    </div>
</div>
<script src="{{ asset('js/help.js') }}?v=20261027a" defer></script>
@endsection

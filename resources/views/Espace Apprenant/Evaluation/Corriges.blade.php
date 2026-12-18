@extends('template-student')
@section('content')
<div class="contenu_dashboard">
    <header class="top dashboard">
        <div class="title-section">
            <h3>Corrigés publiés</h3>
        </div>
        <div class="nav">
            @include('partials.student-pill')
        </div>
    </header>

    <div class="homework_container">
        @include('partials.evaluation-filters', ['modules' => $modules, 'results' => $corriges, 'statuses' => ['note' => 'Noté', 'pas-note' => 'Pas noté']])

        <div class="section_header">
            <div class="section_header_text">
                <h1>Corrigés publiés</h1>
                <p>Fichiers de correction des devoirs et exercices de votre groupe.</p>
            </div>
        </div>

        <div class="homework_list">
            @forelse ($corriges as $evaluation)
                <div class="homework_item">
                    <div class="hw_info_section">
                        <div class="hw_badges">
                            <span class="category_tag">{{ $evaluation->module?->NomMod }}</span>
                            @if ($gradedEvaluationIds->contains($evaluation->CodeEval))
                                <span class="deadline_badge normal"><i class="fa-solid fa-circle-check"></i> Noté</span>
                            @endif
                        </div>
                        <h4 class="hw_title">{{ $evaluation->TitreEval }}</h4>
                    </div>
                    <div class="hw_actions">
                        <a class="btn_action btn_pdf" href="{{ Storage::disk('public')->url($evaluation->FichierCorrection) }}" target="_blank" rel="noopener">
                            <i class="fa-solid fa-file-circle-check"></i> Voir le corrigé
                        </a>
                    </div>
                </div>
            @empty
                <p style="padding: 24px; color: var(--color-text-muted);">Aucun corrigé n'a encore été publié pour votre groupe.</p>
            @endforelse
        </div>

        {{ $corriges->links('partials.pagination') }}
    </div>
</div>
@endsection

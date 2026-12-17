@extends('template-student')
@section('content')
<div class="contenu_dashboard">
    <header class="top dashboard">
        <div class="title-section">
            <h3>Corrections</h3>
        </div>
        <div class="nav">
            @include('partials.student-pill')
        </div>
    </header>

    <div class="homework_container">
        @include('partials.evaluation-filters')

        <section data-filter-section>
        <div class="section_header">
            <div class="section_header_text">
                <h1>Mes corrections</h1>
                <p>Notes et commentaires de vos formateurs sur les travaux que vous avez rendus.</p>
            </div>
        </div>

        <div class="homework_list">
            @forelse ($corrected as $rendu)
                <div class="homework_item" data-type="{{ $rendu->evaluation->estExercice() ? 'exercice' : 'devoir' }}" data-category="{{ $rendu->evaluation->module?->NomMod ?? 'Autre' }}" data-corrige="{{ $rendu->evaluation->FichierCorrection ? 1 : 0 }}" data-note="1">
                    <div class="hw_info_section">
                        <div class="hw_badges">
                            <span class="category_tag">{{ $rendu->evaluation->module?->NomMod }}</span>
                            <span class="deadline_badge normal"><i class="fa-solid fa-circle-check"></i> Note : {{ rtrim(rtrim(number_format((float) $rendu->correction->Note, 2, ',', ''), '0'), ',') }}</span>
                        </div>
                        <h4 class="hw_title">{{ $rendu->evaluation->TitreEval }}</h4>
                        <p>{{ $rendu->correction->Commentaire ?: 'Aucun commentaire.' }}</p>
                        <small>Corrigé par {{ $rendu->correction->professeur?->nom_complet ?? 'l’administration' }}</small>
                    </div>
                    <div class="hw_actions">
                        <a class="btn_action btn_pdf" href="{{ Storage::disk('public')->url($rendu->FichierRendu) }}" target="_blank" rel="noopener">
                            <i class="fa-solid fa-eye"></i> Mon rendu
                        </a>
                    </div>
                </div>
            @empty
                <p style="padding: 24px; color: var(--color-text-muted);">Aucun de vos travaux n'a encore été corrigé.</p>
            @endforelse
        </div>

        </section>

        <section data-filter-section>
        <div class="section_header">
            <div class="section_header_text">
                <h1>Corrigés publiés</h1>
                <p>Fichiers de correction des devoirs et exercices de votre groupe.</p>
            </div>
        </div>

        <div class="homework_list">
            @forelse ($corriges as $evaluation)
                <div class="homework_item" data-type="{{ $evaluation->estExercice() ? 'exercice' : 'devoir' }}" data-category="{{ $evaluation->module?->NomMod ?? 'Autre' }}" data-corrige="1" data-note="{{ $gradedEvaluationIds->contains($evaluation->CodeEval) ? 1 : 0 }}">
                    <div class="hw_info_section">
                        <div class="hw_badges">
                            <span class="category_tag">{{ $evaluation->module?->NomMod }}</span>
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
        </section>
    </div>
</div>

<script src="{{ asset('Elements/js/student-evaluation-filters.js') }}"></script>
@endsection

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
        <div class="section_header">
            <div class="section_header_text">
                <h1>Mes corrections</h1>
                <p>Notes et commentaires de vos formateurs sur les travaux que vous avez rendus.</p>
            </div>
        </div>

        <div class="homework_list">
            @forelse ($corrected as $rendu)
                <div class="homework_item" data-category="{{ $rendu->evaluation->cours?->module?->NomMod }}">
                    <div class="hw_info_section">
                        <div class="hw_badges">
                            <span class="category_tag">{{ $rendu->evaluation->cours?->module?->NomMod }}</span>
                            <span class="deadline_badge normal"><i class="fa-solid fa-circle-check"></i> Note : {{ rtrim(rtrim(number_format((float) $rendu->correction->Note, 2, ',', ''), '0'), ',') }} / {{ rtrim(rtrim(number_format((float) $rendu->evaluation->NoteMaxEval, 2, ',', ''), '0'), ',') }}</span>
                        </div>
                        <h4 class="hw_title">{{ $rendu->evaluation->TitreEval }}</h4>
                        <p>{{ $rendu->correction->Commentaire ?: 'Aucun commentaire.' }}</p>
                        <small>Corrigé par {{ $rendu->evaluation->professeur?->nom_complet }}</small>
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
    </div>
</div>
@endsection

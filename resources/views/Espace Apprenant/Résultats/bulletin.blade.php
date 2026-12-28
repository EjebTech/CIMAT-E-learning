@extends('template-student')

@section('content')
<div class="contenu_dashboard student_results_page">
    <header class="top dashboard">
        <div class="title-section">
            <i class="fa-solid fa-file-lines"></i>
            <h3>Mon bulletin</h3>
        </div>

        <div class="nav">
            @include('partials.student-pill')
        </div>
    </header>

    <main class="results_content">
        <style>
            .bulletin_page table { width: 100%; border-collapse: collapse; margin-bottom: 16px; background: #fff; }
            .bulletin_page th, .bulletin_page td { padding: 8px 10px; border: 1px solid var(--color-border, #e2e8f0); text-align: left; vertical-align: top; }
            .bulletin_page .bulletin_entete > tbody > tr > td { border: none; padding: 0; }
            .bulletin_page .bulletin_marque { width: 45%; vertical-align: middle; }
            .bulletin_page .bulletin_titre { font-size: 1.8rem; font-weight: 700; }
            .bulletin_page .bulletin_identite th { width: 28%; }
            .bulletin_page .bulletin_module_titre { font-size: 1.05rem; }
            .bulletin_page .bulletin_formateur { font-weight: 400; font-size: .85rem; margin-left: 8px; }
            .bulletin_page .bulletin_droite { text-align: right; white-space: nowrap; }
            .bulletin_page .bulletin_mention { font-size: .85rem; color: #b45309; }
            .bulletin_page .bulletin_total td { font-weight: 700; }
        </style>

        <section class="results_panel bulletin_page">
            <div class="results_panel_header">
                <div>
                    <h2>{{ $groupe->NomGroupe }}</h2>
                    <p>Valeurs enregistrées à la clôture du groupe</p>
                </div>
                <div class="bulletin_actions">
                    <a class="btn_bulletin" href="{{ route('Etudiant.bulletins.pdf', ['group' => $groupe]) }}"><i class="fa-solid fa-file-pdf"></i> Télécharger en PDF</a>
                    <a class="btn_bulletin btn_bulletin_secondaire" href="{{ route('Etudiant.resultats') }}">Retour aux résultats</a>
                </div>
            </div>

            @php($logoSource = $logo === null ? null : asset($logo))
            <div class="table_scroll">
                @include('partials.bulletin')
            </div>
        </section>
    </main>
</div>
@endsection

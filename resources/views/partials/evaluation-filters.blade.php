{{-- Filtres combinables des pages d'évaluations de l'apprenant : formulaire GET traité côté serveur. --}}
@php
    $statuses ??= [];
    $currentSearch = request('q', '');
    $currentType = request('type', 'all');
    $currentModule = (string) request('matiere', 'all');
    $currentStatus = request('statut', 'all');
@endphp
<form class="filter_toolbar evaluation_filters" method="GET" action="{{ url()->current() }}" data-evaluation-filters>
    <div class="course_search_box">
        <i class="fa-solid fa-magnifying-glass" style="color: var(--color-text-muted);"></i>
        <input type="search" name="q" id="evaluationSearchInput" value="{{ $currentSearch }}" placeholder="Filtrer par matière ou titre..." aria-label="Rechercher par matière ou titre">
    </div>
    <div class="filter_selects">
        <label class="filter_select">
            <span>Type</span>
            <select name="type" id="evaluationTypeFilter" onchange="this.form.submit()">
                <option value="all">Tous</option>
                <option value="exercice" @selected($currentType === 'exercice')>Exercices</option>
                <option value="devoir" @selected($currentType === 'devoir')>Devoirs</option>
            </select>
        </label>
        <label class="filter_select">
            <span>Matière</span>
            <select name="matiere" id="evaluationModuleFilter" onchange="this.form.submit()">
                <option value="all">Toutes les matières</option>
                @foreach ($modules as $module)
                    <option value="{{ $module->IdMod }}" @selected($currentModule === (string) $module->IdMod)>{{ $module->NomMod }}</option>
                @endforeach
            </select>
        </label>
        @if ($statuses)
            <label class="filter_select">
                <span>Statut</span>
                <select name="statut" id="evaluationStatusFilter" onchange="this.form.submit()">
                    <option value="all">Tous</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($currentStatus === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        @endif
    </div>
    <div class="filter_summary">
        <span id="evaluationFilterCount" aria-live="polite">{{ $results->total() }} résultat(s)</span>
        <button type="submit" class="filter_btn">Filtrer</button>
        <a class="filter_btn" href="{{ url()->current() }}" id="evaluationFilterReset">Réinitialiser les filtres</a>
    </div>
</form>
@if ($results->isEmpty() && request()->hasAny(['q', 'type', 'matiere', 'statut']))
    <p id="evaluationNoResult" class="filter_no_result" role="status">Aucun résultat pour ces filtres.</p>
@endif

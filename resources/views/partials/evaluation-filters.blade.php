{{-- Filtres combinables des pages d'évaluations de l'apprenant, pilotés par student-evaluation-filters.js --}}
<div class="filter_toolbar evaluation_filters" data-evaluation-filters>
    <div class="course_search_box">
        <i class="fa-solid fa-magnifying-glass" style="color: var(--color-text-muted);"></i>
        <input type="search" id="evaluationSearchInput" placeholder="Filtrer par matière ou titre..." aria-label="Rechercher par matière ou titre">
    </div>
    <div class="filter_selects">
        <label class="filter_select">
            <span>Type</span>
            <select id="evaluationTypeFilter">
                <option value="all">Tous</option>
                <option value="exercice">Exercices</option>
                <option value="devoir">Devoirs</option>
            </select>
        </label>
        <label class="filter_select">
            <span>Matière</span>
            <select id="evaluationModuleFilter">
                <option value="all">Toutes les matières</option>
                @foreach ($modules as $module)
                    <option value="{{ $module->NomMod }}">{{ $module->NomMod }}</option>
                @endforeach
            </select>
        </label>
        <label class="filter_select">
            <span>Statut</span>
            <select id="evaluationStatusFilter">
                <option value="all">Tous</option>
                <option value="corrige">Corrigé</option>
                <option value="pas-corrige">Pas corrigé</option>
                <option value="note">Noté</option>
                <option value="pas-note">Pas noté</option>
            </select>
        </label>
    </div>
    <div class="filter_summary">
        <span id="evaluationFilterCount" aria-live="polite"></span>
        <button type="button" class="filter_btn" id="evaluationFilterReset">Réinitialiser les filtres</button>
    </div>
</div>
<p id="evaluationNoResult" class="filter_no_result" role="status" hidden>Aucun résultat pour ces filtres.</p>

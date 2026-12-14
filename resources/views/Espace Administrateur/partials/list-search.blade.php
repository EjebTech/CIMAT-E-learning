<form method="GET" action="{{ route($route) }}" role="search" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
    @if ($filtre ?? null)
        <input type="hidden" name="filtre" value="{{ $filtre }}">
    @endif
    <div class="admin_filter_search">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" name="q" value="{{ $search }}" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}">
    </div>
    <button type="submit" class="btn_admin_secondary">Rechercher</button>
    @if ($search !== '' || ($filtre ?? null))
        <a href="{{ route($route) }}">Réinitialiser</a>
    @endif
</form>

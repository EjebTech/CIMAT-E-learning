@php($selectedGroupId = $activeGroupId ?? $activeGroup?->IdGroupe ?? null)
<form class="global-group-banner" method="GET" action="{{ url()->current() }}">
    <label for="teacher-group">
        <i class="fa-solid fa-layer-group"></i>
        Sélectionnez le groupe à afficher :
    </label>
    <select id="teacher-group" name="groupe" aria-label="Choisir le groupe actif" onchange="this.form.submit()">
        @unless (isset($activeGroup))
            <option value="">Tous mes groupes</option>
        @endunless
        @foreach ($groupes as $groupe)
            <option value="{{ $groupe->IdGroupe }}" @selected($selectedGroupId === $groupe->IdGroupe)>{{ $groupe->NomGroupe }}{{ $groupe->periodeLibelle() ? ' · '.$groupe->periodeLibelle() : '' }}</option>
        @endforeach
    </select>
</form>

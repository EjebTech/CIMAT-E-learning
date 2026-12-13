<div class="course_groups">
    <span style="display:block;margin-bottom:6px;font-size:.875rem;font-weight:700;">Groupes destinataires</span>
    <div style="display:flex;flex-wrap:wrap;gap:.4rem 1.2rem;">
        @forelse ($groupes as $groupe)
            <label style="display:flex;align-items:center;gap:.4rem;font-weight:normal;">
                <input type="checkbox" name="Groupes[]" value="{{ $groupe->IdGroupe }}" style="width:auto;">
                {{ $groupe->NomGroupe }}
            </label>
        @empty
            <small style="color:#64748b;">Vous n’enseignez votre module dans aucun groupe.</small>
        @endforelse
    </div>
    @if ($errors->has('Groupes') || $errors->has('Groupes.*'))
        <small style="display:block;margin-top:.25rem;color:#dc2626;">{{ $errors->first('Groupes') ?: $errors->first('Groupes.*') }}</small>
    @endif
</div>

@php
    $courseGroups = $professeurs->flatMap->groupesDeSonModule()->unique('IdGroupe')->sortBy('NomGroupe');
@endphp
<div class="admin_form_group col_full" data-course-groups>
    <label>Groupes destinataires</label>
    <p data-course-groups-empty style="margin:0;font-size:.85rem;color:#64748b;">Choisissez d'abord un professeur</p>
    <div style="display:flex;flex-wrap:wrap;gap:.4rem 1.2rem;">
        @foreach ($courseGroups as $groupe)
            <label style="display:none;align-items:center;gap:.4rem;font-weight:normal;">
                <input type="checkbox" name="Groupes[]" value="{{ $groupe->IdGroupe }}" style="width:auto;"
                    data-professeurs="{{ $professeurs->filter(fn ($professeur) => $professeur->groupesDeSonModule()->contains('IdGroupe', $groupe->IdGroupe))->pluck('MatProf')->implode(',') }}"
                    @checked(in_array($groupe->IdGroupe, $checked))>
                {{ $groupe->NomGroupe }}
            </label>
        @endforeach
    </div>
    @if ($errors->has('Groupes') || $errors->has('Groupes.*'))
        <span style="color:red;font-size:.85rem;">{{ $errors->first('Groupes') ?: $errors->first('Groupes.*') }}</span>
    @endif
</div>

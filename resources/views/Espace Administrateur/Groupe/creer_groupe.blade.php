@extends('template-admin')
@section('title', 'Créer un groupe')

@section('content')
    @php
        $formData = [
            'formations' => $formations,
            'modules' => $modules,
            'etudiants' => $etudiants,
            'professeurs' => $professeurs,
            'mois' => $months,
            'old' => old('NomGroupe') === null && old('IdForm') === null ? null : [
                'etudiants' => array_map('strval', (array) old('Etudiants', [])),
                'professeurs' => (object) old('Professeurs', []),
            ],
        ];
    @endphp

    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>Créer un groupe</h1>
            <p>Formez le groupe, puis affectez ses étudiants et ses professeurs.</p>
        </div>
        <div class="admin_page_actions">
            <a class="btn_admin_secondary" href="{{ route('Administrateur.groupes') }}">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Retour aux groupes
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('Administrateur.creer-groupe') }}" id="createGroupForm">
        @csrf

        <section class="admin_card">
            <div class="admin_card_header">
                <h2><span class="form_step" data-step="1">1</span> Formation, session et nom</h2>
            </div>
            <div style="padding:20px;">
                <div class="admin_form_grid">
                    <div class="admin_form_group col_full">
                        <label for="group_formation">Formation</label>
                        <select id="group_formation" name="IdForm" required>
                            <option value="">-- Choisir une formation --</option>
                            @foreach ($formations as $formation)
                                <option value="{{ $formation['IdForm'] }}" @selected(old('IdForm') == $formation['IdForm'])>{{ $formation['NomForm'] }}</option>
                            @endforeach
                        </select>
                        @error('IdForm')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                    </div>
                    <div class="admin_form_group">
                        <label for="group_session_month">Mois de début</label>
                        <select id="group_session_month" name="SessionMois" required>
                            <option value="">-- Choisir un mois --</option>
                            @foreach ($months as $value => $label)
                                <option value="{{ $value }}" @selected(old('SessionMois') == $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('SessionInscription')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                    </div>
                    <div class="admin_form_group">
                        <label for="group_session_year">Année de début</label>
                        <select id="group_session_year" name="SessionAnnee" required>
                            <option value="">-- Choisir une année --</option>
                            @foreach ($years as $year)
                                <option value="{{ $year }}" @selected(old('SessionAnnee') == $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin_form_group">
                        <label for="group_session_end_month">Mois de fin</label>
                        <select id="group_session_end_month" name="SessionFinMois" required>
                            <option value="">-- Choisir un mois --</option>
                            @foreach ($months as $value => $label)
                                <option value="{{ $value }}" @selected(old('SessionFinMois') == $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('SessionFin')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                    </div>
                    <div class="admin_form_group">
                        <label for="group_session_end_year">Année de fin</label>
                        <select id="group_session_end_year" name="SessionFinAnnee" required>
                            <option value="">-- Choisir une année --</option>
                            @foreach ($endYears as $year)
                                <option value="{{ $year }}" @selected(old('SessionFinAnnee') == $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin_form_group col_full">
                        <label for="group_name">Nom du groupe</label>
                        <input type="text" id="group_name" name="NomGroupe" value="{{ old('NomGroupe') }}" maxlength="255" required>
                        @error('NomGroupe')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>
        </section>

        <section class="admin_card">
            <div class="admin_card_header">
                <h2><span class="form_step" data-step="2">2</span> Étudiants</h2>
                <button type="button" class="btn_admin_secondary" id="toggleStudents" hidden></button>
            </div>
            <div style="padding:20px;">
                <p id="studentPlaceholder" style="margin:0;color:#64748b;"></p>
                <div id="studentList" class="group_student_list"></div>
                <p id="studentCounter" style="margin:14px 0 0;font-weight:600;" aria-live="polite" hidden></p>
                @foreach (collect($errors->get('Etudiants'))->merge(collect($errors->get('Etudiants.*'))->flatten())->unique() as $message)
                    <span style="display:block;color:red;font-size:.85rem;">{{ $message }}</span>
                @endforeach
            </div>
        </section>

        <section class="admin_card">
            <div class="admin_card_header">
                <h2><span class="form_step" data-step="3">3</span> Professeur de chaque module</h2>
            </div>
            <div style="padding:20px;">
                <p id="teacherPlaceholder" style="margin:0;color:#64748b;"></p>
                <div id="teacherFields" class="admin_form_grid"></div>
                @foreach (collect($errors->get('Professeurs'))->merge(collect($errors->get('Professeurs.*'))->flatten())->unique() as $message)
                    <span style="display:block;color:red;font-size:.85rem;">{{ $message }}</span>
                @endforeach
            </div>
        </section>

        <section class="admin_card">
            <div class="admin_card_header">
                <h2>Description</h2>
            </div>
            <div style="padding:20px;">
                <div class="admin_form_grid single_col">
                    <div class="admin_form_group">
                        <label for="group_description">Description <small>(facultative)</small></label>
                        <textarea id="group_description" name="DescGroupe" rows="3">{{ old('DescGroupe') }}</textarea>
                        @error('DescGroupe')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div style="margin-top:18px;">
                    <button type="submit" class="btn_admin_primary" id="submitGroup" disabled>
                        <i class="fa-solid fa-people-group" aria-hidden="true"></i> Créer le groupe
                    </button>
                    <p id="missingFields" style="margin:10px 0 0;color:#64748b;font-size:.85rem;" aria-live="polite"></p>
                </div>
            </div>
        </section>
    </form>

    <script>
        window.groupFormData = @json($formData);
    </script>
    <script src="{{ asset('Elements/js/group-create.js') }}"></script>
@endsection

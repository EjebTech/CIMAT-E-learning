@extends('template-admin')
@section('title', 'Évaluations')

@section('content')
    @php
        $editFailed = $errors->any() && old('editing_evaluation_id');
    @endphp

    <div class="admin_page_header">
        <div class="admin_page_header_info">
            <h1>Gestion des évaluations</h1>
            <p>Créez et gérez les évaluations associées aux modules du CIMAT.</p>
        </div>
        <div class="admin_page_actions">
            <a href="{{ route('Administrateur.liste-corrections') }}" class="btn_admin_secondary">
                <i class="fa-solid fa-list-check"></i> Voir les corrections
            </a>
            <button class="btn_admin_primary" type="button" data-modal-open="createEvaluationModal">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Créer une évaluation
            </button>
        </div>
    </div>

    <section class="admin_stats_grid" aria-label="Statistiques des évaluations">
        <div class="admin_stat_card">
            <div class="admin_stat_icon stat_blue"><i class="fa-solid fa-clipboard-question"></i></div>
            <div class="admin_stat_content">
                <span class="admin_stat_val">{{ $total_evaluations }}</span>
                <span class="admin_stat_lbl">Total évaluations</span>
            </div>
        </div>
    </section>

    <div class="admin_filter_bar">
        @include('Espace Administrateur.partials.list-search', ['route' => 'Administrateur.liste-evaluations', 'placeholder' => 'Rechercher une évaluation...'])
    </div>

    <div class="admin_card">
        <div class="admin_card_header">
            <h2><i class="fa-solid fa-pen-ruler"></i> Liste des évaluations</h2>
        </div>
        <div class="admin_table_wrapper">
            <table class="admin_table">
                <thead>
                    <tr>
                        <th>Intitulé</th>
                        <th>Type</th>
                        <th>Module</th>
                        <th>Professeur</th>
                        <th>Groupe</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($evaluations as $evaluation)
                        <tr class="evaluation_item_row">
                            <td>
                                <div class="table_user_cell">
                                    <span class="table_avatar" style="background: #e0f2fe; color: #0284c7;">
                                        <i class="fa-solid fa-clipboard-list"></i>
                                    </span>
                                    <div>
                                        <strong>{{ $evaluation->TitreEval }}</strong>
                                        @if ($evaluation->FichierCorrection)
                                            <span class="badge_status badge_success">Correction publiée</span>
                                        @endif
                                        @if ($evaluation->Instructions)
                                            <small>{{ Str::limit($evaluation->Instructions, 70) }}</small>
                                        @endif
                                        @if ($evaluation->DateEcheance)
                                            <small>Échéance : {{ $evaluation->DateEcheance->format('d/m/Y \à H:i') }}
                                                @if ($evaluation->estEchue())<span class="badge_status badge_danger">Échue</span>@endif
                                            </small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge_status badge_info">{{ $evaluation->TypeEval }}</span></td>
                            <td>{{ $evaluation->module?->NomMod ?? '—' }}</td>
                            <td>{{ $evaluation->professeur?->nom_complet ?? '—' }}</td>
                            <td>{{ $evaluation->groupe?->NomGroupe ?? '—' }}</td>
                            <td>
                                <div class="table_actions">
                                    @if ($evaluation->FichierEval)
                                        <a href="{{ Storage::disk('public')->url($evaluation->FichierEval) }}"
                                            class="action_icon_btn" title="Consulter le fichier"
                                            target="_blank" rel="noopener noreferrer">
                                            <i class="fa-regular fa-file-lines"></i>
                                        </a>
                                    @endif
                                    <button
                                        type="button"
                                        class="action_icon_btn btn_edit_evaluation"
                                        data-modal-open="editEvaluationModal"
                                        data-id="{{ $evaluation->CodeEval }}"
                                        data-title="{{ $evaluation->TitreEval }}"
                                        data-type="{{ $evaluation->TypeEval }}"
                                        data-instructions="{{ $evaluation->Instructions }}"
                                        data-module="{{ $evaluation->IdMod }}"
                                        data-correction="{{ $evaluation->FichierCorrection ? Storage::disk('public')->url($evaluation->FichierCorrection) : '' }}"
                                        data-professor="{{ $evaluation->MatProf }}"
                                        data-deadline="{{ $evaluation->DateEcheance?->format('Y-m-d\TH:i') }}"
                                        data-group="{{ $evaluation->IdGroupe }}"
                                        title="Modifier">
                                        <i class="fa-regular fa-pen-to-square"></i>
                                    </button>
                                    <form action="{{ route('Administrateur.supprimer-evaluation', $evaluation) }}" method="POST"
                                        onsubmit="return confirm('Supprimer cette évaluation définitivement ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action_icon_btn btn_delete" title="Supprimer">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:2.5rem;color:#64748b;">
                                <i class="fa-solid fa-clipboard-question" style="font-size:2rem;opacity:.3;"></i>
                                <p style="margin-top:.8rem;">{{ $search !== '' ? "Aucun résultat pour « {$search} »" : "Aucune évaluation n'a encore été créée." }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6 flex justify-center">{{ $evaluations->links() }}</div>
    </div>

    <div class="admin_modal" id="createEvaluationModal" hidden>
        <div class="admin_modal_dialog modal_lg">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-solid fa-clipboard-question"></i>
                    <div>
                        <h2>Créer une évaluation</h2>
                        <p>Associez l’évaluation à un groupe, un module et un professeur.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="createEvaluationModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" action="{{ route('Administrateur.creer-evaluation') }}" enctype="multipart/form-data">
                @csrf
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="create_evaluation_title">Titre</label>
                            <input type="text" id="create_evaluation_title" name="TitreEval"
                                value="{{ old('TitreEval') }}" required>
                            @error('TitreEval')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="create_evaluation_type">Type</label>
                            <select id="create_evaluation_type" name="TypeEval" required>
                                <option value="">-- Choisir un type --</option>
                                <option value="exercice" @selected(old('TypeEval') === 'exercice')>Exercice</option>
                                <option value="devoir" @selected(old('TypeEval') === 'devoir')>Devoir</option>
                            </select>
                            @error('TypeEval')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="create_evaluation_group">Groupe concerné</label>
                            <select id="create_evaluation_group" name="IdGroupe" required>
                                <option value="">-- Choisir un groupe --</option>
                                @foreach ($groupes as $groupe)
                                    <option value="{{ $groupe->IdGroupe }}" @selected(old('IdGroupe') == $groupe->IdGroupe)>{{ $groupe->NomGroupe }}</option>
                                @endforeach
                            </select>
                            @error('IdGroupe')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="create_evaluation_professor">Professeur</label>
                            <select id="create_evaluation_professor" name="MatProf" data-selected="{{ $editFailed ? '' : old('MatProf') }}" required>
                                <option value="">-- Choisir un professeur --</option>
                            </select>
                            @error('MatProf')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                            @error('IdMod')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="create_evaluation_instructions">Instructions</label>
                            <textarea id="create_evaluation_instructions" name="Instructions" rows="3">{{ old('Instructions') }}</textarea>
                            <small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">Précisez ici le cours concerné (ex. : cours n°3)</small>
                            @error('Instructions')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="create_evaluation_deadline">Date et heure d'échéance</label>
                            <input type="datetime-local" id="create_evaluation_deadline" name="DateEcheance" value="{{ old('DateEcheance') }}" min="{{ now()->format('Y-m-d\TH:i') }}" required>
                            @error('DateEcheance')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="create_evaluation_file">Fichier (facultatif)</label>
                            <input type="file" id="create_evaluation_file" name="FichierEval"
                                accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip" data-max-mb="5"><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">PDF, Word, PowerPoint, TXT ou ZIP · Taille maximale : 5 Mo</small>
                            @error('FichierEval')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="createEvaluationModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">Enregistrer l’évaluation</button>
                </footer>
            </form>
        </div>
    </div>

    <div class="admin_modal" id="editEvaluationModal" hidden>
        <div class="admin_modal_dialog modal_lg">
            <header class="admin_modal_header">
                <div class="modal_header_title">
                    <i class="fa-regular fa-pen-to-square"></i>
                    <div>
                        <h2>Modifier l’évaluation</h2>
                        <p>Modifiez les informations de l’évaluation.</p>
                    </div>
                </div>
                <button type="button" class="admin_modal_close" data-modal-close="editEvaluationModal"
                    aria-label="Fermer">&times;</button>
            </header>
            <form method="POST" id="editEvaluationForm" action="" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="editing_evaluation_id" id="edit_evaluation_id">
                <div class="admin_modal_body">
                    <div class="admin_form_grid">
                        <div class="admin_form_group col_full">
                            <label for="edit_evaluation_title">Titre</label>
                            <input type="text" id="edit_evaluation_title" name="TitreEval" required>
                            @error('TitreEval')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_evaluation_type">Type</label>
                            <select id="edit_evaluation_type" name="TypeEval" required>
                                <option value="">-- Choisir un type --</option>
                                <option value="exercice">Exercice</option>
                                <option value="devoir">Devoir</option>
                            </select>
                            @error('TypeEval')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_evaluation_group">Groupe concerné</label>
                            <select id="edit_evaluation_group" name="IdGroupe" required>
                                <option value="">-- Choisir un groupe --</option>
                                @foreach ($groupes as $groupe)
                                    <option value="{{ $groupe->IdGroupe }}">{{ $groupe->NomGroupe }}</option>
                                @endforeach
                            </select>
                            @error('IdGroupe')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group">
                            <label for="edit_evaluation_professor">Professeur</label>
                            <select id="edit_evaluation_professor" name="MatProf" required>
                                <option value="">-- Choisir un professeur --</option>
                            </select>
                            @error('MatProf')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                            @error('IdMod')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_evaluation_instructions">Instructions</label>
                            <textarea id="edit_evaluation_instructions" name="Instructions" rows="3"></textarea>
                            <small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">Précisez ici le cours concerné (ex. : cours n°3)</small>
                            @error('Instructions')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_evaluation_deadline">Date et heure d'échéance <small>(laisser vide pour une évaluation sans échéance)</small></label>
                            <input type="datetime-local" id="edit_evaluation_deadline" name="DateEcheance">
                            @error('DateEcheance')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_evaluation_file">Remplacer le fichier (facultatif)</label>
                            <input type="file" id="edit_evaluation_file" name="FichierEval"
                                accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip" data-max-mb="5"><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">PDF, Word, PowerPoint, TXT ou ZIP · Taille maximale : 5 Mo</small>
                            @error('FichierEval')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                        </div>
                        <div class="admin_form_group col_full">
                            <label for="edit_evaluation_correction">Fichier de correction (PDF ou Word, 5 Mo max)</label>
                            <input type="file" id="edit_evaluation_correction" name="FichierCorrection" accept=".pdf,.doc,.docx" data-max-mb="5"><small class="file_hint" style="display:block;margin-top:.25rem;color:#64748b;font-size:.8rem;">PDF ou Word · Taille maximale : 5 Mo</small>
                            @error('FichierCorrection')<span style="color:red;font-size:.85rem;">{{ $message }}</span>@enderror
                            <div data-current-correction hidden>
                                <a href="#" target="_blank" rel="noopener noreferrer"><i class="fa-regular fa-file-lines" aria-hidden="true"></i> Fichier de correction actuel</a>
                                <label style="display:flex;align-items:center;gap:.4rem;margin-top:.3rem;font-weight:normal;">
                                    <input type="checkbox" name="SupprimerFichierCorrection" value="1" style="width:auto;">
                                    Retirer le fichier de correction
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <footer class="admin_modal_footer">
                    <button type="button" class="admin_modal_cancel" data-modal-close="editEvaluationModal">Annuler</button>
                    <button type="submit" class="btn_admin_primary">Enregistrer les modifications</button>
                </footer>
            </form>
        </div>
    </div>

    <script type="application/json" data-evaluation-choices>@json($evaluationChoices)</script>
    <script src="{{ asset('Elements/js/evaluation-choices.js') }}"></script>
    <script>
        document.querySelectorAll('.btn_edit_evaluation').forEach((button) => {
            button.addEventListener('click', () => {
                const form = document.getElementById('editEvaluationForm');
                form.action = `/Admin/Update-evaluation/${button.dataset.id}`;
                form.querySelector('#edit_evaluation_id').value = button.dataset.id ?? '';
                form.querySelector('#edit_evaluation_title').value = button.dataset.title ?? '';
                form.querySelector('#edit_evaluation_type').value = button.dataset.type ?? '';
                form.querySelector('#edit_evaluation_instructions').value = button.dataset.instructions ?? '';
                form.querySelector('#edit_evaluation_group').value = button.dataset.group ?? '';
                form.querySelector('#edit_evaluation_deadline').value = button.dataset.deadline ?? '';
                window.refreshEvaluationChoices(form, button.dataset.module, button.dataset.professor);
                const currentCorrection = form.querySelector('[data-current-correction]');
                currentCorrection.hidden = ! button.dataset.correction;
                currentCorrection.querySelector('a').href = button.dataset.correction || '#';
                currentCorrection.querySelector('input').checked = false;
            });
        });
        @if ($errors->any())
            @if ($editFailed)
                const editEvaluationForm = document.getElementById('editEvaluationForm');
                editEvaluationForm.action = `/Admin/Update-evaluation/${@json(old('editing_evaluation_id'))}`;
                editEvaluationForm.querySelector('#edit_evaluation_id').value = @json(old('editing_evaluation_id'));
                editEvaluationForm.querySelector('#edit_evaluation_title').value = @json(old('TitreEval', ''));
                editEvaluationForm.querySelector('#edit_evaluation_type').value = @json(old('TypeEval', ''));
                editEvaluationForm.querySelector('#edit_evaluation_instructions').value = @json(old('Instructions', ''));
                editEvaluationForm.querySelector('#edit_evaluation_group').value = @json(old('IdGroupe', ''));
                editEvaluationForm.querySelector('#edit_evaluation_deadline').value = @json(old('DateEcheance', ''));
                window.refreshEvaluationChoices(editEvaluationForm, @json(old('IdMod', '')), @json(old('MatProf', '')));
                const failedButton = document.querySelector(`.btn_edit_evaluation[data-id="${editEvaluationForm.querySelector('#edit_evaluation_id').value}"]`);
                const currentCorrection = editEvaluationForm.querySelector('[data-current-correction]');
                currentCorrection.hidden = ! failedButton?.dataset.correction;
                currentCorrection.querySelector('a').href = failedButton?.dataset.correction || '#';
                currentCorrection.querySelector('input').checked = false;
                editEvaluationForm.querySelector('[name="SupprimerFichierCorrection"]').checked = @json((bool) old('SupprimerFichierCorrection'));
                document.getElementById('editEvaluationModal')?.removeAttribute('hidden');
            @else
                document.getElementById('createEvaluationModal')?.removeAttribute('hidden');
            @endif
        @endif
    </script>
@endsection

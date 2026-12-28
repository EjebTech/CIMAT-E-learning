<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Bulletin {{ $etudiant->prenom }} {{ $etudiant->nom }}</title>
    <style>
        @page { size: A4; margin: 18mm 15mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1f2937; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5px 7px; border: 1px solid #cbd5e1; text-align: left; vertical-align: top; }
        .bulletin_entete { margin-bottom: 14px; }
        .bulletin_entete > tbody > tr > td { border: none; padding: 0; }
        .bulletin_marque { width: 45%; vertical-align: middle; }
        .bulletin_titre { font-size: 22px; font-weight: bold; color: #1d4ed8; }
        .bulletin_sous_titre { font-size: 12px; color: #475569; }
        .bulletin_identite th { width: 28%; background: #f1f5f9; }
        .bulletin_module { margin-bottom: 12px; page-break-inside: avoid; }
        .bulletin_module_titre { background: #1d4ed8; color: #ffffff; font-size: 11px; }
        .bulletin_formateur { font-weight: normal; font-size: 9px; }
        .bulletin_module thead tr + tr th, .bulletin_module tfoot th { background: #f1f5f9; }
        .bulletin_droite { text-align: right; white-space: nowrap; }
        .bulletin_mention { color: #b45309; font-size: 9px; }
        .bulletin_total { margin-top: 8px; }
        .bulletin_total th { background: #f1f5f9; width: 22%; }
        .bulletin_total td { font-weight: bold; font-size: 12px; }
    </style>
</head>
<body>
    @php($logoSource = $logo === null ? null : public_path($logo))
    @include('partials.bulletin')
</body>
</html>

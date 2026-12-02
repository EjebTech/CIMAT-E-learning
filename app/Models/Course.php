<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $primaryKey = 'IdCourse';

    protected $fillable = [
        'TitleCourse',
        'DescCourse',
        'TypeCourse',   // 'pdf' | 'video'
        'FileCourse',   // chemin fichier (PDF ou vidéo uploadée)
        'UrlCourse',    // lien vidéo externe (YouTube, Vimeo…)
        'AuthorCourse', // nom libre du formateur responsable
        'ProgramCourse', // intitulé de la formation concernée
    ];
}

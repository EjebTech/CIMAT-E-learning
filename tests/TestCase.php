<?php

namespace Tests;

use App\Models\Administrateur;
use App\Models\Etudiant;
use App\Models\Professeur;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function actingAsAdmin(?Administrateur $admin = null): Administrateur
    {
        $admin ??= Administrateur::create([
            'NomAdmin' => 'Admin',
            'PrenomAdmin' => 'Test',
            'EmailAdmin' => 'admin-'.uniqid().'@example.test',
            'MdpAdmin' => 'secret1234',
            'RoleAdmin' => 'super_admin',
        ]);

        $this->actingAs($admin, 'admin');

        return $admin;
    }

    protected function actingAsTeacher(?Professeur $teacher = null): Professeur
    {
        $teacher ??= Professeur::create([
            'NomProf' => 'Prof',
            'PrenomProf' => 'Test',
            'EmailProf' => 'prof-'.uniqid().'@example.test',
            'MdpProf' => 'secret1234',
        ]);

        $this->actingAs($teacher, 'prof');

        return $teacher;
    }

    protected function actingAsStudent(?Etudiant $student = null): Etudiant
    {
        $student ??= Etudiant::create([
            'NomEtud' => 'Etudiant',
            'PrenomEtud' => 'Test',
            'EmailEtud' => 'etudiant-'.uniqid().'@example.test',
            'MdpEtud' => 'secret1234',
        ]);

        $this->actingAs($student, 'etudiant');

        return $student;
    }

    /**
     * Connecte l'étudiant puis renvoie l'adresse de son espace (le matricule n'est plus dans l'URL).
     */
    protected function studentSpace(Etudiant $student, string $path = ''): string
    {
        $this->actingAsStudent($student);

        return '/Student'.$path;
    }

    /**
     * Connecte le professeur puis renvoie l'adresse de son espace (le matricule n'est plus dans l'URL).
     */
    protected function teacherSpace(Professeur $teacher, string $path = ''): string
    {
        $this->actingAsTeacher($teacher);

        return '/Teacher'.$path;
    }
}

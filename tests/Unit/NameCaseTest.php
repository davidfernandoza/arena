<?php

namespace Tests\Unit;

use App\Models\Company;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Nombres y correos normalizados al asignarlos al modelo (casts NameCase y Lowercase).
 */
class NameCaseTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function personNames(): array
    {
        return [
            'mayúsculas y espacios' => ['  juan   PÉREZ ', 'Juan Pérez'],
            'conectores en minúscula' => ['MARÍA DE LOS ÁNGELES DEL RÍO', 'María de los Ángeles del Río'],
            'conector al inicio' => ['de la cruz', 'De la Cruz'],
            'compuestos' => ["josé-maría o'NEIL", "José-María O'neil"],
            'ñ' => ['ñandú', 'Ñandú'],
        ];
    }

    #[DataProvider('personNames')]
    public function test_person_names_capitalize_each_word_except_connectors(string $input, string $expected): void
    {
        $this->assertSame($expected, (new User)->fill(['full_name' => $input])->full_name);
        $this->assertSame($expected, (new Invitation)->fill(['full_name' => $input])->full_name);
    }

    public function test_name_modes_for_companies_teams_projects_and_others(): void
    {
        $this->assertSame('Equipo DE Diseño', (new Team)->fill(['name' => 'EQUIPO  DE Diseño'])->name);
        $this->assertSame('Soporte de QA', (new Team)->fill(['name' => 'soporte de QA'])->name);
        $this->assertSame('Acme Sas de Colombia', (new Company)->fill(['name' => 'ACME SAS DE COLOMBIA'])->name);
        $this->assertSame('Ícono Nuevo de la Web', (new Project)->fill(['name' => 'ícono NUEVO DE LA web'])->name);
        $this->assertSame('Reporte de bug', (new Task)->fill(['name' => 'REPORTE DE Bug'])->name);
    }

    public function test_emails_are_lowercase(): void
    {
        $this->assertSame('ana.perez@mail.com', (new User)->fill(['email' => ' Ana.Perez@Mail.COM '])->email);
        $this->assertSame('ana.perez@mail.com', (new Invitation)->fill(['email' => 'ANA.PEREZ@MAIL.COM'])->email);
    }
}

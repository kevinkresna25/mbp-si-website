<?php

namespace Tests\Unit;

use App\Enums\Role;
use PHPUnit\Framework\TestCase;

class RoleTest extends TestCase
{
    public function test_labels_are_indonesian(): void
    {
        $expected = [
            ['admin', Role::Admin, 'Admin'],
            ['pimpinan', Role::Pimpinan, 'Pimpinan'],
            ['bendahara', Role::Bendahara, 'Bendahara'],
            ['staf_keuangan', Role::StafKeuangan, 'Staf Keuangan'],
            ['panitia_zakat', Role::PanitiaZakat, 'Panitia Zakat'],
            ['sekretariat', Role::Sekretariat, 'Sekretariat'],
            ['publikasi', Role::Publikasi, 'Publikasi'],
            ['data_jamaah', Role::DataJamaah, 'Data Jamaah'],
            ['inventaris', Role::Inventaris, 'Inventaris'],
        ];

        $this->assertCount(count($expected), Role::cases());

        foreach ($expected as [$value, $case, $label]) {
            $this->assertSame($value, $case->value);
            $this->assertSame($label, $case->label());
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\{Role, SpecialStatus};
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** System vocabulary only. University people, grades and curricula must be real. */
    public function run(): void
    {
        foreach ([1 => 'System Administrator', 2 => 'Dean / Program Director', 3 => 'Lecturer', 4 => 'Student', 5 => 'Administration Officer', 6 => 'Credit Transfer & Admissions Administrator'] as $id => $name) {
            Role::firstOrCreate(['id' => $id], ['name' => $name]);
        }
        foreach ([1 => 'Credit Transfer (CT)', 2 => 'International Student', 3 => 'Exchange Student', 4 => 'Direct Entry'] as $id => $name) {
            SpecialStatus::firstOrCreate(['id' => $id], ['name' => $name]);
        }
    }
}

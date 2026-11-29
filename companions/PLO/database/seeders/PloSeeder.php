<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PloSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plos = [
            ['1', 'Knowledge and Understanding'],
            ['2', 'Cognitive Skills'],
            ['3', 'Practical Skills'],
            ['4', 'Interpersonal Skills'],
            ['5', 'Communication Skills'],
            ['6', 'Digital Skills'],
            ['7', 'Numeracy Skills'],
            ['8', 'Leadership, Autonomy and Responsibility'],
            ['9', 'Personal Skills'],
            ['10', 'Entrepreneurial Skills'],
            ['11', 'Ethics and Professionalism'],
        ];

        foreach ($plos as $plo) {
            DB::table('plos')->insert([
                'plo_id' => $plo[0],
                'description' => $plo[1]
            ]);
        }
    }
}

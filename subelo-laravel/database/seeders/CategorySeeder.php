<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    // Categorías deportivas del foro (los cinco clásicos, pádel, running y «otros deportes»)
    // (va siempre al final de las listas: Category::ordenadas()). Los nombres van en minúscula,
    // como los de siempre: las vistas los ponen con mayúscula inicial.
    public const CATEGORIES = ['fútbol', 'baloncesto', 'tenis', 'balonmano', 'voleibol', 'pádel', 'running', Category::OTROS];

    // Idempotente: solo crea las que falten
    public function run(): void
    {
        foreach (self::CATEGORIES as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}

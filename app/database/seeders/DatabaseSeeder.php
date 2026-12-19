<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['lv' => 'Latvia', 'tr' => 'Türkiye', 'pl' => 'Poland', 'gr' => 'Greece', 'sk' => 'Slovakia'] as $code => $name) {
            DB::table('countries')->updateOrInsert(compact('code'), compact('name'));
        }
        foreach ([
            ['lv', 'Tukuma novada pamatskola “Spārni”', 'Tukums'],
            ['tr', 'İBB Barbaros Hayrettin Paşa Ortaokulu', 'İstanbul'],
            ['pl', 'Ośrodek Szkolno-Wychowawczy im. Zbigniewa Tylewicza', 'Poznań'],
            ['gr', 'Enieo Eidiko Epaggelmatiko Gymnasio – Lykeio Katerinis', 'Katerini'],
            ['sk', 'Spojená škola internátna, M. Urbana 160/45', 'Námestovo'],
            ['sk', 'Spojená škola Piešťany', 'Piešťany'],
        ] as [$code,$name,$city]) {
            DB::table('schools')->updateOrInsert(compact('name'), ['city' => $city, 'country_id' => DB::table('countries')->where('code', $code)->value('id')]);
        }
    }
}

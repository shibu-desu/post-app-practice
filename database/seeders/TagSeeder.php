<?php

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['お知らせ', '技術メモ', '雑記'] as $name) {
            Tag::firstOrCreate(['name' => $name]);
        }
    }
}

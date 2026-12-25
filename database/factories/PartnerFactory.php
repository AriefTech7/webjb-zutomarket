<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PartnerFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => 'Dill JB', 'note' => 'Jual beli akun ML', 'whatsapp' => '6281299990000', 'poster_path' => null, 'is_visible' => true, 'sort_order' => 0];
    }
}

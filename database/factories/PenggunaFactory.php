<?php

namespace Database\Factories;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Pengguna>
 */
class PenggunaFactory extends Factory
{
    protected $model = Pengguna::class;

    public function definition(): array
    {
        return [
            'username' => 'user-' . fake()->unique()->numerify('#####'),
            'password' => 'password',
            'nama' => fake()->name(),
            'peran' => Peran::KASIR,
            'aktif' => true,
        ];
    }

    public function pemilik(): static
    {
        return $this->state(fn () => ['peran' => Peran::PEMILIK]);
    }

    public function kasir(): static
    {
        return $this->state(fn () => ['peran' => Peran::KASIR]);
    }

    public function adminGudang(): static
    {
        return $this->state(fn () => ['peran' => Peran::ADMIN_GUDANG]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn () => ['aktif' => false]);
    }
}

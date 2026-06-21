<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::create([
            'name'     => 'Admin Boulangerie',
            'email'    => 'admin@bakery.ma',
            'password' => Hash::make('admin123'),
            'role'     => 'admin',
            'phone'    => '0600000001',
        ]);

        // Vendeur
        User::create([
            'name'     => 'Fatima Vendeur',
            'email'    => 'vendeur@bakery.ma',
            'password' => Hash::make('vendeur123'),
            'role'     => 'vendeur',
            'phone'    => '0600000002',
        ]);
    }
}
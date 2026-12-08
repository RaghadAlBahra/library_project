<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class LibrarianSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Role::firstOrCreate(['name' => 'librarian', 'guard_name' => 'web']);
        $librarian = User::firstOrCreate([
            'email' => 'admin@bookly.com',
            'name' =>  'owner',
            'phone' => '0999999999',
            'password' => Hash::make('12345678'),
        ]);

        if(! $librarian->hasRole('librarian')){
            $librarian->assignRole('librarian');
        }
    }
}

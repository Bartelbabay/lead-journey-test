<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class EcommerceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin user
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // Create sample products
        $products = [
            [
                'name' => 'Laptop',
                'price' => 999.99,
                'stock_quantity' => 15,
            ],
            [
                'name' => 'Smartphone',
                'price' => 699.99,
                'stock_quantity' => 25,
            ],
            [
                'name' => 'Headphones',
                'price' => 149.99,
                'stock_quantity' => 5, // Low stock
            ],
            [
                'name' => 'Keyboard',
                'price' => 79.99,
                'stock_quantity' => 30,
            ],
            [
                'name' => 'Mouse',
                'price' => 49.99,
                'stock_quantity' => 8, // Low stock
            ],
            [
                'name' => 'Monitor',
                'price' => 299.99,
                'stock_quantity' => 12,
            ],
            [
                'name' => 'Webcam',
                'price' => 89.99,
                'stock_quantity' => 20,
            ],
            [
                'name' => 'USB Drive',
                'price' => 19.99,
                'stock_quantity' => 50,
            ],
        ];

        foreach ($products as $productData) {
            Product::firstOrCreate(
                ['name' => $productData['name']],
                $productData
            );
        }

        $this->command->info('E-commerce data seeded successfully!');
        $this->command->info('Admin user: admin@example.com / password');
    }
}

<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = [
            ['name' => 'Admin', 'email' => 'admin@example.com', 'role' => UserRole::ADMIN],
            ['name' => 'Customer One', 'email' => 'customer@example.com', 'role' => UserRole::CUSTOMER],
            ['name' => 'Customer Two', 'email' => 'customer2@example.com', 'role' => UserRole::CUSTOMER],
        ];

        foreach ($users as $user) {
            if (User::where('email', $user['email'])->doesntExist()) {
                User::factory()->create($user);
            }
        }

        if (Product::query()->doesntExist()) {
            Product::factory(18)->create();
            Product::factory(2)->inactive()->create();
        }

        if (Order::query()->doesntExist()) {
            $orderService = app(OrderService::class);
            $customers = User::where('role', UserRole::CUSTOMER)->get();

            foreach ($customers as $customer) {
                for ($i = 0; $i < 3; $i++) {
                    $items = Product::active()
                        ->inRandomOrder()
                        ->limit(rand(1, 3))
                        ->get()
                        ->map(fn (Product $product) => [
                            'product_id' => $product->id,
                            'quantity' => rand(1, 3),
                        ])
                        ->all();

                    $orderService->place($customer, $items);
                }
            }
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DoctorSampleSeeder extends Seeder
{
    public function run(): void
    {
        $db = DB::connection('mysql');

        $identity = $db->selectOne(
            'SELECT DATABASE() AS db, CURRENT_USER() AS account'
        );

        if (
            $identity->db !== 'sqldoctor' ||
            $identity->account !== 'sqldoctor_app@localhost'
        ) {
            throw new RuntimeException('Unsafe database connection.');
        }

        foreach (['customers', 'products', 'orders'] as $table) {
            if ($db->table($table)->exists()) {
                throw new RuntimeException(
                    'Sample tables are not empty. Seeding aborted.'
                );
            }
        }

        mt_srand(20261214);

        $cities = [
            'Delhi', 'Mumbai', 'London', 'Berlin',
            'New York', 'Toronto', 'Sydney', 'Paris'
        ];

        $countries = [
            'India', 'India', 'UK', 'Germany',
            'USA', 'Canada', 'Australia', 'France'
        ];

        $categories = [
            'Electronics', 'Clothing', 'Books',
            'Furniture', 'Sports', 'Accessories'
        ];

        $statuses = [
            'pending', 'processing', 'completed',
            'completed', 'completed', 'cancelled'
        ];

        $prices = [];
        $now = '2026-12-14 00:00:00';

        $db->transaction(function () use (
            $db, $cities, $countries, $categories,
            $statuses, &$prices, $now
        ) {
            for ($start = 1; $start <= 10000; $start += 500) {
                $rows = [];

                for ($i = $start; $i < $start + 500; $i++) {
                    $location = mt_rand(0, 7);

                    $rows[] = [
                        'id' => $i,
                        'name' => "Customer $i",
                        'email' => "customer$i@example.test",
                        'city' => $cities[$location],
                        'country' => $countries[$location],
                        'created_at' => $now,
                    ];
                }

                $db->table('customers')->insert($rows);
            }

            $this->command->info('10,000 customers created.');

            for ($start = 1; $start <= 5000; $start += 500) {
                $rows = [];

                for ($i = $start; $i < $start + 500; $i++) {
                    $prices[$i] = mt_rand(1000, 500000);

                    $rows[] = [
                        'id' => $i,
                        'name' => "Product $i",
                        'category' => $categories[mt_rand(0, 5)],
                        'price' => number_format(
                            $prices[$i] / 100, 2, '.', ''
                        ),
                        'stock' => mt_rand(0, 1000),
                        'created_at' => $now,
                    ];
                }

                $db->table('products')->insert($rows);
            }

            $this->command->info('5,000 products created.');

            for ($start = 1; $start <= 100000; $start += 500) {
                $rows = [];

                for ($i = $start; $i < $start + 500; $i++) {
                    $product = mt_rand(1, 5000);
                    $quantity = mt_rand(1, 10);

                    $rows[] = [
                        'id' => $i,
                        'customer_id' => mt_rand(1, 10000),
                        'product_id' => $product,
                        'quantity' => $quantity,
                        'total_amount' => number_format(
                            ($prices[$product] * $quantity) / 100,
                            2, '.', ''
                        ),
                        'status' => $statuses[mt_rand(0, 5)],
                        'order_date' => gmdate(
                            'Y-m-d H:i:s',
                            mt_rand(1704067200, 1797206399)
                        ),
                        'created_at' => $now,
                    ];
                }

                $db->table('orders')->insert($rows);

                if (($start + 499) % 10000 === 0) {
                    $this->command->info(
                        ($start + 499) . ' orders created.'
                    );
                }

                usleep(20000);
            }
        });

        $this->command->info('115,000 sample records committed.');
    }
}

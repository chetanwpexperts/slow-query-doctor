<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $existing = DB::select(
            "SHOW INDEX FROM orders
             WHERE Key_name = 'idx_orders_customer_status_date'"
        );

        if (count($existing) > 0) {
            usort(
                $existing,
                fn ($a, $b) =>
                    $a->Seq_in_index <=> $b->Seq_in_index
            );

            $columns = array_map(
                fn ($row) => $row->Column_name,
                $existing
            );

            if (
                $columns !== [
                    'customer_id',
                    'status',
                    'order_date'
                ]
                || collect($existing)->contains(
                    fn ($row) => $row->Visible !== 'NO'
                )
            ) {
                throw new RuntimeException(
                    'Existing candidate index does not match specification.'
                );
            }

            return;
        }

        DB::statement(
            'CREATE INDEX idx_orders_customer_status_date
             ON orders (customer_id, status, order_date)
             INVISIBLE'
        );
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Candidate index rollback requires manual review.'
        );
    }
};

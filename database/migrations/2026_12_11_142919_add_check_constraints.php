<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE books ADD CONSTRAINT chk_books_stock CHECK (reserved_quantity <= available_quantity)');
        DB::statement('ALTER TABLE books ADD CONSTRAINT chk_books_price CHECK (price >= 0)');
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_items_qty CHECK (quantity > 0)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE books DROP CHECK chk_books_stock');
        DB::statement('ALTER TABLE books DROP CHECK chk_books_price');
        DB::statement('ALTER TABLE order_items DROP CHECK chk_items_qty');
    }
};

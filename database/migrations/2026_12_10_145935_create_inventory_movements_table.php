

<?php
//check error!!!
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained('books')->restrictOnDelete();//here
            $table->foreignId('order_id')->nullable()->constrained('orders')->restrictOnDelete();//here
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();//here
            $table->string('movement_type', 30);
            $table->integer('quantity_change');
            $table->unsignedInteger('quantity_before');
            $table->unsignedInteger('quantity_after');
            $table->text('notes')->nullable();
            $table->index(['book_id','created_at']);
            $table->timestamp('created_at')->nullable();

            $table->unique(['order_id', 'book_id', 'movement_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};




<?php
//check here!!!!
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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('idempotency_key', 64);
            $table->string('delivery_address', 255);
            $table->string('contact_phone', 20);
            $table->string('payment_method', 30);
            $table->string('payment_reference', 100)->nullable();
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('order_status', 20)->default('under_review');
            $table->decimal('total_price', 12, 2);
            $table->boolean('inventory_deducted')->default(false);
            $table->index(['order_status','created_at']);
            $table->index('created_at');

            $table->timestamp('shipped_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'idempotency_key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

<?php

namespace Database\Seeders;

use App\Enums\Language;
use App\Enums\MovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. الحسابات الثابتة للتجربة والاختبار
        $librarian = User::firstOrCreate(
            ['phone' => '+963911111111'],
            [
                'name' => 'أمين المكتبة',
                'phone_verified_at' => now(),
                'password' => Hash::make('password'),
                'role' => UserRole::Librarian,
            ]
        );

        Profile::firstOrCreate(
            ['user_id' => $librarian->id],
            [
                'address' => 'دمشق - المكتبة الرئيسية',
                'language' => Language::Arabic,
            ]
        );

        $demoBorrower = User::firstOrCreate(
            ['phone' => '+963922222222'],
            [
                'name' => 'أحمد المستعير',
                'phone_verified_at' => now(),
                'password' => Hash::make('password'),
                'role' => UserRole::Borrower,
            ]
        );

        Profile::firstOrCreate(
            ['user_id' => $demoBorrower->id],
            [
                'address' => 'دمشق - المزة',
                'language' => Language::Arabic,
            ]
        );

        // 2. مستعيرون إضافيون مع ملفاتهم الشخصية
        $borrowers = User::factory(8)->create()->each(function (User $user) {
            Profile::factory()->create(['user_id' => $user->id]);
        });

        $allBorrowers = $borrowers->prepend($demoBorrower);

        // 3. التصنيفات الأساسية
        $categoriesData = [
            ['category_name_arabic' => 'هندسة البرمجيات', 'category_name_english' => 'Software Engineering'],
            ['category_name_arabic' => 'الروايات والأدب', 'category_name_english' => 'Novels & Literature'],
            ['category_name_arabic' => 'التاريخ والحضارة', 'category_name_english' => 'History & Civilization'],
            ['category_name_arabic' => 'تطوير الذات', 'category_name_english' => 'Self Development'],
            ['category_name_arabic' => 'العلوم والتكنولوجيا', 'category_name_english' => 'Science & Technology'],
            ['category_name_arabic' => 'الاقتصاد وإدارة الأعمال', 'category_name_english' => 'Economics & Business'],
        ];

        $categories = collect($categoriesData)->map(function (array $data) {
            return Category::firstOrCreate(
                ['category_name_english' => $data['category_name_english']],
                $data
            );
        });

        // 4. الكتب وربطها بالتصنيفات والمفضلة
        $books = Book::factory(20)->create([
            'reserved_quantity' => 0,
        ])->each(function (Book $book) use ($categories) {
            $book->categories()->syncWithoutDetaching(
                $categories->random(rand(1, 2))->pluck('id')->all()
            );
        });

        foreach ($allBorrowers as $borrower) {
            $borrower->favorites()->syncWithoutDetaching(
                $books->random(rand(2, 4))->pluck('id')->all()
            );
        }

        // 5. سيناريوهات الطلبات المطابقة لـ OrderStatus
        $scenarios = [
            [
                'order_status' => OrderStatus::UnderReview,
                'payment_status' => PaymentStatus::Unpaid,
                'inventory_deducted' => false,
                'shipped_at' => null,
            ],
            [
                'order_status' => OrderStatus::Approved,
                'payment_status' => PaymentStatus::Paid,
                'inventory_deducted' => false,
                'shipped_at' => null,
            ],
            [
                'order_status' => OrderStatus::Shipped,
                'payment_status' => PaymentStatus::Paid,
                'inventory_deducted' => true,
                'shipped_at' => now()->subDays(2),
            ],
            [
                'order_status' => OrderStatus::Received,
                'payment_status' => PaymentStatus::Paid,
                'inventory_deducted' => true,
                'shipped_at' => now()->subDays(5),
            ],
            [
                'order_status' => OrderStatus::Returned,
                'payment_status' => PaymentStatus::Paid,
                'inventory_deducted' => true,
                'shipped_at' => now()->subDays(16),
            ],
            [
                'order_status' => OrderStatus::Cancelled,
                'payment_status' => PaymentStatus::Refunded,
                'inventory_deducted' => false,
                'shipped_at' => null,
            ],
        ];

        foreach ($scenarios as $scenario) {
            $borrower = $allBorrowers->random();

            $order = Order::factory()->create([
                'user_id' => $borrower->id,
                'idempotency_key' => (string) Str::uuid(),
                'contact_phone' => $borrower->phone,
                'order_status' => $scenario['order_status'],
                'payment_status' => $scenario['payment_status'],
                'inventory_deducted' => $scenario['inventory_deducted'],
                'shipped_at' => $scenario['shipped_at'],
            ]);

            $paymentMethod = is_string($order->payment_method)
                ? $order->payment_method
                : ($order->payment_method?->value ?? null);

            $shouldHaveReference = in_array($scenario['payment_status'], [PaymentStatus::Paid, PaymentStatus::Refunded], true)
                && $paymentMethod !== 'cash_on_delivery';

            $order->update([
                'payment_reference' => $shouldHaveReference
                    ? 'PAY-' . strtoupper(Str::random(8))
                    : null,
            ]);

            $eligibleBooks = $books->filter(
                fn (Book $b) => ($b->available_quantity - $b->reserved_quantity) >= 2
            );

            $selectedBooks = $eligibleBooks->count() >= 2
                ? $eligibleBooks->random(2)
                : $books->take(2);

            $totalPrice = 0;

            foreach ($selectedBooks as $book) {
                $qty = 1;
                $unitPrice = (float) $book->price;
                $totalPrice += $qty * $unitPrice;

                $isReturned = $scenario['order_status'] === OrderStatus::Returned;

                OrderItem::factory()->create([
                    'order_id' => $order->id,
                    'book_id' => $book->id,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'return_date' => $isReturned
                        ? now()->subDays(2)->toDateString()
                        : now()->addDays(12)->toDateString(),
                    'returned_at' => $isReturned ? now()->subDays(2) : null,
                ]);

                if (in_array($scenario['order_status'], [OrderStatus::UnderReview, OrderStatus::Approved], true)) {
                    $maxReservable = max(0, $book->available_quantity - $book->reserved_quantity);
                    $reserveQty = min($qty, $maxReservable);

                    if ($reserveQty > 0) {
                        $book->increment('reserved_quantity', $reserveQty);
                    }
                }

                if ($scenario['inventory_deducted']) {
                    $before = $book->available_quantity;
                    $after = max($book->reserved_quantity, $before - $qty);
                    $book->update(['available_quantity' => $after]);

                    InventoryMovement::create([
                        'book_id' => $book->id,
                        'order_id' => $order->id,
                        'user_id' => $librarian->id,
                        'movement_type' => MovementType::BorrowDeduct,
                        'quantity_change' => -($before - $after),
                        'quantity_before' => $before,
                        'quantity_after' => $after,
                        'notes' => "خصم مخزون للطلب رقم #{$order->id}",
                    ]);

                    if ($isReturned) {
                        $restockBefore = $book->available_quantity;
                        $restockAfter = $restockBefore + $qty;
                        $book->update(['available_quantity' => $restockAfter]);

                        InventoryMovement::create([
                            'book_id' => $book->id,
                            'order_id' => $order->id,
                            'user_id' => $librarian->id,
                            'movement_type' => MovementType::ReturnRestock,
                            'quantity_change' => $qty,
                            'quantity_before' => $restockBefore,
                            'quantity_after' => $restockAfter,
                            'notes' => "إرجاع مخزون من الطلب رقم #{$order->id}",
                        ]);
                    }
                }
            }

            $order->update(['total_price' => $totalPrice]);
        }
    }
}

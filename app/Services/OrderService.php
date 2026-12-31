<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{

    private const ALLOWED_TRANSITIONS = [
        OrderStatus::UnderReview->value => [
            OrderStatus::Approved->value,
            OrderStatus::Cancelled->value,
        ],
        OrderStatus::Approved->value => [
            OrderStatus::Shipped->value,
            OrderStatus::Cancelled->value,
        ],
        OrderStatus::Shipped->value => [
            OrderStatus::Received->value,
        ],
        OrderStatus::Received->value => [
            OrderStatus::Returned->value,
        ],
        OrderStatus::Returned->value => [],
        OrderStatus::Cancelled->value => [],
    ];

    public function paginateForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, 50));

        $query = Order::query()
            ->where('user_id', $user->id)
            ->with(['items.book']);

        if (! empty($filters['status'])) {
            $query->where('order_status', $filters['status']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function paginateForAdmin(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, 50));

        $query = Order::query()->with(['user', 'items.book']);

        if (! empty($filters['status'])) {
            $query->where('order_status', $filters['status']);
        }

        if (! empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        return $query->latest()->paginate($perPage);
    }
    public function create(User $user, array $data): Order
    {
        $idempotencyKey = $data['idempotency_key'];

        $existing = Order::query()
            ->where('user_id', $user->id)
            ->where('idempotency_key', $idempotencyKey)
            ->with(['items.book'])
            ->first();

        if ($existing) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($user, $data, $idempotencyKey) {
                $deliveryAddress = filled($data['delivery_address'] ?? null)
                    ? trim((string) $data['delivery_address'])
                    : $user->profile?->address;
                $contactPhone = filled($data['contact_phone'] ?? null)
                    ? (string) $data['contact_phone']
                    : $user->phone;

                if (blank($deliveryAddress)) {
                    throw ValidationException::withMessages([
                        'delivery_address' => ['Delivery address is required.'],
                    ]);
                }

                $requestedItems = collect($data['items']);

                $bookIds = $requestedItems
                    ->pluck('book_id')
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                $books = Book::query()
                    ->whereIn('id', $bookIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $totalPrice = 0.0;
                $preparedItems = [];

                foreach ($requestedItems as $item) {
                    $bookId = (int) $item['book_id'];
                    $qty = (int) $item['quantity'];

                    /** @var Book|null $book */
                    $book = $books->get($bookId);

                    if (! $book) {
                        throw ValidationException::withMessages([
                            'items' => ["The book #{$bookId} is not available."],
                        ]);
                    }

                    $freeQty = (int) $book->free_quantity;

                    if ($freeQty < $qty) {
                        throw ValidationException::withMessages([
                            'items' => [
                                "Insufficient stock for '{$book->book_title}'. Available for borrowing: {$freeQty}.",
                            ],
                        ]);
                    }

                    $unitPrice = (float) $book->price;
                    $totalPrice += $unitPrice * $qty;

                    $preparedItems[] = [
                        'book' => $book,
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'return_date' => $item['return_date'],
                    ];
                }

                $order = Order::create([
                    'user_id' => $user->id,
                    'idempotency_key' => $idempotencyKey,
                    'delivery_address' => $deliveryAddress,
                    'contact_phone' => $contactPhone,
                    'payment_method' => $data['payment_method'],
                    'payment_reference' => $data['payment_reference'] ?? null,
                    'payment_status' => PaymentStatus::Unpaid,
                    'order_status' => OrderStatus::UnderReview,
                    'total_price' => round($totalPrice, 2),
                    'inventory_deducted' => false,
                ]);

                foreach ($preparedItems as $prepared) {
                    /** @var Book $book */
                    $book = $prepared['book'];

                    $order->items()->create([
                        'book_id' => $book->id,
                        'quantity' => $prepared['quantity'],
                        'unit_price' => $prepared['unit_price'],
                        'return_date' => $prepared['return_date'],
                    ]);

                    $book->increment('reserved_quantity', $prepared['quantity']);
                }

                return $order->load(['items.book']);
            });
        } catch (UniqueConstraintViolationException) {
            return Order::query()
                ->where('user_id', $user->id)
                ->where('idempotency_key', $idempotencyKey)
                ->with(['items.book'])
                ->firstOrFail();
        }
    }

    public function changeStatus(Order $order, OrderStatus $newStatus, int $actorId): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $actorId) {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->with('items')
                ->firstOrFail();

            $currentStatus = $lockedOrder->order_status;
            $allowed = self::ALLOWED_TRANSITIONS[$currentStatus->value] ?? [];

            if (! in_array($newStatus->value, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => [
                        "Cannot transition order status from '{$currentStatus->value}' to '{$newStatus->value}'.",
                    ],
                ]);
            }

            if ($newStatus === OrderStatus::Shipped) {
                $this->deductInventoryForShipment($lockedOrder, $actorId);
                $lockedOrder->shipped_at = now();
                $lockedOrder->inventory_deducted = true;
            } elseif ($newStatus === OrderStatus::Cancelled) {
                $this->releaseReservations($lockedOrder);
            } elseif ($newStatus === OrderStatus::Returned) {
                $this->restockReturnedItems($lockedOrder, $actorId);
            }

            $lockedOrder->order_status = $newStatus;
            $lockedOrder->save();

            return $lockedOrder->load(['user', 'items.book']);
        });
    }

    public function changePayment(Order $order, PaymentStatus $paymentStatus): Order
    {
        return DB::transaction(function () use ($order, $paymentStatus) {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedOrder->update([
                'payment_status' => $paymentStatus,
            ]);

            return $lockedOrder->load(['user', 'items.book']);
        });
    }

    private function deductInventoryForShipment(Order $order, int $actorId): void
    {

        if ($order->inventory_deducted) {
            return;
        }

        $books = $this->lockOrderBooks($order);

        foreach ($order->items as $item) {
            /** @var Book $book */
            $book = $books->get($item->book_id);
            $qty = (int) $item->quantity;

            $before = (int) $book->available_quantity;
            $after = $before - $qty;
            $newReserved = max(0, (int) $book->reserved_quantity - $qty);

            if ($after < 0 || $after < $newReserved) {
                throw ValidationException::withMessages([
                    'status' => [
                        "Insufficient physical stock for '{$book->book_title}' to ship this order.",
                    ],
                ]);
            }

            $book->update([
                'available_quantity' => $after,
                'reserved_quantity' => $newReserved,
            ]);

            InventoryMovement::create([
                'book_id' => $book->id,
                'order_id' => $order->id,
                'user_id' => $actorId,
                'movement_type' => MovementType::BorrowDeduct,
                'quantity_change' => -$qty,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'notes' => "Order #{$order->id} shipped",
            ]);
        }
    }

    private function releaseReservations(Order $order): void
    {
        $books = $this->lockOrderBooks($order);

        foreach ($order->items as $item) {
            /** @var Book $book */
            $book = $books->get($item->book_id);
            $qty = (int) $item->quantity;

            $book->update([
                'reserved_quantity' => max(0, (int) $book->reserved_quantity - $qty),
            ]);
        }
    }

    private function restockReturnedItems(Order $order, int $actorId): void
    {
        $books = $this->lockOrderBooks($order);

        foreach ($order->items as $item) {
            /** @var Book $book */
            $bookId=(int) $item->book_id;
            $book = $books->get($item->book_id);
            if (! $book) {
                throw ValidationException::withMessages([
                    'status' => [
                        "Book #{$bookId} was not found while restocking order #{$order->id}.",
                    ],
                ]);
            }
            $qty = (int) $item->quantity;

            $before = (int) $book->available_quantity;
            $after = $before + $qty;

            $book->update([
                'available_quantity' => $after,
            ]);

            $item->update([
                'returned_at' => now(),
            ]);

            InventoryMovement::create([
                'book_id' => $book->id,
                'order_id' => $order->id,
                'user_id' => $actorId,
                'movement_type' => MovementType::ReturnRestock,
                'quantity_change' => $qty,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'notes' => "Order #{$order->id} returned",
            ]);
        }
    }

    private function lockOrderBooks(Order $order)
    {
        $bookIds = $order->items
            ->pluck('book_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values()
            ->all();

        return Book::withTrashed()
            ->whereIn('id', $bookIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }
}

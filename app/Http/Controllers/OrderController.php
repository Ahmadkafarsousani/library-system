<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderPaymentRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    //                            Borrower Endpoints

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = [
            'status' => $request->query('status'),
        ];

        $perPage = (int) $request->query('per_page', 15);
        $orders = $this->orderService->paginateForUser($request->user(), $filters, $perPage);

        return OrderResource::collection($orders);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->create($request->user(), $request->validated());

        return (new OrderResource($order))
            ->additional(['message' => 'Order created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Order $order): OrderResource
    {
        $this->ensureOwner($request, $order);

        return new OrderResource($order->load(['items.book']));
    }

    //                            Librarian Endpoints

    public function adminIndex(Request $request): AnonymousResourceCollection
    {
        $filters = [
            'status' => $request->query('status'),
            'payment_status' => $request->query('payment_status'),
            'from_date' => $request->query('from_date'),
            'to_date' => $request->query('to_date'),
        ];

        $perPage = (int) $request->query('per_page', 15);
        $orders = $this->orderService->paginateForAdmin($filters, $perPage);

        return OrderResource::collection($orders);
    }

    public function adminShow(Order $order): OrderResource
    {
        return new OrderResource($order->load(['user', 'items.book']));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): OrderResource
    {
        $newStatus = OrderStatus::from($request->validated('status'));

        $updated = $this->orderService->changeStatus(
            $order,
            $newStatus,
            $request->user()->id
        );

        return (new OrderResource($updated))
            ->additional(['message' => 'Order status updated successfully.']);
    }

    public function updatePayment(UpdateOrderPaymentRequest $request, Order $order): OrderResource
    {
        $newPaymentStatus = PaymentStatus::from($request->validated('payment_status'));

        $updated = $this->orderService->changePayment($order, $newPaymentStatus);

        return (new OrderResource($updated))
            ->additional(['message' => 'Payment status updated successfully.']);
    }

    private function ensureOwner(Request $request, Order $order): void
    {
        if ((int) $order->user_id !== (int) $request->user()->id) {
            abort(403, 'You do not have access to this order.');
        }
    }

    public function cancel(Request $request, Order $order): OrderResource
    {
        $this->ensureOwner($request, $order);

        $updated = $this->orderService->changeStatus(
            $order,
            OrderStatus::Cancelled,
            $request->user()->id
        );

        return (new OrderResource($updated))
            ->additional(['message' => 'Order cancelled successfully.']);
    }

}

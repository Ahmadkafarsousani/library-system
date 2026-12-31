<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'book_id' => $this->book_id,
            'quantity' => $this->quantity,
            'unit_price' => (float) $this->unit_price,
            'subtotal' => round((float) $this->unit_price * (int) $this->quantity, 2),
            'return_date' => $this->return_date?->toDateString(),
            'returned_at' => $this->returned_at?->toISOString(),
            'book' => $this->whenLoaded('book', function () {
                $book = $this->book;

                if (! $book) {
                    return null;
                }

                $coverUrl = null;
                if ($book->cover_image) {
                    $coverUrl = str_starts_with($book->cover_image, 'http')
                        ? $book->cover_image
                        : Storage::disk('public')->url($book->cover_image);
                }

                return [
                    'id' => $book->id,
                    'book_title' => $book->book_title,
                    'author_name' => $book->author_name,
                    'cover_image' => $coverUrl,
                    'is_deleted' => $book->trashed(),
                ];
            }),
        ];
    }
}

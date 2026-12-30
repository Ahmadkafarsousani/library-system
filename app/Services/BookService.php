<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Enums\MovementType;
use App\Models\InventoryMovement;

class BookService
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, 50));

        $query = Book::query()->with('categories');

        if (! empty($filters['search'])) {
            $search = addcslashes((string) $filters['search'], '%_\\');
            $query->where(function ($q) use ($search) {
                $q->where('book_title', 'like', "%{$search}%")
                    ->orWhere('author_name', 'like', "%{$search}%")
                    ->orWhereHas('categories', fn ($c) => $c
                        ->where('category_name_arabic', 'like', "%{$search}%")
                        ->orWhere('category_name_english', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['category_id'])) {
            $categoryId = (int) $filters['category_id'];
            $query->whereHas('categories', fn ($q) => $q->where('categories.id', $categoryId));
        }

        if (! empty($filters['only_available'])) {
            $query->whereColumn('available_quantity', '>', 'reserved_quantity');
        }

        if (! empty($filters['with_trashed'])) {
            $query->withTrashed();
        }

        return $query->latest()->paginate($perPage);
    }

    public function findForShow(Book $book): Book
    {
        return $book->load('categories');
    }

    public function create(array $data, ?UploadedFile $coverImage = null): Book
    {
        $categoryIds = $data['category_ids'] ?? [];
        unset($data['category_ids'], $data['reserved_quantity']);

        $data['available_quantity'] = (int) ($data['available_quantity'] ?? 0);
        $data['reserved_quantity'] = 0;

        $coverPath = $coverImage ? $coverImage->store('books/covers', 'public') : null;
        if ($coverPath) {
            $data['cover_image'] = $coverPath;
        }

        try {
            return DB::transaction(function () use ($data, $categoryIds) {
                $book = Book::create($data);
                $book->categories()->sync($categoryIds);

                return $book->load('categories');
            });
        } catch (\Throwable $e) {
            if ($coverPath) {
                Storage::disk('public')->delete($coverPath);
            }
            throw $e;
        }
    }

    public function update(Book $book, array $data, ?UploadedFile $coverImage = null, ?int $actorId = null): Book
    {
        $categoryIds = $data['category_ids'] ?? null;
        unset($data['category_ids'], $data['reserved_quantity']);

        $oldCover = $book->cover_image;
        $newCoverPath = null;
        $coverReplaced = false;

        if ($coverImage) {
            $newCoverPath = $coverImage->store('books/covers', 'public');
            $data['cover_image'] = $newCoverPath;
        }

        try {
            $updatedBook = DB::transaction(function () use ($book, $data, $categoryIds, $newCoverPath, &$coverReplaced, $actorId) {
                $lockedBook = Book::query()
                    ->whereKey($book->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $beforeAvailable = (int) $lockedBook->available_quantity;
                $newAvailable = array_key_exists('available_quantity', $data)
                    ? (int) $data['available_quantity']
                    : $beforeAvailable;

                if ($newAvailable < (int) $lockedBook->reserved_quantity) {
                    throw ValidationException::withMessages([
                        'available_quantity' => [
                            'The available quantity cannot be less than the currently reserved quantity.',
                        ],
                    ]);
                }

                if (array_key_exists('available_quantity', $data)) {
                    $data['available_quantity'] = $newAvailable;
                }

                $lockedBook->update($data);

                if ($actorId !== null && $newAvailable !== $beforeAvailable) {
                    InventoryMovement::create([
                        'book_id' => $lockedBook->id,
                        'order_id' => null,
                        'user_id' => $actorId,
                        'movement_type' => MovementType::ManualAdjustment,
                        'quantity_change' => $newAvailable - $beforeAvailable,
                        'quantity_before' => $beforeAvailable,
                        'quantity_after' => $newAvailable,
                        'notes' => 'Manual quantity update via book edit',
                    ]);
                }

                if ($newCoverPath && $lockedBook->wasChanged('cover_image')) {
                    $coverReplaced = true;
                }

                if ($categoryIds !== null) {
                    $lockedBook->categories()->sync($categoryIds);
                }

                return $lockedBook->load('categories');
            });

            if ($coverReplaced && $oldCover && ! str_starts_with($oldCover, 'http')) {
                Storage::disk('public')->delete($oldCover);
            }

            return $updatedBook;
        } catch (\Throwable $e) {
            if ($newCoverPath) {
                Storage::disk('public')->delete($newCoverPath);
            }
            throw $e;
        }
    }
    public function delete(Book $book): void
    {
        DB::transaction(function () use ($book) {
            $lockedBook = Book::query()
                ->whereKey($book->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedBook->reserved_quantity > 0) {
                throw ValidationException::withMessages([
                    'book' => ['A book that currently has reserved copies cannot be deleted..'],
                ]);
            }

            $lockedBook->delete();
        });
    }

    public function restore(int $bookId): Book
    {
        return DB::transaction(function () use ($bookId) {
            $book = Book::withTrashed()
                ->whereKey($bookId)
                ->lockForUpdate()
                ->firstOrFail();

            $book->restore();

            return $book->load('categories');
        });
    }
}

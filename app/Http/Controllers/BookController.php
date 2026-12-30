<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Book\StoreBookRequest;
use App\Http\Requests\Book\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Services\BookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookController extends Controller
{
    public function __construct(private readonly BookService $bookService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $role = $user?->role;

        $isLibrarian = $role === UserRole::Librarian
            || $role === UserRole::Librarian->value;

        $filters = [
            'search' => $request->query('search'),
            'category_id' => $request->query('category_id'),
            'only_available' => $request->boolean('only_available'),
            'with_trashed' => $isLibrarian && $request->boolean('with_trashed'),
        ];

        $perPage = (int) $request->query('per_page', 15);
        $books = $this->bookService->paginate($filters, $perPage);

        return BookResource::collection($books);
    }

    public function show(Book $book): BookResource
    {
        $loadedBook = $this->bookService->findForShow($book);

        return new BookResource($loadedBook);
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $data = $request->validated();
        $coverImage = $request->file('cover_image');

        $book = $this->bookService->create($data, $coverImage);

        return (new BookResource($book))
            ->additional(['message' => 'The book has been created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateBookRequest $request, Book $book): BookResource
    {
        $data = $request->validated();
        $coverImage = $request->file('cover_image');

        $updatedBook = $this->bookService->update($book, $data, $coverImage, $request->user()?->id);
        return (new BookResource($updatedBook))
            ->additional(['message' => 'The book\'s data has been updated successfully.']);
    }

    public function destroy(Book $book): JsonResponse
    {
        $this->bookService->delete($book);

        return response()->json([
            'message' => 'The book has been successfully deleted.',
        ]);
    }

    public function restore(int $id): BookResource
    {
        $book = $this->bookService->restore($id);

        return (new BookResource($book))
            ->additional(['message' => 'The book has been successfully recovered..']);
    }
}

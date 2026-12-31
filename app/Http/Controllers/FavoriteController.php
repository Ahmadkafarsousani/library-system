<?php
namespace App\Http\Controllers;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\Request;

class FavoriteController  extends Controller{

    public function index(Request $request)
    {
        $perPage=max(1,min((int)$request->query('perPage',15),50));
        $favorites=$request->user()
            ->favorites()
            ->whith('categories')
            ->latest('favorites.created_at')
            ->paginate($perPage);
        return BookResource::collection($favorites);
    }

    public function store(Request $request,book $book){
        $request->user()
            ->favorites($book)
            ->syncWithoutDetaching([$book->id]);
        return response()->json([
            'message' => 'Book added to favorites.',
        ], 201);
    }


    public function destroy(Request $request,book $book){
        $request->user()
            ->favorites()
            ->detach($book);
        return response()->json([
            'message' => 'Book removed from favorites.',
        ], 200);
    }
}

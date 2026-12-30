<?php



namespace App\Http\Controllers;



use App\Http\Requests\Category\StoreCategoryRequest;

use App\Http\Requests\Category\UpdateCategoryRequest;

use App\Http\Resources\CategoryResource;

use App\Models\Category;

use Illuminate\Http\JsonResponse;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;



class CategoryController extends Controller

{

    public function index(Request $request): AnonymousResourceCollection

    {

        $q = Category::query()->orderBy('id');
        if ($s = $request->query('search')) {
            $s = addcslashes((string) $s, '%_\\');
            $q->where(fn ($w) => $w
                ->where('category_name_arabic', 'like', "%{$s}%")
                ->orWhere('category_name_english', 'like', "%{$s}%"));
        }



        return CategoryResource::collection($q->get());

    }



    public function store(StoreCategoryRequest $request): JsonResponse

    {

        $category = Category::create($request->validated());



        return (new CategoryResource($category))

            ->response()

            ->setStatusCode(201);

    }



    public function update(UpdateCategoryRequest $request,Category $category): CategoryResource

    {

        $category->update($request->validated());
        return new CategoryResource($category->fresh());

    }



    public function destroy(int $id): JsonResponse

    {

        $category = Category::findOrFail($id);



        if ($category->books()->withTrashed()->exists()) {

            return response()->json([

                'message' => 'Cannot delete category while books are associated with it.',

            ], 409);

        }



        $category->delete();



        return response()->json([

            'message' => 'Category deleted successfully.',

        ]);

    }

}


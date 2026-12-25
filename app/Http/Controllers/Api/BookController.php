<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::with('category')->where('quantity','>',0);

        //العرض حسب رقم التصنيف
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        //البحث بالاسم او المؤلف او اسم التصنيف
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('author', 'like', "%{$search}%")
                  ->orWhereHas('category',function($categoryQuery) use ($search){
                    $categoryQuery->where('name', 'like', "%{$search}%" );
                  });
            });
        }

        return response()->json($query->latest()->get());
    }

    public function show(Book $book)
    {
        return response()->json($book->load('category'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'author'      => 'required|string|max:255',
            'quantity'    => 'required|integer|min:0',
            'price'       => 'required|numeric|min:0',
            'description' => 'required|string',
        ]);
        $book = Book::create($validated);

        return response()->json([
            'message' => 'Book created successfully',
            'data'    => $book->load('category'),
        ], 201);
    }

    public function byCategory(Request $request, $categoryId = null)
   {
    $categoryId = $categoryId ?? $request->query('category_id');

    $books = Book::with('category')
        ->where('quantity', '>', 0)
        ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
        ->latest()
        ->get();

    return response()->json([
        'status' => true,
        'data' => $books,
    ], 200);
   }

    public function update(Request $request, Book $book)
    {
        $validated = $request->validate([
            'title'       => 'sometimes|required|string|max:255',
            'category_id' => 'sometimes|required|exists:categories,id',
            'author'      => 'sometimes|required|string|max:255',
            'quantity'    => 'sometimes|required|integer|min:0',
            'price'       => 'sometimes|required|numeric|min:0',
            'description' => 'sometimes|required|string',
        ]);

        $book->update($validated);

        return response()->json([
            'message' => 'Book updated successfully',
            'data'    => $book->load('category'),
        ]);
    }

    public function destroy(Book $book)
    {
        $book->delete();

        return response()->json([
            'message' => 'Book deleted successfully',
        ]);
    }
}
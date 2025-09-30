<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Http\Resources\BookResource;

class BookController extends Controller
{
    public function all_books(Request $request)
    {
        $perPage = $request->query('per_page', 10);
        $page    = $request->query('page', 1);

        $id = $request->query('id');

        if (!empty($id)) {
            $book = Book::find($id);
            if (!$book) {
                return response()->json([
                    'message' => 'Book not found'
                ], 404);
            }
            return response()->json([
                'data' => new BookResource($book)
            ], 200);
        }

        $booksQuery = Book::latest();
        $total      = $booksQuery->count();
        $books      = $booksQuery->forPage($page, $perPage)->get();

        return response()->json([
            'data'       => BookResource::collection($books),
            'pagination' => [
                'total'        => $total,
                'per_page'     => (int) $perPage,
                'current_page' => (int) $page,
                'last_page'    => ceil($total / $perPage),
                'next_page'    => $page * $perPage < $total ? $page + 1 : null,
            ]
        ], 200);
    }

    public function add_edit_book(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'       => 'required|string|max:255',
            'author'      => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'pdf'         => 'nullable|file|mimes:pdf|max:10240',
            'id'          => 'nullable|exists:books,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation Failed',
                'errors'  => $validator->errors()->first(),
            ], 422);
        }

        $data = $validator->validated();
        $filename = null;
        $isUpdate = false;

        if ($request->id) {

            $book = Book::find($request->id);

            if (!$book) {
                return response()->json([
                    'message' => 'Book not found'
                ], 404);
            }

            if ($request->user()->id !== $book->user_id) {
                return response()->json([
                    'message' => 'You do not have permission to update this book'
                ], 403);
            }

            $book->title       = $data['title'];
            $book->author      = $data['author'] ?? null;
            $book->description = $data['description'] ?? null;

            if ($request->hasFile('pdf')) {
                $file = $request->file('pdf');
                $filename = Str::random(20) . '.' . $file->getClientOriginalExtension();
                Storage::disk('public')->putFileAs('books', $file, $filename);
                $book->pdf_path = $filename;
            }

            $book->save();
        } else {
            $book = new Book();
            $book->user_id     = $request->user()->id;
            $book->title       = $data['title'];
            $book->author      = $data['author'] ?? null;
            $book->description = $data['description'] ?? null;

            if ($request->hasFile('pdf')) {
                $file = $request->file('pdf');
                $filename = Str::random(20) . '.' . $file->getClientOriginalExtension();
                Storage::disk('public')->putFileAs('books', $file, $filename);
                $book->pdf_path = $filename;
            }

            $book->save();
        }

        return response()->json([
            'message' => $request->id ? 'Book updated successfully' : 'Book created successfully',
            'data'    => new BookResource($book)
        ], $request->id ? 200 : 201);
    }


    public function delete_book(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:books,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation Failed',
                'errors'  => $validator->errors()->first(),
            ], 422);
        }

        $book = Book::find($request->id);
        if (!$book) {
            return response()->json(['message' => 'Book not found!'], 403);
        }
        if ($request->user()->id !== $book->user_id) {
            return response()->json(['message' => 'You do not have permission to delete this book'], 403);
        }
        $book->delete();
        return response()->json(['message' => 'Book deleted successfully'], 200);
    }
}

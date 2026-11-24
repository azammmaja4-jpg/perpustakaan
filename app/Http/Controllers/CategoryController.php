<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::withCount('books')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->q.'%'))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('categories.index', compact('categories'));
    }

    public function create()
    {
        return view('categories.create');
    }

    public function store(CategoryRequest $request, ActivityLogger $logger)
    {
        $category = Category::create([
            'name' => $request->name,
            'slug' => Category::makeSlug($request->name),
            'description' => $request->description,
        ]);

        $logger->log('category.created', "Kategori {$category->name} ditambahkan.", $category);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category)
    {
        return view('categories.edit', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category, ActivityLogger $logger)
    {
        $category->update([
            'name' => $request->name,
            'slug' => Category::makeSlug($request->name, $category->id),
            'description' => $request->description,
        ]);

        $logger->log('category.updated', "Kategori {$category->name} diperbarui.", $category);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category, ActivityLogger $logger)
    {
        if ($category->books()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh buku. Pindahkan buku terlebih dahulu.');
        }

        $name = $category->name;
        $category->delete();
        $logger->log('category.deleted', "Kategori {$name} dihapus.");

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil dihapus.');
    }
}

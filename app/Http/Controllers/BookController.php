<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookRequest;
use App\Models\Book;
use App\Models\Category;
use App\Services\ActivityLogger;
use App\Services\BookReferenceService;
use App\Services\BookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookController extends Controller
{
    public function __construct(private readonly BookService $books) {}

    public function index(Request $request)
    {
        $books = Book::with('category')
            ->withCount('loanItems')
            ->search($request->q)
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->category))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('availability'), function ($q) use ($request) {
                if ($request->availability === 'tersedia') {
                    $q->where('available_stock', '>', 0);
                } elseif ($request->availability === 'habis') {
                    $q->where('available_stock', 0);
                }
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('books.index', compact('books', 'categories'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('books.create', compact('categories'));
    }

    public function importView()
    {
        return view('books.import');
    }

    public function store(BookRequest $request, ActivityLogger $logger)
    {
        $data = $request->safe()->except(['cover', 'cover_url', 'remove_cover']);
        $cover = $request->file('cover');

        if (! $cover) {
            $data['cover_url'] = $request->input('cover_url') ?: null;
        }

        $book = $this->books->create($data, $cover);
        $logger->log('book.created', "Buku \"{$book->title}\" ditambahkan.", $book);

        return redirect()->route('admin.books.index')->with('success', 'Buku berhasil ditambahkan.');
    }

    public function show(Book $book)
    {
        $book->load(['category', 'loanItems' => fn ($q) => $q->with('loan.user')->latest()->take(10)]);

        return view('books.show', compact('book'));
    }

    public function edit(Book $book)
    {
        $categories = Category::orderBy('name')->get();

        return view('books.edit', compact('book', 'categories'));
    }

    public function update(BookRequest $request, Book $book, ActivityLogger $logger)
    {
        $data = $request->safe()->except(['cover', 'cover_url', 'remove_cover']);
        $cover = $request->file('cover');

        if (! $cover) {
            if ($request->boolean('remove_cover')) {
                $this->books->deleteCover($book);
                $data['cover_url'] = null;
            } elseif ($request->filled('cover_url')) {
                $data['cover_url'] = $request->input('cover_url');
            }
        }

        $this->books->update($book, $data, $cover);
        $logger->log('book.updated', "Buku \"{$book->title}\" diperbarui.", $book);

        return redirect()->route('admin.books.index')->with('success', 'Buku berhasil diperbarui.');
    }

    public function destroy(Book $book, ActivityLogger $logger)
    {
        $this->books->delete($book);
        $logger->log('book.deleted', "Buku \"{$book->title}\" dihapus.");

        return redirect()->route('admin.books.index')->with('success', 'Buku berhasil dihapus.');
    }

    public function lookup(Request $request, BookReferenceService $references)
    {
        $request->validate([
            'isbn' => ['required', 'string', 'max:20'],
        ]);

        $result = $references->lookup($request->isbn);

        if (! $result) {
            return response()->json([
                'found' => false,
                'message' => 'Metadata tidak ditemukan. Periksa kembali ISBN atau isi data secara manual.',
            ], 404);
        }

        return response()->json(['found' => true, 'data' => $result]);
    }

    public function export(Request $request)
    {
        $filename = 'buku-perpustakaan-azam-'.now()->format('YmdHis').'.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($request) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'kategori', 'judul', 'pengarang', 'isbn', 'penerbit',
                'tahun_terbit', 'harga', 'stok', 'stok_tersedia', 'deskripsi',
                'url_referensi', 'status',
            ]);

            $query = Book::with('category')
                ->search($request->q)
                ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->category))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status));

            foreach ($query->cursor() as $book) {
                fputcsv($handle, [
                    $book->category->name,
                    $book->title,
                    $book->author,
                    $book->isbn ?? '',
                    $book->publisher ?? '',
                    $book->publish_year ?? '',
                    $book->price,
                    $book->stock,
                    $book->available_stock,
                    $book->description ?? '',
                    $book->reference_url ?? '',
                    $book->status,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $path = $request->file('file')->getRealPath();
        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);

        if ($header === false) {
            return back()->with('error', 'File CSV kosong atau tidak valid.');
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($handle, $header, &$imported, &$skipped, &$errors) {
            $rowNumber = 1;
            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;
                $data = array_combine($header, $row);

                if (! $data || empty($data['judul']) || empty($data['kategori'])) {
                    $skipped++;
                    continue;
                }

                $category = Category::where('name', trim($data['kategori']))->first();
                if (! $category) {
                    $errors[] = "Baris {$rowNumber}: kategori '{$data['kategori']}' tidak ditemukan.";
                    $skipped++;
                    continue;
                }

                $stock = (int) ($data['stok'] ?? 1);
                $available = (int) ($data['stok_tersedia'] ?? $data['stok'] ?? 1);
                $price = (float) ($data['harga'] ?? 0);

                try {
                    Book::create([
                        'category_id' => $category->id,
                        'title' => trim($data['judul']),
                        'slug' => Book::makeSlug(trim($data['judul'])),
                        'author' => trim($data['pengarang'] ?? 'Tidak diketahui'),
                        'isbn' => trim($data['isbn'] ?? '') ?: null,
                        'publisher' => trim($data['penerbit'] ?? '') ?: null,
                        'publish_year' => (int) ($data['tahun_terbit'] ?? date('Y')) ?: null,
                        'price' => $price,
                        'stock' => $stock,
                        'available_stock' => min($available, $stock),
                        'description' => trim($data['deskripsi'] ?? '') ?: null,
                        'reference_url' => trim($data['url_referensi'] ?? '') ?: null,
                        'status' => in_array(strtolower(trim($data['status'] ?? 'active')), ['active', 'inactive', 'lost'])
                            ? strtolower(trim($data['status']))
                            : Book::STATUS_ACTIVE,
                    ]);

                    $imported++;
                } catch (\Throwable $e) {
                    $errors[] = "Baris {$rowNumber}: {$e->getMessage()}";
                    $skipped++;
                }
            }
        });

        fclose($handle);

        $message = "Diimpor {$imported} buku.";
        if ($skipped > 0) {
            $message .= " Dilewati {$skipped} baris.";
        }
        if ($errors) {
            $message .= ' Error: '.implode('; ', array_slice($errors, 0, 5));
        }

        return back()->with($errors ? 'warning' : 'success', $message);
    }
}

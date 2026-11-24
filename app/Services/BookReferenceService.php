<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class BookReferenceService
{
    /**
     * Look up legal, public metadata for an ISBN. Results are cached for 24 hours.
     */
    public function lookup(string $isbn): ?array
    {
        $isbn = $this->normalize($isbn);

        if (! $this->isValidIsbn($isbn)) {
            return null;
        }

        return Cache::remember('book-reference:'.$isbn, now()->addDay(), function () use ($isbn) {
            $result = $this->fromOpenLibrary($isbn) ?? $this->fromGoogleBooks($isbn);

            if (! $result) {
                return null;
            }

            $result['isbn'] = $isbn;

            if (empty($result['cover_url'])) {
                $result['cover_url'] = "https://covers.openlibrary.org/b/isbn/{$isbn}-L.jpg";
            }

            if (empty($result['reference_url'])) {
                $result['reference_url'] = "https://openlibrary.org/isbn/{$isbn}";
            }

            return $result;
        });
    }

    public function normalize(string $isbn): string
    {
        return preg_replace('/[^0-9Xx]/', '', $isbn) ?? '';
    }

    public function isValidIsbn(string $isbn): bool
    {
        $isbn = strtoupper($this->normalize($isbn));

        if (strlen($isbn) === 10) {
            $sum = 0;
            for ($i = 0; $i < 10; $i++) {
                $char = $isbn[$i];
                if ($char === 'X' && $i === 9) {
                    $value = 10;
                } elseif (ctype_digit($char)) {
                    $value = (int) $char;
                } else {
                    return false;
                }
                $sum += $value * (10 - $i);
            }

            return $sum % 11 === 0;
        }

        if (strlen($isbn) === 13) {
            $sum = 0;
            for ($i = 0; $i < 13; $i++) {
                if (! ctype_digit($isbn[$i])) {
                    return false;
                }
                $sum += (int) $isbn[$i] * ($i % 2 === 0 ? 1 : 3);
            }

            return $sum % 10 === 0;
        }

        return false;
    }

    private function fromOpenLibrary(string $isbn): ?array
    {
        try {
            $response = Http::timeout(8)
                ->withHeaders(['User-Agent' => 'PerpustakaanAzam/1.0 (metadata lookup)'])
                ->get("https://openlibrary.org/api/books?bibkeys=ISBN:{$isbn}&format=json&jscmd=data");

            if (! $response->successful()) {
                return null;
            }

            $data = $response->json('ISBN:'.$isbn);

            if (! is_array($data) || empty($data['title'])) {
                return null;
            }

            $year = null;
            if (! empty($data['publish_date']) && preg_match('/(\d{4})/', $data['publish_date'], $m)) {
                $year = (int) $m[1];
            }

            return [
                'title' => $data['title'],
                'author' => collect($data['authors'] ?? [])->pluck('name')->implode(', ') ?: null,
                'publisher' => collect($data['publishers'] ?? [])->pluck('name')->implode(', ') ?: null,
                'publish_year' => $year,
                'cover_url' => $data['cover']['large'] ?? $data['cover']['medium'] ?? null,
                'reference_url' => $data['url'] ?? "https://openlibrary.org/isbn/{$isbn}",
                'description' => null,
                'source' => 'Open Library',
            ];
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    private function fromGoogleBooks(string $isbn): ?array
    {
        try {
            $response = Http::timeout(8)
                ->get('https://www.googleapis.com/books/v1/volumes', [
                    'q' => 'isbn:'.$isbn,
                    'maxResults' => 1,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $volume = $response->json('items.0.volumeInfo');

            if (! is_array($volume) || empty($volume['title'])) {
                return null;
            }

            $year = null;
            if (! empty($volume['publishedDate']) && preg_match('/(\d{4})/', $volume['publishedDate'], $m)) {
                $year = (int) $m[1];
            }

            $cover = $volume['imageLinks']['thumbnail'] ?? $volume['imageLinks']['smallThumbnail'] ?? null;

            return [
                'title' => $volume['title'],
                'author' => implode(', ', $volume['authors'] ?? []) ?: null,
                'publisher' => $volume['publisher'] ?? null,
                'publish_year' => $year,
                'cover_url' => $cover ? str_replace('http://', 'https://', $cover) : null,
                'reference_url' => $volume['canonicalVolumeLink'] ?? $volume['infoLink'] ?? null,
                'description' => isset($volume['description']) ? mb_substr(strip_tags($volume['description']), 0, 3000) : null,
                'source' => 'Google Books',
            ];
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}

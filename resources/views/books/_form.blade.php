@php
    $book = $book ?? null;
    $isEdit = (bool) $book;
@endphp

<div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
    <div class="space-y-5">
        <section class="app-card p-5 sm:p-6">
            <div class="mb-5 flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-accent/20 bg-primary/30 text-rose">
                    <x-icon name="book-open" class="h-4 w-4" />
                </span>
                <div>
                    <h2 class="font-display text-lg font-semibold text-cream">Informasi Utama</h2>
                    <p class="text-[11px] text-muted">Judul, pengarang, dan identitas buku.</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="title" class="label">Judul Buku <span class="text-danger">*</span></label>
                    <input id="title" name="title" type="text" value="{{ old('title', $book?->title) }}" required maxlength="255" class="input @error('title') input-error @enderror" placeholder="Contoh: Laskar Pelangi">
                    @error('title')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="author" class="label">Pengarang <span class="text-danger">*</span></label>
                    <input id="author" name="author" type="text" value="{{ old('author', $book?->author) }}" required maxlength="255" class="input @error('author') input-error @enderror" placeholder="Nama pengarang">
                    @error('author')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="category_id" class="label">Kategori <span class="text-danger">*</span></label>
                    <select id="category_id" name="category_id" required class="input @error('category_id') input-error @enderror">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $book?->category_id) === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="isbn" class="label">ISBN</label>
                    <div class="flex gap-2">
                        <input id="isbn" name="isbn" type="text" value="{{ old('isbn', $book?->isbn) }}" maxlength="20" class="input @error('isbn') input-error @enderror" placeholder="978... atau 10 digit">
                        <button type="button" id="isbn-lookup" data-lookup-url="{{ route('admin.books.lookup') }}" class="btn-ghost shrink-0">
                            <x-icon name="search" class="h-4 w-4" /> Cari
                        </button>
                        <button type="button" class="btn-ghost shrink-0" data-modal-open="barcode-modal" data-barcode-target="isbn" data-barcode-mode="lookup" title="Pindai barcode ISBN" aria-label="Pindai barcode ISBN">
                            <x-icon name="scan-line" class="h-4 w-4" />
                        </button>
                    </div>
                    @error('isbn')<p class="field-error">{{ $message }}</p>@enderror
                    <p id="isbn-status" class="hint">Ambil metadata legal dari Open Library atau Google Books.</p>
                </div>

                <div>
                    <label for="publisher" class="label">Penerbit</label>
                    <input id="publisher" name="publisher" type="text" value="{{ old('publisher', $book?->publisher) }}" maxlength="255" class="input @error('publisher') input-error @enderror" placeholder="Nama penerbit">
                    @error('publisher')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="publish_year" class="label">Tahun Terbit</label>
                    <input id="publish_year" name="publish_year" type="number" value="{{ old('publish_year', $book?->publish_year) }}" min="1400" max="{{ now()->year + 1 }}" class="input @error('publish_year') input-error @enderror" placeholder="{{ now()->year }}">
                    @error('publish_year')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="reference_url" class="label">URL Referensi</label>
                    <input id="reference_url" name="reference_url" type="url" value="{{ old('reference_url', $book?->reference_url) }}" maxlength="2048" class="input @error('reference_url') input-error @enderror" placeholder="https://openlibrary.org/...">
                    @error('reference_url')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="app-card p-5 sm:p-6">
            <div class="mb-5 flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-accent/20 bg-primary/30 text-rose">
                    <x-icon name="wallet" class="h-4 w-4" />
                </span>
                <div>
                    <h2 class="font-display text-lg font-semibold text-cream">Harga & Stok</h2>
                    <p class="text-[11px] text-muted">Nilai ganti rugi dan jumlah eksemplar.</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="price" class="label">Harga Buku <span class="text-danger">*</span></label>
                    <input id="price" name="price" type="number" step="0.01" min="0" value="{{ old('price', $book?->price ?? 0) }}" required class="input @error('price') input-error @enderror">
                    @error('price')<p class="field-error">{{ $message }}</p>@enderror
                    <p class="hint">Dipakai sebagai ganti rugi buku hilang.</p>
                </div>

                <div>
                    <label for="stock" class="label">Jumlah Stok <span class="text-danger">*</span></label>
                    <input id="stock" name="stock" type="number" min="0" value="{{ old('stock', $book?->stock ?? 1) }}" required class="input @error('stock') input-error @enderror">
                    @error('stock')<p class="field-error">{{ $message }}</p>@enderror
                    <p class="hint">Stok tidak boleh lebih kecil dari pinjaman aktif.</p>
                </div>

                <div>
                    <label for="status" class="label">Status <span class="text-danger">*</span></label>
                    <select id="status" name="status" required class="input @error('status') input-error @enderror">
                        <option value="active" @selected(old('status', $book?->status ?? 'active') === 'active')>Aktif</option>
                        <option value="inactive" @selected(old('status', $book?->status) === 'inactive')>Tidak aktif</option>
                        <option value="lost" @selected(old('status', $book?->status) === 'lost')>Hilang</option>
                    </select>
                    @error('status')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="app-card p-5 sm:p-6">
            <div class="mb-4 flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-accent/20 bg-primary/30 text-rose">
                    <x-icon name="list" class="h-4 w-4" />
                </span>
                <div>
                    <h2 class="font-display text-lg font-semibold text-cream">Deskripsi</h2>
                    <p class="text-[11px] text-muted">Ringkasan isi atau sinopsis buku.</p>
                </div>
            </div>

            <textarea id="description" name="description" rows="6" maxlength="5000" class="input @error('description') input-error @enderror" placeholder="Tuliskan sinopsis singkat...">{{ old('description', $book?->description) }}</textarea>
            @error('description')<p class="field-error">{{ $message }}</p>@enderror
        </section>
    </div>

    <div class="space-y-5">
        <section class="app-card p-5">
            <h2 class="font-display text-lg font-semibold text-cream">Sampul Buku</h2>
            <p class="mt-1 text-[11px] leading-relaxed text-muted">Unggah berkas gambar atau gunakan URL sampul dari sumber metadata.</p>

            <div id="cover-preview" class="mt-4 overflow-hidden rounded-xl border border-white/10 bg-gradient-to-br from-primary/50 via-surface-light to-ink">
                @if ($book?->coverUrl())
                    <img id="cover-preview-img" src="{{ $book->coverUrl() }}" alt="Pratinjau sampul {{ $book->title }}" class="aspect-[2/3] w-full object-cover">
                    <div id="cover-preview-empty" class="hidden aspect-[2/3] flex-col items-center justify-center gap-2 p-4 text-center">
                        <x-icon name="book-open" class="h-8 w-8 text-rose/60" />
                        <span class="text-[11px] text-muted">Pratinjau sampul</span>
                    </div>
                @else
                    <img id="cover-preview-img" src="" alt="Pratinjau sampul" class="hidden aspect-[2/3] w-full object-cover">
                    <div id="cover-preview-empty" class="flex aspect-[2/3] flex-col items-center justify-center gap-2 p-4 text-center">
                        <x-icon name="book-open" class="h-8 w-8 text-rose/60" />
                        <span class="text-[11px] text-muted">Pratinjau sampul</span>
                    </div>
                @endif
            </div>

            <div class="mt-4">
                <label for="cover" class="label">Unggah Sampul</label>
                <input id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" class="input file:mr-3 file:rounded-md file:border-0 file:bg-primary file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-cream @error('cover') input-error @enderror">
                @error('cover')<p class="field-error">{{ $message }}</p>@enderror
                <p class="hint">JPG, PNG, atau WEBP. Maksimal 4 MB.</p>
            </div>

            <div class="mt-4">
                <label for="cover_url" class="label">URL Sampul</label>
                <input id="cover_url" name="cover_url" type="url" value="{{ old('cover_url', str_starts_with((string) $book?->cover_url, 'http') ? $book?->cover_url : null) }}" maxlength="2048" class="input @error('cover_url') input-error @enderror" placeholder="https://covers.openlibrary.org/...">
                @error('cover_url')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            @if ($book?->cover_url)
                <label class="mt-4 flex cursor-pointer items-center gap-2 rounded-lg border border-white/5 bg-white/[0.02] px-3 py-2 text-xs text-muted">
                    <input type="checkbox" name="remove_cover" value="1" class="checkbox" @checked(old('remove_cover'))>
                    Hapus sampul saat menyimpan
                </label>
            @endif
        </section>

        <section class="app-card p-5">
            <h2 class="font-display text-lg font-semibold text-cream">Tips Metadata</h2>
            <ul class="mt-3 space-y-2 text-[11px] leading-relaxed text-muted">
                <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-success" /> Masukkan ISBN lalu tekan Cari untuk mengisi data otomatis.</li>
                <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-success" /> Periksa kembali tahun terbit dan penerbit sebelum menyimpan.</li>
                <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-success" /> Gunakan hanya sampul dan metadata legal yang tersedia publik.</li>
            </ul>
        </section>
    </div>
</div>

<div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-white/5 pt-4">
    <a href="{{ route('admin.books.index') }}" class="btn-ghost">Batal</a>
    <button type="submit" class="btn-primary">
        <x-icon name="check" class="h-4 w-4" /> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Buku' }}
    </button>
</div>

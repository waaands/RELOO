@if ($errors->any())
    <div class="reloo-form-errors" role="alert" aria-live="polite">
        <strong>Periksa kembali informasi berikut.</strong>
        <ul class="mb-0 mt-2 ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<section class="reloo-form-section" aria-labelledby="product-photos-title">
    <div class="reloo-section-heading"><span class="reloo-section-index">01</span><div><h2 id="product-photos-title">Foto produk</h2><p>Gunakan foto jelas dari beberapa sudut. Foto pertama menjadi foto utama.</p></div></div>
    @if ($product && $product->images->isNotEmpty())
        <div class="reloo-photo-grid reloo-existing-photos">
            @foreach ($product->images as $image)
                <article class="reloo-photo-tile">
                    <img src="{{ $image->url() }}" alt="Foto {{ $loop->iteration }} {{ $product->title }}">
                    @if ($image->is_primary)<span class="reloo-primary-photo-badge">Foto utama</span>@endif
                    <label class="reloo-photo-choice"><input name="primary_existing" type="radio" value="{{ $image->id }}" @checked(old('primary_existing', $image->is_primary ? $image->id : null) == $image->id)> <span>Jadikan utama</span></label>
                    <label class="reloo-photo-remove"><input name="remove_images[]" type="checkbox" value="{{ $image->id }}" @checked(in_array((string) $image->id, old('remove_images', []), true))> <span>Hapus</span></label>
                </article>
            @endforeach
        </div>
        @error('primary_existing')<p class="reloo-field-error">{{ $message }}</p>@enderror
        @error('remove_images.*')<p class="reloo-field-error">{{ $message }}</p>@enderror
    @endif
    <label class="reloo-upload-zone" for="images">
        <span class="reloo-upload-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M4 16.5v2A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5v-2"/></svg></span>
        <strong>{{ $product ? 'Tambah foto produk' : 'Pilih atau jatuhkan foto di sini' }}</strong>
        <span>JPG, PNG, atau WebP · Maksimal 8 foto · 5 MB per foto</span>
        <input id="images" name="images[]" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple @required(! $product) class="visually-hidden @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror">
    </label>
    @error('images')<p class="reloo-field-error">{{ $message }}</p>@enderror
    @error('images.*')<p class="reloo-field-error">{{ $message }}</p>@enderror
    <div class="reloo-photo-grid reloo-upload-previews" data-upload-previews aria-live="polite"></div>
    <p class="reloo-field-help">Seret foto untuk mengubah urutan. Foto pertama yang diunggah akan menjadi foto utama.</p>
</section>

<section class="reloo-form-section" aria-labelledby="product-details-title">
    <div class="reloo-section-heading"><span class="reloo-section-index">02</span><div><h2 id="product-details-title">Detail & kondisi barang</h2><p>Jelaskan produk secara jujur agar pembeli mendapat gambaran yang tepat.</p></div></div>
    <div class="reloo-field-group">
        <label for="title">Nama barang <span>*</span></label>
        <input id="title" name="title" type="text" value="{{ old('title', $product?->title) }}" maxlength="255" required class="form-control @error('title') is-invalid @enderror" placeholder="Contoh: Jaket denim vintage Levi’s">
        @error('title')<p class="reloo-field-error">{{ $message }}</p>@enderror
    </div>
    <div class="reloo-field-group">
        <label for="category_id">Kategori <span>*</span></label>
        <select id="category_id" name="category_id" required class="form-select @error('category_id') is-invalid @enderror">
            <option value="">Pilih kategori</option>
            @if ($product && ! $categories->contains('id', $product->category_id))<option value="{{ $product->category_id }}" @selected((string) old('category_id', $product->category_id) === (string) $product->category_id)>{{ $product->category->name }} (nonaktif)</option>@endif
            @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id', $product?->category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach
        </select>
        @error('category_id')<p class="reloo-field-error">{{ $message }}</p>@enderror
    </div>
    <div class="reloo-field-group">
        <label for="description">Deskripsi barang <span>*</span></label>
        <textarea id="description" name="description" rows="5" maxlength="10000" required class="form-control @error('description') is-invalid @enderror" placeholder="Ceritakan detail, bahan, ukuran aktual, dan alasan menjual barang ini.">{{ old('description', $product?->description) }}</textarea>
        <span class="reloo-field-help">Maksimal 10.000 karakter. Informasi ukuran atau brand dapat ditulis di deskripsi.</span>
        @error('description')<p class="reloo-field-error">{{ $message }}</p>@enderror
    </div>
    <div class="reloo-field-group">
        <label>Kondisi barang <span>*</span></label>
        <div class="reloo-condition-grid">
            @foreach ($conditions ?? \App\Enums\ProductCondition::cases() as $conditionOption)
                <label class="reloo-condition-option"><input type="radio" name="condition" value="{{ $conditionOption->value }}" required @checked(old('condition', $product?->condition->value ?? '') === $conditionOption->value)><span>{{ $conditionOption->label() }}</span></label>
            @endforeach
        </div>
        @error('condition')<p class="reloo-field-error">{{ $message }}</p>@enderror
    </div>
    <div class="reloo-field-group">
        <label>Ukuran cepat (opsional, sisipkan ke deskripsi)</label>
        <div class="reloo-size-grid">
            @foreach (['S', 'M', 'L', 'XL', 'All Size'] as $sizeChoice)
                <button type="button" class="reloo-size-pill" data-form-size-pill="{{ $sizeChoice }}">{{ $sizeChoice }}</button>
            @endforeach
        </div>
    </div>
    <div class="reloo-field-group reloo-stock-field">
        <label for="stock">Jumlah stok <span>*</span></label>
        <input id="stock" name="stock" type="number" value="{{ old('stock', $product?->stock ?? 1) }}" min="0" max="9999" step="1" required class="form-control @error('stock') is-invalid @enderror" inputmode="numeric">
        <span class="reloo-field-help">Untuk barang preloved satuan, gunakan stok 1.</span>
        @error('stock')<p class="reloo-field-error">{{ $message }}</p>@enderror
    </div>
</section>

<section class="reloo-form-section" aria-labelledby="product-price-title">
    <div class="reloo-section-heading"><span class="reloo-section-index">03</span><div><h2 id="product-price-title">Harga & pengaturan</h2><p>Tentukan harga yang ingin ditampilkan kepada calon pembeli.</p></div></div>
    <div class="reloo-field-group">
        <label for="price">Harga barang <span>*</span></label>
        <div class="reloo-price-input"><span>Rp</span><input id="price" name="price" type="number" value="{{ old('price', $product?->price) }}" min="1" step="1" required inputmode="numeric" class="form-control @error('price') is-invalid @enderror" placeholder="150000"></div>
        <span class="reloo-field-help">Masukkan nominal dalam Rupiah tanpa titik atau koma.</span>
        @error('price')<p class="reloo-field-error">{{ $message }}</p>@enderror
    </div>
</section>

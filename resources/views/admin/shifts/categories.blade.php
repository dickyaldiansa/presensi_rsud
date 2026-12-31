<section class="panel shift-mappings-panel category-settings-panel" id="kategori-tenaga" aria-labelledby="category-settings-title">
    <div class="shift-mappings-heading">
        <div><span class="eyebrow">KATEGORI TENAGA</span><h3 id="category-settings-title">Kelola kategori tenaga</h3><p>Tambahkan atau ubah kategori yang tersedia pada pilihan shift dan kelompok kerja.</p></div>
        <span class="shift-mappings-count">{{ $categories->count() }} kategori</span>
    </div>
    @if($errors->category->any())<div class="alert error" role="alert">{{ $errors->category->first() }}</div>@endif
    <form class="category-create-form" method="post" action="{{ route('admin.employee-categories.store') }}">
        @csrf
        <label for="new-category-name">Nama kategori baru<input id="new-category-name" name="category_name" value="{{ old('category_id') ? '' : old('category_name') }}" placeholder="Contoh: Tenaga Administrasi" maxlength="100" required></label>
        <button class="btn primary" type="submit">Tambah Kategori</button>
    </form>
    <div class="category-settings-list">
        @forelse($categories as $category)
        <div class="category-settings-row">
            <form class="category-edit-form" method="post" action="{{ route('admin.employee-categories.update', $category) }}">
                @csrf @method('PUT')
                <input type="hidden" name="category_id" value="{{ $category->id }}">
                <label for="category-name-{{ $category->id }}"><span class="category-field-label">Nama kategori</span><input id="category-name-{{ $category->id }}" name="category_name" value="{{ old('category_id') == $category->id ? old('category_name', $category->name) : $category->name }}" maxlength="100" required><small>{{ $category->shifts_count }} shift &middot; {{ $category->users_count }} akun pegawai</small></label>
                <button class="btn secondary" type="submit">Simpan</button>
            </form>
            <form class="category-delete-form" method="post" action="{{ route('admin.employee-categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori tenaga ini?')">
                @csrf @method('DELETE')
                <button class="btn category-delete-button" type="submit" aria-label="Hapus kategori {{ $category->name }}">Hapus</button>
            </form>
        </div>
        @empty
        <p class="category-settings-empty">Belum ada kategori tenaga. Tambahkan kategori pertama untuk mengatur shift.</p>
        @endforelse
    </div>
    <p class="category-settings-help">Kategori yang masih digunakan oleh shift, pegawai, atau pemetaan jabatan harus dipindahkan penggunaannya sebelum dapat dihapus.</p>
</section>

# ALUR KERJA APLIKASI — Kasir Minimarket (Laravel 12)

Panduan presentasi demo UAS. Semua nama file, folder, method, dan variabel di bawah ini
diambil langsung dari kode asli proyek, jadi bisa langsung ditunjuk saat demo.

> **Cara membaca dokumen ini:** setiap fitur dijelaskan dari 3 sisi:
> **(1) Sisi Tampilan (UI)** → apa yang dilihat pengguna.
> **(2) Alur Proses & Kode** → perjalanan Route → Controller → Model/Database → View.
> **(3) Pengaruh/Dampak** → efeknya ke fitur atau tabel lain.

---

## 1. Peta Struktur Folder & Alur Umum Aplikasi (MVC)

### Fungsi tiap folder

| Folder | Isi di proyek ini | Fungsi |
|---|---|---|
| `routes/` | `web.php` | Daftar semua URL ("alamat") aplikasi dan controller mana yang menanganinya. |
| `app/Http/Controllers/` | `AuthController.php`, `CategoryController.php`, `ProductController.php`, `TransactionController.php` | Otak logika: validasi input, memanggil Model, mengirim data ke View. |
| `app/Models/` | `User.php`, `Category.php`, `Product.php`, `Transaction.php`, `TransactionDetail.php` | Wakil tabel database (Eloquent ORM) + relasi antar tabel. |
| `database/migrations/` | `..._create_users_table.php`, `..._create_categories_table.php`, `..._create_products_table.php`, `..._create_transactions_table.php`, `..._create_transaction_details_table.php` | "Cetak biru" pembuatan tabel dan kolom di database SQLite. |
| `resources/views/` | `layouts/app.blade.php`, `dashboard.blade.php`, `auth/`, `categories/`, `products/`, `transactions/` | Tampilan HTML (Blade) yang dilihat pengguna. |

### Alur umum: dari klik menu di navbar sampai tampil kembali

Menu navbar ada di `resources/views/layouts/app.blade.php` (baris 17-33). Contoh menu
**"Produk"**:

```blade
<a class="nav-link" href="{{ route('products.index') }}">Produk</a>
```
`route('products.index')` menghasilkan URL `/products`.

```
Klik "Produk" di browser
        │
        ▼
routes/web.php
   Route::resource('products', ProductController::class);   (baris 24, di dalam grup auth)
        │   GET /products → memanggil ProductController@index
        ▼
Middleware auth   (routes/web.php:18)
   • Belum login → dialihkan ke /login
   • Sudah login → lanjut
        │
        ▼
Controller: app/Http/Controllers/ProductController.php  method index()  (baris 12-17)
   $products = Product::with('category')->latest()->get();
   return view('products.index', compact('products'));
        │
        ▼
Model: app/Models/Product.php  →  Eloquent mengirim query ke database SQLite
        │
        ▼
View: resources/views/products/index.blade.php
   @extends('layouts.app')  → memakai kerangka navbar dari layouts/app.blade.php
        │
        ▼
HTML jadi tampil kembali di layar browser
```

- `layouts/app.blade.php` adalah **kerangka induk** semua halaman. Di dalamnya ada navbar,
  `@yield('content')` (baris 50), nama kasir `Auth::user()->name` (baris 36), dan form
  logout (baris 39-42).
- Root `/` (`routes/web.php:9-11`) langsung `redirect('/dashboard')`.
- Grup `guest` (`routes/web.php:13-16`) hanya untuk `/login` (GET & POST).
- Grup `auth` (`routes/web.php:18-30`) melindungi dashboard, logout, categories, products,
  dan transactions.

> **Kalimat kunci saat demo:** "Menu navbar memanggil nama route, route mengarah ke method
> Controller, Controller memakai Model untuk baca/tulis SQLite, lalu hasilnya dikirim balik
> ke View Blade yang dibungkus `layouts/app.blade.php`."

---

## 2. Bedah Fitur 1: Dashboard

**File terkait:**
- Tampilan: `resources/views/dashboard.blade.php`
- Controller: `app/Http/Controllers/TransactionController.php` method `dashboard()` (baris 14-21)
- Route: `routes/web.php` baris 19 → `->name('dashboard')`

### (1) Sisi Tampilan (UI)

Halaman Dashboard menampilkan sapaan "Halo, **{nama kasir}**" (dashboard.blade.php:11-13)
dan **3 kartu angka** (baris 15-40):

1. **Total Produk** → `{{ $totalProducts }}`
2. **Transaksi Hari Ini** → `{{ $todayTransactions }}`
3. **Pendapatan Hari Ini** → `Rp {{ number_format($todayRevenue, 0, ',', '.') }}`

Ada juga tombol **"Buka Kasir"** (baris 8) yang menuju `route('transactions.create')`.

### (2) Alur Proses & Kode

Saat menu **Dashboard** diklik, `routes/web.php:19` memanggil
`TransactionController@dashboard`. Method ini menjalankan 3 query:

```php
$totalProducts     = Product::count();
$todayTransactions = Transaction::whereDate('created_at', today())->count();
$todayRevenue      = Transaction::whereDate('created_at', today())->sum('total_amount');
```

- `Product::count()` → menghitung **jumlah baris** di tabel `products`.
- `Transaction::whereDate('created_at', today())->count()` → menghitung transaksi yang
  tanggalnya **hari ini** (jam diabaikan).
- `sum('total_amount')` → menjumlahkan kolom `total_amount` transaksi hari ini = omzet.
- Ketiga variabel dikirim ke view lewat `compact('totalProducts', 'todayTransactions', 'todayRevenue')`.

### (3) Pengaruh/Dampak — kenapa angka berubah otomatis

Angka Dashboard **tidak pernah disimpan manual**. Setiap kali halaman dibuka, method
`dashboard()` **menghitung ulang dari data terbaru** di database. Jadi:

- Menambah produk di menu Produk → `Product::count()` naik → **Total Produk** ikut naik.
- Menyimpan transaksi di Kasir → ada baris baru di tabel `transactions` hari ini →
  **Transaksi Hari Ini** dan **Omzet Hari Ini** ikut naik.
- Menghapus produk/kategori → jumlah produk berkurang → angka Dashboard menyesuaikan.

Inilah bukti bahwa Dashboard adalah **data agregat real-time**, bukan angka statis.

---

## 3. Bedah Fitur 2: Kategori

**File terkait:**
- Tampilan: `resources/views/categories/index.blade.php`, `create.blade.php`, `edit.blade.php`
- Controller: `app/Http/Controllers/CategoryController.php` (`index`, `create`, `store`, `edit`, `update`, `destroy`)
- Model: `app/Models/Category.php`
- Route: `routes/web.php` baris 23 → `Route::resource('categories', CategoryController::class)`
- Migrasi tabel: `database/migrations/2026_11_25_030925_create_categories_table.php`

### (1) Sisi Tampilan (UI)

- **Halaman daftar** (`categories/index.blade.php`): tabel berisi kolom #, Nama, Deskripsi,
  dan tombol **Edit** + **Hapus** (baris 32-39). Deskripsi kosong ditampilkan `-`.
- **Halaman tambah** (`categories/create.blade.php`): form input `name` dan `description`
  dengan `@csrf` (baris 13-14).
- **Halaman edit** (`categories/edit.blade.php`): form yang sama, sudah terisi data lama
  via `old('name', $category->name)` (baris 18), memakai `@method('PUT')` (baris 15).
- Pesan sukses tampil lewat `@if (session('success'))` di `index.blade.php:11-13`.

### (2) Alur Proses & Kode

**Tambah kategori** (Route → Controller → Database → View):
1. Form `create.blade.php` POST ke `route('categories.store')`.
2. `CategoryController@store()` (baris 22-33) memvalidasi:
   `name` wajib & maksimal 255 karakter, `description` boleh kosong (`nullable`).
3. `Category::create($validated)` menyimpan ke tabel `categories` (kolom yang boleh diisi
   diatur `$fillable` di `Category.php:10-13`).
4. `redirect()->route('categories.index')->with('success', ...)` → kembali ke daftar.

**Edit kategori:**
1. Tombol Edit → GET `categories.edit` dengan `$category` (Route Model Binding, jadi data
   dicari otomatis dari `{category}` di URL — lihat `edit(Category $category)` baris 35).
2. Form mengirim PUT/PATCH ke `CategoryController@update()` (baris 40-51).
3. Validasi sama, lalu `$category->update($validated)`.

**Hapus kategori:**
1. Tombol Hapus → form POST + `@method('DELETE')` (`index.blade.php:34-38`).
2. `CategoryController@destroy()` (baris 53-59) memanggil `$category->delete()`.

### (3) Pengaruh/Dampak ke Fitur & Tabel Lain

**a) Muncul di dropdown Produk.**
`ProductController@create()` (`ProductController.php:21`) mengambil
`Category::orderBy('name')->get()`, lalu `products/create.blade.php:19-21` menampilkan
setiap kategori sebagai `<option>`. Begitu juga di `ProductController@edit()` (baris 44)
untuk form edit. Jadi kategori yang baru dibuat **langsung tersedia** saat menambah/mengedit
produk.

**b) `cascadeOnDelete()` di tabel `products`.**
Migration `2026_11_25_031002_create_products_table.php:16`:
```php
$table->foreignId('category_id')->constrained()->cascadeOnDelete();
```
Artinya jika sebuah kategori dihapus lewat `destroy()`, **semua produk** yang
`category_id`-nya menunjuk kategori itu **ikut terhapus otomatis di level database**.
Efek lanjutannya: produk yang hilang membuat stok di Kasir berkurang/berkurang pilihan,
dan **Total Produk** di Dashboard ikut turun.

> **Peringatan demo:** jangan hapus kategori "Makanan" saat demo kecuali memang ingin
> menunjukkan efek cascade — semua produk makanannya akan ikut terhapus.

---

## 4. Bedah Fitur 3: Produk

**File terkait:**
- Tampilan: `resources/views/products/index.blade.php`, `create.blade.php`, `edit.blade.php`
- Controller: `app/Http/Controllers/ProductController.php` (`index`, `create`, `store`, `edit`, `update`, `destroy`)
- Model: `app/Models/Product.php`
- Route: `routes/web.php` baris 24 → `Route::resource('products', ProductController::class)`
- Migrasi tabel: `database/migrations/2026_11_25_031002_create_products_table.php`

### (1) Sisi Tampilan (UI)

- **Halaman daftar** (`products/index.blade.php`): tabel kolom #, Kode, Nama, **Kategori**,
  Harga, **Stok**, dan Aksi (baris 19-27).
- **Halaman tambah** (`products/create.blade.php`): dropdown Kategori, input Kode, Nama,
  Harga, Stok.
- **Halaman edit** (`products/edit.blade.php`): form sama, sudah terisi data lama
  (`old('price', $product->price)` baris 44, dst).
- **Badge stok menipis** (lihat bagian 3 di bawah).

### (2) Alur Proses & Kode

**Mengambil data + relasi kategori (hindari N+1):**
```php
// ProductController@index(), baris 14
$products = Product::with('category')->latest()->get();
```
`with('category')` = **Eager Loading**. Ia memuat relasi `category()` (`Product.php:19-22`,
`belongsTo`) sekaligus. Tanpa ini, setiap baris yang memanggil `$product->category->name`
(`products/index.blade.php:35`) akan memicu query baru (masalah N+1).

**Tambah produk — `store()` (baris 26-40):**
```php
$validated = $request->validate([
    'category_id' => ['required', 'exists:categories,id'], // kategori harus ada
    'code'        => ['required', 'string', 'unique:products,code'], // kode unik
    'name'        => ['required', 'string'],
    'price'       => ['required', 'integer', 'min:0'],
    'stock'       => ['required', 'integer', 'min:0'],
]);
Product::create($validated);
```
- `exists:categories,id` memastikan kategori yang dipilih benar-benar ada.
- `unique:products,code` mencegah dua produk berkode sama.
- `price` & `stock` disimpan sebagai bilangan bulat (Rupiah & jumlah).

**Edit produk — `update()` (baris 49-63), validasi kode unik yang adil:**
```php
'code' => ['required', 'string', Rule::unique('products', 'code')->ignore($product->id)],
```
`->ignore($product->id)` membuat pengecekan unik **mengabaikan baris yang sedang diedit**.
Tanpa ini, menyimpan ulang produk tanpa mengubah kode akan dianggap "kode sudah dipakai".

**Hapus produk — `destroy()` (baris 65-71):** `$product->delete()`.

**Badge merah stok menipis — `products/index.blade.php:37-43`:**
```blade
@if ($product->stock < 5)
    <span class="badge bg-danger">Stok Menipis: {{ $product->stock }}</span>
@else
    <span class="badge bg-success">{{ $product->stock }}</span>
@endif
```
Logika tampilan murni di View: bila `stock < 5` → badge merah (`bg-danger`, tulisan
"Stok Menipis"); selain itu badge hijau (`bg-success`). Membantu kasir/ admin melihat
barang yang perlu restock.

### (3) Pengaruh/Dampak ke Halaman Kasir

`TransactionController@create()` (`TransactionController.php:25`) mengambil:
```php
$products = Product::with('category')->where('stock', '>', 0)->get();
```
Filter `where('stock', '>', 0)` membuat **hanya produk yang stoknya masih ada** yang muncul
sebagai `<option>` di dropdown `#productSelect` pada `transactions/create.blade.php:35-45`.
Jadi:

- Produk baru yang Anda tambahkan dengan stok > 0 → **langsung muncul di halaman Kasir**.
- Produk yang stoknya sudah habis (0) → **tidak muncul** sampai di-restock lewat Edit.
- Data `data-price` dan `data-stock` di tiap `<option>` dipakai JavaScript keranjang
  (lihat Fitur 4).

Selain itu, karena `transaction_details.product_id` memakai `cascadeOnDelete()`
(`2026_11_25_031026_create_transaction_details_table.php:17`), menghapus produk akan ikut
menghapus detail transaksi lama yang merujuk produk itu.

---

## 5. Bedah Fitur 4: Kasir / Transaksi Baru — Inti Aplikasi

**File terkait:**
- Tampilan + JavaScript keranjang: `resources/views/transactions/create.blade.php`
- Controller: `app/Http/Controllers/TransactionController.php` (`create`, `store`)
- Route: `routes/web.php` baris 26-27 → `transactions.create` (GET) & `transactions.store` (POST)
- Model: `app/Models/Transaction.php`, `app/Models/TransactionDetail.php`, `app/Models/Product.php`

### (1) Sisi Tampilan (UI) & Logika Keranjang (Frontend)

Halaman Kasir punya 2 kolom (`transactions/create.blade.php:26-101`):
- **Kiri:** dropdown pilih produk, input Jumlah Beli (`#qtyInput`), tombol
  **"Tambah ke Keranjang"** (`#addBtn`).
- **Kanan:** tabel keranjang (`#cartBody`), **Total Belanja** (`#totalDisplay`),
  input **Uang Bayar** (`#paidAmount`), tampilan **Kembalian** (`#changeDisplay`), dan
  tombol **"Simpan Transaksi"**.

**Cara kerja JavaScript (baris 103-252):**

1. **Membangun data produk** (baris 105-115): setiap `<option>` dibaca atributnya
   (`data-code`, `data-name`, `data-price`, `data-stock`) dan disimpan ke objek `products`.
   Jadi JS tahu harga & stok tanpa request ulang.

2. **`const cart = new Map();`** (baris 117): keranjang disimpan di memori browser
   (`id → {id, code, name, price, stock, qty}`).

3. **Tambah barang** (`addBtn` listener, baris 189-224):
   - Ambil `id` dari `#productSelect` dan `qty` dari `#qtyInput`.
   - Cek qty minimal 1, dan jika barang sama sudah ada, qty-nya ditambah.
   - Cek stok di layar: `if (newQty > product.stock) { alert(...) }`.
   - Simpan ke `cart`, lalu `render()`.

4. **`render()`** (baris 140-177): menggambar ulang tabel keranjang dan **membuat input
   tersembunyi** untuk dikirim ke backend:
   ```html
   <input type="hidden" name="items[0][product_id]" value="...">
   <input type="hidden" name="items[0][quantity]"   value="...">
   ```
   Nama `items[i][...]` inilah yang membuat backend menerima **array `items`**.

5. **Hitung subtotal & total otomatis:**
   - Subtotal baris = `item.price * item.qty` (baris 155).
   - `totalBelanja()` (baris 132-138) menjumlahkan semua item → `#totalDisplay`.

6. **Kembalian otomatis — `updateChange()`** (baris 179-187):
   ```js
   const change = paid - total;
   changeDisplay.textContent = rupiah(change);
   changeDisplay.classList.toggle('text-danger', change < 0);
   ```
   Dipanggil setiap kali keranjang berubah dan setiap kali user mengetik di `#paidAmount`
   (event `input`, baris 236). Merah jika uang kurang, hijau jika cukup.

7. **Validasi sebelum submit** (baris 238-249): jika keranjang kosong atau uang bayar <
   total, `event.preventDefault()` membatalkan kirim dan menampilkan `alert`.

> **Catatan penting:** JS hanya untuk kenyamanan tampilan. **Harga & total tetap dihitung
> ulang di server** agar tidak bisa dimanipulasi.

### (2) Alur Proses & Kode Backend (`TransactionController@store`)

Saat tombol **Simpan Transaksi** ditekan, form POST ke `route('transactions.store')`
→ `TransactionController@store()` (baris 30-101). Alurnya:

**(a) Validasi input (baris 32-37):**
```php
'paid_amount'        => ['required', 'integer', 'min:0'],
'items'              => ['required', 'array', 'min:1'],
'items.*.product_id' => ['required', 'exists:products,id'],
'items.*.quantity'   => ['required', 'integer', 'min:1'],
```
Perhatikan: yang divalidasi hanya `product_id` dan `quantity` dari tiap item — **harga tidak
diterima dari form**, sengaja untuk keamanan.

**(b) Membuat `invoice_code` otomatis (baris 39):**
```php
$invoiceCode = 'INV-' . now()->format('YmdHis');   // contoh: INV-20261201103000
```
Kolom `invoice_code` unik di tabel `transactions`.

**(c) Membungkus semua proses tulis dengan `DB::transaction()` (baris 42):**
```php
$result = DB::transaction(function () use ($validated, $invoiceCode) { ... });
```
Semua langkah di dalamnya menjadi **satu kesatuan atomik**. Jika ada `Exception` di
tengah jalan, Laravel otomatis **ROLLBACK**: transaksi yang sudah tersimpan, detail yang
sudah masuk, dan stok yang sudah berkurang **dibatalkan semua**. Tidak ada data setengah jadi.

**(d) Cek stok + hitung ulang harga di server (baris 46-62):**
```php
foreach ($validated['items'] as $item) {
    $product = Product::lockForUpdate()->findOrFail($item['product_id']);
    $quantity = (int) $item['quantity'];

    if ($product->stock < $quantity) {
        throw new Exception("Stok {$product->name} tidak mencukupi. Tersedia {$product->stock}.");
    }

    $subtotal     = $product->price * $quantity;  // harga dari DATABASE, bukan form
    $totalAmount += $subtotal;
    $lines[] = ['product' => $product, 'quantity' => $quantity, 'subtotal' => $subtotal];
}
```
- **`lockForUpdate()`** mengunci baris produk selama transaksi berjalan, sehingga dua kasir
  tidak bisa menjual stok terakhir secara bersamaan (kasir kedua menunggu).
- **Validasi stok di server** tetap dijalankan walau JS sudah mengecek.
- **Harga diambil dari `$product->price`** (database), jadi total selalu benar.

**(e) Validasi uang bayar cukup + hitung kembalian (baris 64-70):**
```php
if ($paidAmount < $totalAmount) {
    throw new Exception('Uang bayar kurang dari total belanja.');
}
$changeAmount = $paidAmount - $totalAmount;
```
Kembalian dihitung di server, bukan dari klien.

**(f) Simpan 1 data induk ke tabel `transactions` (baris 72-78):**
```php
$transaction = Transaction::create([
    'user_id'       => Auth::id(),      // kasir yang login
    'invoice_code'  => $invoiceCode,
    'total_amount'  => $totalAmount,
    'paid_amount'   => $paidAmount,
    'change_amount' => $changeAmount,
]);
```

**(g) Simpan banyak item ke `transaction_details` + kurangi stok (baris 80-89):**
```php
foreach ($lines as $line) {
    $transaction->details()->create([          // relasi hasMany details()
        'product_id' => $line['product']->id,
        'quantity'   => $line['quantity'],
        'price'      => $line['product']->price,   // harga saat transaksi disalin
        'subtotal'   => $line['subtotal'],
    ]);

    $line['product']->decrement('stock', $line['quantity']); // stok berkurang otomatis
}
```
- `details()->create(...)` memakai relasi `Transaction::details()` (`Transaction.php:24`),
  jadi `transaction_id` terisi otomatis.
- `price` **disalin** ke detail supaya struk lama tidak berubah walau harga produk naik nanti.
- `decrement('stock', $qty)` menjalankan pengurangan stok **atomik di database**.

**(h) Selesai / gagal (baris 91-100):**
- Sukses → `redirect()->route('transactions.show', $result['transaction_id'])` dengan
  `with('success', 'Transaksi berhasil disimpan.')`.
- Gagal → `catch (Exception $e)` → `back()->with('error', $e->getMessage())->withInput()`,
  menampilkan pesan error di `transactions/create.blade.php:12-14`.

### (3) Pengaruh/Dampak ke Fitur & Tabel Lain

- **Tabel `products`:** kolom `stock` berkurang otomatis via `decrement()` (baris 88).
  Efeknya langsung terlihat:
  - Di **halaman Produk** (`products/index.blade.php`), angka stok turun; jika menjadi
    `< 5`, badge berubah **merah** ("Stok Menipis").
  - Di **halaman Kasir**, jika stok menjadi `0`, produk **hilang** dari dropdown karena
    filter `where('stock', '>', 0)` di `create()`.
- **Tabel `transactions`:** bertambah 1 baris (header nota).
- **Tabel `transaction_details`:** bertambah sebanyak jumlah jenis barang yang dibeli.
- **Dashboard:** `Transaction::whereDate(...)->count()` dan `sum('total_amount')`
  (baris 17-18) ikut bertambah karena ada transaksi baru hari ini.
- **Riwayat Transaksi:** nota baru langsung muncul di `transactions/index.blade.php`.

> Jika stok kurang atau uang kurang, `throw new Exception` memicu rollback → **tidak ada**
> perubahan di semua tabel di atas. Ini yang membuat proses transaksi aman.

---

## 6. Bedah Fitur 5: Riwayat Transaksi & Struk Belanja

**File terkait:**
- Riwayat: `resources/views/transactions/index.blade.php`
- Struk: `resources/views/transactions/show.blade.php`
- Controller: `app/Http/Controllers/TransactionController.php` method `index()` (baris 103-108) & `show()` (baris 110-115)
- Route: `routes/web.php` baris 28-29

### (1) Sisi Tampilan (UI)

- **Riwayat** (`transactions/index.blade.php`): tabel kolom No, Kode Invoice, Tanggal &
  Waktu, Nama Kasir, Jumlah Item, Total Belanja, dan tombol **"Lihat Struk"**
  (baris 19-26, 39). Ada tombol **"Transaksi Baru"** ke halaman Kasir (baris 8).
- **Struk** (`transactions/show.blade.php`): tampilan ala struk kasir (font monospace,
  `class="receipt"`) berisi nama toko, kode invoice, tanggal, kasir, daftar item, Total,
  Uang Bayar, dan Kembalian (baris 41-94). Di bawahnya ada tombol **"Cetak Struk"** dan
  **"Kembali"** (baris 96-99).

### (2) Alur Proses & Kode

**Riwayat — `index()` (baris 103-108):**
```php
$transactions = Transaction::with(['user', 'details.product'])->latest()->get();
```
- `with(['user', 'details.product'])` adalah **eager loading bertingkat**:
  - `user` → nama kasir (relasi `Transaction::user()` `belongsTo`, `Transaction.php:19`).
  - `details.product` → semua rincian **beserta** produknya (`details()` `hasMany` di
    `Transaction.php:24`, lalu `product()` `belongsTo` di `TransactionDetail.php:23`).
- View memakainya di `index.blade.php`:
  - Nama kasir → `{{ $transaction->user->name ?? '-' }}` (baris 35)
  - Jumlah item → `{{ $transaction->details->sum('quantity') }}` (baris 36)
  - Total → `number_format($transaction->total_amount, 0, ',', '.')` (baris 37)
- `latest()` mengurutkan dari transaksi terbaru.

**Struk — `show()` (baris 110-115):**
```php
$transaction->load(['user', 'details.product']);
```
`Transaction $transaction` diisi otomatis lewat **Route Model Binding** dari `{transaction}`
di URL. `load(...)` memuat relasi untuk model yang sudah ada (mirip `with`, tapi untuk
model yang sudah diambil). View lalu menampilkan daftar item:
```blade
@foreach ($transaction->details as $detail)
    ...
    {{ $detail->product->name ?? '-' }}     (baris 67)
    {{ $detail->quantity }} x Rp ...
    Rp {{ number_format($detail->subtotal, ...) }}
@endforeach
```

**Tombol cetak struk:**
- Tombol memanggil fungsi bawaan browser `window.print()`
  (`show.blade.php:97`).
- CSS `@media print` (baris 17-34) mengatur tampilan saat dicetak:
  ```css
  @media print {
      nav, .no-print { display: none !important; }   /* navbar & tombol disembunyikan */
      body { background: #fff !important; }
      main.container { max-width: 100% !important; padding: 0 !important; }
      .receipt { max-width: 100%; border: 0 !important; box-shadow: none !important; }
  }
  ```
  Tombol "Cetak Struk"/"Kembali" diberi class `no-print` (baris 96) agar tidak ikut tercetak.

### (3) Pengaruh/Dampak ke Fitur & Tabel Lain

- Riwayat membaca langsung dari tabel `transactions` + `transaction_details`, sehingga
  transaksi yang baru disimpan di Kasir **langsung tercatat** di daftar riwayat.
- Nama kasir diambil dari relasi `users`, jadi jika data user berubah, tampilan riwayat
  ikut menyesuaikan (kecuali transaksi sudah terhapus karena cascade).
- Karena `transaction_id` dan `product_id` di `transaction_details` memakai
  `cascadeOnDelete()`, menghapus transaksi atau produk akan menghapus detailnya. Jika detail
  hilang, daftar item di struk lama juga ikut hilang.

---

## 7. Urutan Skenario Demo & Poin Penjelasan ke Dosen

Berikut urutan demo yang paling meyakinkan. Siapkan aplikasi dengan
`php artisan migrate:fresh --seed` lalu `php artisan serve`, login dengan
**`kasir@minimarket.test` / `password`**.

### Langkah 0 — Pembuka (1 menit)
1. Tunjukkan struktur folder: `routes/`, `app/Http/Controllers/`, `app/Models/`,
   `database/migrations/`, `resources/views/`.
2. Jelaskan alur umum: navbar → `routes/web.php` → middleware `auth` → Controller → Model
   → SQLite → View. (Bagian 1.)

### Langkah 1 — Tunjukkan angka awal Dashboard
1. Buka `/dashboard` → tunjukkan **Total Produk**, **Transaksi Hari Ini**, **Omzet Hari Ini**.
2. Buka file `app/Http/Controllers/TransactionController.php` method `dashboard()`,
   tunjukkan 3 query: `Product::count()`, `whereDate('created_at', today())->count()`,
   `sum('total_amount')`.
3. **Poin ke dosen:** "Angka ini dihitung ulang setiap halaman dibuka, jadi selalu
   real-time, bukan disimpan manual."

### Langkah 2 — Cek / tambah Produk
1. Buka menu **Produk** (`/products`). Tunjukkan kolom Kategori dan badge stok.
2. Jika ada produk dengan stok < 5, tunjuk badge **merah** → buka
   `resources/views/products/index.blade.php:37-43`.
3. Tambah produk baru (menu Tambah Produk) → tunjukkan validasi `unique:products,code`
   di `app/Http/Controllers/ProductController.php` method `store()` (baris 30).
4. **Poin ke dosen:** "`Product::with('category')` di method `index()` (baris 14) mencegah
   masalah N+1 query."

### Langkah 3 — Lakukan transaksi di Kasir
1. Buka menu **Kasir** (`/transactions/create`).
2. Pilih produk yang **stoknya sedikit** (mis. stok 5) agar efeknya dramatis, isi qty,
   klik **Tambah ke Keranjang**.
3. Tunjukkan: subtotal, **Total Belanja**, isi **Uang Bayar**, dan **Kembalian** berubah
   otomatis. Buka `resources/views/transactions/create.blade.php` dan tunjuk fungsi
   `totalBelanja()` (baris 132) dan `updateChange()` (baris 179).
4. Coba dulu isi uang bayar **kurang** → tunjukkan `alert` mencegah submit (baris 245-248).
5. Isi uang yang cukup → klik **Simpan Transaksi**.

### Langkah 4 — Tunjukkan logika server (saat dosen bertanya "kok aman?")
Buka `app/Http/Controllers/TransactionController.php` method `store()` dan tunjuk berurutan:
- `DB::transaction()` (baris 42) → atomik / rollback.
- `Product::lockForUpdate()` (baris 47) → kunci stok, cegah bentrok dua kasir.
- `$product->price * $quantity` (baris 54) → harga dihitung server.
- Validasi `stock < $quantity` & uang kurang (baris 50, 66) → `throw new Exception`.
- `Transaction::create` (baris 72) → 1 data induk.
- `details()->create` (baris 81) → banyak detail.
- `decrement('stock', ...)` (baris 88) → stok berkurang otomatis.

### Langkah 5 — Buktikan efek otomatisnya
1. Setelah simpan, aplikasi masuk ke halaman **struk** (`transactions/show`).
2. Kembali ke menu **Produk** → tunjukkan **stok produk yang dibeli sudah berkurang**.
   Jika tinggal < 5, badge jadi **merah**.
3. Buka **Dashboard** → tunjukkan **Transaksi Hari Ini** dan **Omzet Hari Ini** naik.
4. Buka **Riwayat Transaksi** → tunjukkan nota baru di paling atas, dengan nama kasir,
   jumlah item, dan total yang benar.
5. **Poin ke dosen:** "Satu proses transaksi mengubah 3 tabel sekaligus (`transactions`,
   `transaction_details`, `products`) secara atomik, lalu langsung tecermin di Dashboard,
   Produk, dan Riwayat."

### Langkah 6 — Tunjukkan struk & data di database
1. Di halaman struk, klik **Cetak Struk** → tunjukkan preview cetak bersih tanpa navbar
   (efek `@media print` di `resources/views/transactions/show.blade.php:17-34` dan
   `window.print()` di baris 97).
2. Buka file SQLite `database/database.sqlite` (mis. pakai penampil SQLite atau
   `php artisan tinker`) dan tunjukkan isi tabel `transactions` serta `transaction_details`
   yang baru saja dibuat.

### Langkah 7 — Skenario error (opsional, sangat meyakinkan)
1. Buka dua tab Kasir untuk produk yang sama dengan stok terakhir, atau isi qty melebihi
   stok secara manual lewat DevTools lalu submit.
2. Server akan menolak via `throw new Exception` dan **rollback**. Tunjukkan pesan error
   di halaman Kasir (`transactions/create.blade.php:12-14`).
3. **Poin ke dosen:** "Karena `DB::transaction()`, tidak ada satu pun data yang tersimpan
   setengah jalan."

### Daftar file yang perlu dibuka saat dosen bertanya

| Jika dosen bertanya tentang… | Buka file / method ini |
|---|---|
| Alur URL & middleware | `routes/web.php` (baris 18-30) |
| Navbar & layout | `resources/views/layouts/app.blade.php` |
| Login & keamanan session | `app/Http/Controllers/AuthController.php` method `login()` |
| Dashboard otomatis | `app/Http/Controllers/TransactionController.php` method `dashboard()` |
| CRUD kategori | `app/Http/Controllers/CategoryController.php` |
| Cascade hapus kategori | `database/migrations/2026_11_25_031002_create_products_table.php` (baris 16) |
| CRUD produk & N+1 | `app/Http/Controllers/ProductController.php` method `index()` (baris 14) |
| Badge stok merah | `resources/views/products/index.blade.php` (baris 37-43) |
| Keranjang & kembalian | `resources/views/transactions/create.blade.php` (baris 103-252) |
| Inti transaksi & stok | `app/Http/Controllers/TransactionController.php` method `store()` (baris 30-101) |
| Riwayat & struk | `app/Http/Controllers/TransactionController.php` method `index()` & `show()` |
| Cetak struk | `resources/views/transactions/show.blade.php` (`@media print` baris 17, tombol baris 97) |
| Data awal demo | `database/seeders/DatabaseSeeder.php` |

**Akun demo:** email `kasir@minimarket.test` / password `password`.

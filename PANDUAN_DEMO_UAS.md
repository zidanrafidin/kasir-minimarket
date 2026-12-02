# PANDUAN DEMO UAS — Aplikasi Kasir Minimarket (Laravel 12)

Dokumen ini disusun berdasarkan **kode asli** proyek ini. Semua nama file, method,
variabel, dan baris kode yang disebut di sini benar-benar ada di proyek. Gunakan
panduan ini sebagai naskah presentasi demo UAS.

---

## Daftar Isi

1. [Gambaran Arsitektur MVC & Alur Request](#1-gambaran-arsitektur-mvc--alur-request)
2. [Desain Database (5 Tabel) & Relasi Eloquent](#2-desain-database-5-tabel--relasi-eloquent)
3. [Bedah Alur Kode & Logika per Fitur (End-to-End)](#3-bedah-alur-kode--logika-per-fitur-end-to-end)
4. [Simulasi Tanya-Jawab (Q&A) Saat Demo ke Dosen](#4-simulasi-tanya-jawab-qa-saat-demo-ke-dosen)

---

## 1. Gambaran Arsitektur MVC & Alur Request

Proyek ini memakai pola **MVC (Model–View–Controller)** khas Laravel.

| Komponen | Lokasi di proyek | Tugas |
|---|---|---|
| **Route** | `routes/web.php` | Pintu masuk semua URL, menentukan controller mana yang menangani. |
| **Middleware** | `guest`, `auth` (bawaan Laravel) | Menyaring user yang sudah/belum login. |
| **Controller** | `app/Http/Controllers/` | Otak logika: validasi, memanggil Model, mengirim data ke View. |
| **Model (Eloquent ORM)** | `app/Models/` | Representasi tabel database + relasi antar tabel. |
| **Database** | SQLite (`DB_CONNECTION=sqlite`) | Menyimpan data permanen. |
| **View (Blade)** | `resources/views/` | Tampilan HTML; layout utama `layouts/app.blade.php`. |

### Alur lengkap satu request (contoh: membuka halaman Kasir)

```
Browser  →  GET /transactions/create
   │
   ▼
routes/web.php:26
   Route::get('/transactions/create', [TransactionController::class, 'create'])
       ->name('transactions.create');
   │  (route ini berada di dalam grup Route::middleware('auth'))
   ▼
Middleware auth  → cek apakah user sudah login.
   • Belum login  → otomatis redirect ke route('login') (GET /login).
   • Sudah login  → lanjut.
   │
   ▼
Controller: TransactionController@create  (TransactionController.php:23-28)
   $products = Product::with('category')->where('stock', '>', 0)->get();
   return view('transactions.create', compact('products'));
   │
   ├─ Model  : Product::with('category')  → Eloquent ORM membuat query ke SQLite,
   │           mengambil produk yang stoknya > 0 sekaligus data kategorinya.
   │
   ▼
Database SQLite  → mengembalikan baris-baris data ke Model.
   │
   ▼
View: resources/views/transactions/create.blade.php
   @extends('layouts.app')  → memakai kerangka dari layouts/app.blade.php
   (navbar, container, Bootstrap) lalu mengisi @section('content').
   │
   ▼
HTML jadi dikirim balik ke Browser → user melihat halaman Kasir.
```

Poin penting untuk dosen:

- **Controller tidak menulis SQL mentah.** Ia memakai Eloquent (`Product::...`),
  jadi kode lebih aman dan ringkas.
- **`layouts/app.blade.php` adalah induk semua halaman** (lihat baris `@extends('layouts.app')`
  di setiap view). Di dalamnya ada navbar, `@yield('content')`, dan `Auth::user()->name`
  (app.blade.php:36).
- **Root `/`** (`routes/web.php:9-11`) langsung `redirect('/dashboard')`.
- **Pembagian route** (`routes/web.php`):
  - Middleware `guest` (baris 13-16): hanya `/login` (GET & POST). User yang sudah
    login tidak bisa membuka halaman login lagi.
  - Middleware `auth` (baris 18-30): semua fitur utama — dashboard, logout,
    `categories`, `products`, dan `transactions`.

> **Cara menjelaskan singkat ke dosen:** "Request dari browser masuk ke `routes/web.php`,
> disaring middleware `auth`, diteruskan ke method Controller, Controller memakai Model
> Eloquent untuk baca/tulis SQLite, lalu hasilnya dikirim ke View Blade yang dibungkus
> `layouts/app.blade.php`."

---

## 2. Desain Database (5 Tabel) & Relasi Eloquent

### 2.1 Lima tabel inti

**1) `users`** — `database/migrations/0001_01_01_000000_create_users_table.php`
Menyimpan akun kasir yang login.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, PK | Primary key. |
| `name` | string | Nama kasir. |
| `email` | string, unique | Dipakai untuk login. |
| `password` | string | Disimpan dalam bentuk **hash** (di-cast `'hashed'` di `User.php:47`). |
| `email_verified_at`, `remember_token`, `timestamps` | — | Bawaan Laravel. |

Akun demo dari `DatabaseSeeder.php`: email **`kasir@minimarket.test`**, password **`password`**.

**2) `categories`** — `database/migrations/2026_11_25_030925_create_categories_table.php`
Kategori produk (mis. Makanan, Minuman).

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, PK | Primary key. |
| `name` | string | Nama kategori. |
| `description` | text, nullable | Boleh kosong. |
| `timestamps` | — | `created_at`, `updated_at`. |

**3) `products`** — `database/migrations/2026_11_25_031002_create_products_table.php`
Barang yang dijual.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, PK | Primary key. |
| `category_id` | foreignId → `categories.id` | **Foreign key**, `constrained()->cascadeOnDelete()`. |
| `code` | string, unique | Kode barang (mis. `MKN001`). |
| `name` | string | Nama barang. |
| `price` | integer | Harga satuan (Rupiah). |
| `stock` | integer | Stok tersedia. |
| `timestamps` | — | — |

**4) `transactions`** — `database/migrations/2026_11_25_031016_create_transactions_table.php`
Header/nota transaksi.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, PK | Primary key. |
| `user_id` | foreignId → `users.id` | Kasir yang bertransaksi, `constrained()->cascadeOnDelete()`. |
| `invoice_code` | string, unique | Kode invoice (mis. `INV-20261201103000`). |
| `total_amount` | integer | Total belanja. |
| `paid_amount` | integer | Uang dibayar. |
| `change_amount` | integer | Kembalian. |
| `timestamps` | — | `created_at` dipakai untuk laporan harian. |

**5) `transaction_details`** — `database/migrations/2026_11_25_031026_create_transaction_details_table.php`
Rincian item per transaksi (satu baris = satu produk dalam satu transaksi).

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint, PK | Primary key. |
| `transaction_id` | foreignId → `transactions.id` | Menempel ke header nota, `constrained()->cascadeOnDelete()`. |
| `product_id` | foreignId → `products.id` | Produk yang dibeli, `constrained()->cascadeOnDelete()`. |
| `quantity` | integer | Jumlah beli. |
| `price` | integer | **Harga saat transaksi** (disalin, bukan join ke `products`). |
| `subtotal` | integer | `price × quantity` saat itu. |
| `timestamps` | — | — |

### 2.2 Primary Key, Foreign Key, dan `cascadeOnDelete()`

- **Primary Key (PK):** kolom `id` (`$table->id()`) yang unik menandai tiap baris.
  Contoh: satu `products.id` hanya mewakili satu produk.
- **Foreign Key (FK):** kolom yang menunjuk PK di tabel lain. Contoh `products.category_id`
  menunjuk ke `categories.id`; `transaction_details.transaction_id` menunjuk ke
  `transactions.id`.
  - `foreignId('category_id')->constrained()` otomatis membuat FK + aturan database
    bahwa nilainya **harus ada** di tabel `categories` (mencegah kategori "hantu").
- **`cascadeOnDelete()`:** jika data induk dihapus, semua data anak yang merujuk ikut
  terhapus **otomatis di level database**. Contoh di migration:
  - `products`: `foreignId('category_id')->constrained()->cascadeOnDelete();`
    → Hapus kategori, produk di kategori itu **ikut terhapus**.
  - `transactions`: `foreignId('user_id')->constrained()->cascadeOnDelete();`
    → Hapus user, transaksi miliknya ikut terhapus.
  - `transaction_details`: `transaction_id` **dan** `product_id` memakai
    `cascadeOnDelete()` → hapus nota atau hapus produk akan membersihkan detailnya.

> **Hati-hati saat demo:** karena kategori → produk bersifat cascade, menghapus kategori
> "Makanan" akan menghapus semua produknya. Ini contoh nyata efek `cascadeOnDelete()`.

### 2.3 Relasi Eloquent (hasMany & belongsTo)

| Relasi | File Model | Method | Arah |
|---|---|---|---|
| User → Transaction | `User.php:51-54` | `transactions()` `hasMany` | 1 user punya banyak transaksi. |
| Category → Product | `Category.php:15-18` | `products()` `hasMany` | 1 kategori punya banyak produk. |
| Product → Category | `Product.php:19-22` | `category()` `belongsTo` | 1 produk milik 1 kategori. |
| Product → TransactionDetail | `Product.php:24-27` | `transactionDetails()` `hasMany` | 1 produk muncul di banyak detail. |
| Transaction → User | `Transaction.php:19-22` | `user()` `belongsTo` | 1 transaksi dibuat 1 kasir. |
| Transaction → TransactionDetail | `Transaction.php:24-27` | `details()` `hasMany` | 1 nota punya banyak rincian. |
| TransactionDetail → Transaction | `TransactionDetail.php:18-21` | `transaction()` `belongsTo` | Rincian milik 1 nota. |
| TransactionDetail → Product | `TransactionDetail.php:23-26` | `product()` `belongsTo` | Rincian menunjuk 1 produk. |

**Contoh pemanggilan nyata di Controller / View:**

```php
// ProductController.php:14  → belongsTo "category"
Product::with('category')->latest()->get();

// TransactionController.php:105 → hasMany bertingkat: details -> product, dan belongsTo user
Transaction::with(['user', 'details.product'])->latest()->get();

// TransactionController.php:81 → memanggil hasMany "details()" untuk menyimpan anak
$transaction->details()->create([...]);

// transactions/index.blade.php:36 → memakai relasi details untuk total item
{{ $transaction->details->sum('quantity') }}

// transactions/index.blade.php:35 → memakai relasi user (belongsTo)
{{ $transaction->user->name ?? '-' }}
```

**Beda `hasMany` vs `belongsTo` (cara gampang mengingat):**
- Tabel yang **memiliki kolom FK** memakai `belongsTo` (product punya `category_id`,
  detail punya `transaction_id` dan `product_id`).
- Tabel yang **dirujuk** memakai `hasMany` (category punya banyak product, transaction
  punya banyak detail).

---

## 3. Bedah Alur Kode & Logika per Fitur (End-to-End)

### 3.1 Autentikasi — `AuthController`

**Route terkait (`routes/web.php:13-16, 21`):**
```php
Route::middleware('guest')->group(function () {
    Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});
// di dalam grup auth:
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
```

**a) `showLogin()` — `AuthController.php:10-13`**
Hanya mengembalikan view `auth.login`. Form login ada di
`resources/views/auth/login.blade.php` dengan `@csrf` dan input `name="email"`,
`name="password"`.

**b) `login()` — `AuthController.php:15-31`**
```php
$credentials = $request->validate([
    'email'    => ['required', 'email'],
    'password' => ['required'],
]);
```
- **Validasi:** email wajib & format email, password wajib. Jika gagal, Laravel otomatis
  kembali ke form dengan pesan error (`$errors`).
- `Auth::attempt($credentials)` (baris 22): Laravel mencocokkan email + **hash** password
  di tabel `users`. Berhasil → `true`.
- `$request->session()->regenerate()` (baris 23): **membuat ID session baru** setelah
  login untuk mencegah serangan *session fixation* (session lama dibuang).
- `redirect()->intended('/dashboard')` (baris 25): setelah login diarahkan ke `/dashboard`;
  jika sebelumnya terlempar dari halaman tertentu karena belum login, dikembalikan ke sana.
- Gagal → `back()->withErrors([...])->onlyInput('email')` (baris 28-30): kembali ke form,
  tampilkan "Email atau password salah.", dan isi ulang email (password tidak diisi ulang).

**c) Proteksi route dengan middleware `auth`**
Semua route fitur (`dashboard`, `categories`, `products`, `transactions`) berada di
`Route::middleware('auth')->group(...)` (`routes/web.php:18-30`). Akibatnya user yang
belum login akan **otomatis diarahkan ke `/login`** saat mencoba mengakses URL tersebut.
Middleware `guest` sebaliknya mencegah user yang **sudah** login membuka `/login`.

**d) `logout()` — `AuthController.php:33-41`**
```php
Auth::logout();                              // hapus status login
$request->session()->invalidate();           // hapus seluruh data session
$request->session()->regenerateToken();      // ganti token CSRF baru
return redirect('/login');
```
Tiga langkah ini memastikan sesi benar-benar bersih (bukan sekadar pindah halaman).
Tombol logout ada di navbar `layouts/app.blade.php:39-42` (form POST + `@csrf`).

---

### 3.2 Master Data — `CategoryController` & `ProductController`

Keduanya adalah **Resource Controller**, artinya satu controller menangani 7 aksi standar
yang otomatis dipetakan route oleh `Route::resource(...)` (`routes/web.php:23-24`):

| Method | URL contoh | Route name | Fungsi |
|---|---|---|---|
| `index` | GET `/categories` | `categories.index` | Daftar data. |
| `create` | GET `/categories/create` | `categories.create` | Form tambah. |
| `store` | POST `/categories` | `categories.store` | Simpan data baru. |
| `edit` | GET `/categories/{id}/edit` | `categories.edit` | Form edit. |
| `update` | PUT/PATCH `/categories/{id}` | `categories.update` | Simpan perubahan. |
| `destroy` | DELETE `/categories/{id}` | `categories.destroy` | Hapus data. |

> `show` tidak dipakai untuk kategori/produk, jadi tidak dibuat. `Route::resource` tetap
> menyediakan route-nya, tetapi tidak bermasalah bila method tidak ada (untuk demo cukup
> jelaskan 6 method di atas yang diimplementasikan).

#### CategoryController — `app/Http/Controllers/CategoryController.php`

- **`index` (10-15):** `Category::latest()->get()` → ambil semua kategori urut terbaru,
  kirim ke `categories.index`.
- **`create` (17-20):** tampilkan form `categories.create`.
- **`store` (22-33):** validasi `name` (`required`,`string`,`max:255`) dan `description`
  (`nullable`,`string`) → `Category::create($validated)` (mass assignment memakai
  `$fillable` di `Category.php:10-13`) → redirect ke index dengan `with('success', ...)`.
- **`edit` (35-38):** **Route Model Binding** — parameter `Category $category` otomatis
  dicari Eloquent dari `{category}` di URL. Tidak perlu `find()` manual.
- **`update` (40-51):** validasi sama, lalu `$category->update($validated)`.
- **`destroy` (53-59):** `$category->delete()`. Karena `cascadeOnDelete()` di tabel
  `products`, produk dalam kategori ini ikut terhapus.

#### ProductController — `app/Http/Controllers/ProductController.php`

- **`index` (12-17) — Eager Loading untuk cegah N+1:**
  ```php
  $products = Product::with('category')->latest()->get();
  ```
  `with('category')` memuat relasi kategori **sekaligus** dalam sedikit query. Tanpa ini,
  setiap baris di view yang memanggil `$product->category->name`
  (`products/index.blade.php:35`) akan memicu query baru → **masalah N+1** (1 query produk
  + N query kategori). Dengan eager loading cukup ~2 query.
- **`create` (19-24):** `Category::orderBy('name')->get()` untuk mengisi dropdown kategori.
- **`store` (26-40):** validasi:
  ```php
  'category_id' => ['required', 'exists:categories,id'], // FK harus ada
  'code'        => ['required', 'string', 'unique:products,code'], // kode unik
  'name'        => ['required', 'string'],
  'price'       => ['required', 'integer', 'min:0'],
  'stock'       => ['required', 'integer', 'min:0'],
  ```
  Lalu `Product::create($validated)`.
- **`edit` (42-47):** kirim `$product` (route model binding) + semua kategori.
- **`update` (49-63) — validasi `unique` yang mengecualikan dirinya sendiri:**
  ```php
  'code' => ['required', 'string', Rule::unique('products', 'code')->ignore($product->id)],
  ```
  Tanpa `->ignore($product->id)`, menyimpan produk tanpa mengubah kode akan dianggap
  "kode sudah dipakai" (karena memang milik dirinya). `ignore` membuat pengecekan unik
  mengabaikan baris produk yang sedang diedit.
- **`destroy` (65-71):** hapus produk. Ingat, tabel `transaction_details` punya
  `cascadeOnDelete()` pada `product_id`, jadi detail lama yang merujuk produk ini ikut
  terhapus.

#### Badge merah stok menipis — `products/index.blade.php:37-43`
```blade
@if ($product->stock < 5)
    <span class="badge bg-danger">Stok Menipis: {{ $product->stock }}</span>
@else
    <span class="badge bg-success">{{ $product->stock }}</span>
@endif
```
Logika tampilan murni di **View**: bila `stock < 5` → badge merah (`bg-danger`) dengan
tulisan "Stok Menipis"; selain itu badge hijau (`bg-success`). Ini memudahkan kasir
melihat barang yang perlu restock.

**Form edit & delete yang benar:** form di view memakai `@method('PUT')` /
`@method('DELETE')` (lihat `categories/edit.blade.php:15`,
`categories/index.blade.php:36`) karena HTML form hanya mendukung GET/POST. Blade
mengubahnya menjadi method HTTP yang sesuai untuk `update`/`destroy`.

---

### 3.3 Transaksi Kasir — `TransactionController@create` & `store` (BAGIAN TERPENTING)

#### A. Halaman keranjang interaktif — `resources/views/transactions/create.blade.php`

**Data yang dikirim Controller (`create`, baris 23-28):**
```php
$products = Product::with('category')->where('stock', '>', 0)->get();
```
Hanya produk **dengan stok > 0** yang bisa dipilih. Eager loading `category` dipakai
lagi untuk efisiensi.

**Cara kerja JavaScript (baris 103-252):**

1. **Membangun objek `products`** (105-115): membaca setiap `<option>` di dropdown
   (`data-code`, `data-name`, `data-price`, `data-stock`) dan menyimpannya ke objek
   `products` keyed by `id`. Jadi JS tahu harga & stok **tanpa** request ulang ke server.

2. **`const cart = new Map();`** (117): keranjang disimpan di memori sebagai `Map`
   (`id → {id, code, name, price, stock, qty}`). Belum ada data yang dikirim ke server
   sampai form di-submit.

3. **Tambah item** (189-224, `addBtn` click):
   - Ambil `id` dari `productSelect.value` dan `qty` dari `qtyInput.value`.
   - Validasi JS: produk harus dipilih, qty minimal 1.
   - Hitung `newQty = (existing ? existing.qty : 0) + qty` (bisa menambah item yang sama).
   - **Cek stok di sisi klien:** `if (newQty > product.stock) { alert(...) }` → mencegah
     input melebihi stok sejak awal.
   - `cart.set(id, {...})`, lalu `render()`.

4. **`render()`** (140-177): menggambar ulang tabel keranjang. Untuk **setiap item**
   ia membuat dua `<input type="hidden">` di dalam `#itemsContainer`:
   ```html
   <input type="hidden" name="items[0][product_id]" value="...">
   <input type="hidden" name="items[0][quantity]"   value="...">
   ```
   Inilah cara array item dikirim ke backend. Nama `items[i][product_id]` /
   `items[i][quantity]` otomatis menjadi array `items` di `$request->items` saat submit.

5. **Hitung subtotal & total real-time:**
   - Subtotal per baris = `item.price * item.qty` (baris 155).
   - `totalBelanja()` (132-138) menjumlahkan `price * qty` semua item.
   - `#totalDisplay` di tfoot diperbarui setiap `render()`.

6. **Kembalian real-time — `updateChange()`** (179-187):
   ```js
   const paid   = parseInt(paidAmount.value, 10) || 0;
   const change = paid - total;
   changeDisplay.textContent = rupiah(change);
   changeDisplay.classList.toggle('text-danger', change < 0);   // merah jika kurang
   changeDisplay.classList.toggle('text-success', change >= 0 && paid > 0); // hijau jika cukup
   ```
   Dipanggil saat `render()` dan setiap kali user mengetik di `#paidAmount`
   (event `input`, baris 236).

7. **Validasi sebelum submit** (238-249): jika `cart.size === 0` atau uang bayar < total,
   `event.preventDefault()` membatalkan submit dan menampilkan `alert`. Ini lapisan
   **pertahanan di klien**; validasi sebenarnya tetap dilakukan di server (lihat B).

8. **Hapus item** (226-234): event delegation pada `cartBody`, klik `.remove-btn` →
   `cart.delete(id)` → `render()`.

> **Pesan untuk dosen:** JS di sini hanya untuk UX (hitung cepat, peringatan awal).
> **Harga dan total tetap dihitung ulang di server** agar tidak bisa dimanipulasi.

#### B. Method `store()` — baris demi baris — `TransactionController.php:30-101`

**(1) Validasi request (32-37):**
```php
$validated = $request->validate([
    'paid_amount'          => ['required', 'integer', 'min:0'],
    'items'                => ['required', 'array', 'min:1'],
    'items.*.product_id'   => ['required', 'exists:products,id'],
    'items.*.quantity'     => ['required', 'integer', 'min:1'],
]);
```
- `items` wajib array minimal 1 → keranjang tidak boleh kosong.
- `items.*.product_id` harus ada di tabel `products` (`exists`).
- `items.*.quantity` integer minimal 1.
- Perhatikan: **`price` tidak divalidasi/diterima dari form** — harga sengaja tidak
  dipercaya dari klien.

**(2) Membuat kode invoice (39):**
```php
$invoiceCode = 'INV-' . now()->format('YmdHis');
```
Contoh: `INV-20261201103000`. `invoice_code` unik di tabel `transactions`.

**(3) Membungkus semua operasi tulis dalam `DB::transaction()` (42):**
```php
$result = DB::transaction(function () use ($validated, $invoiceCode) { ... });
```
Semua operasi database di dalam closure dijalankan sebagai **satu unit atomik**. Jika
ada `Exception` di tengah jalan, Laravel **ROLLBACK** semua perubahan (transaksi batal,
detail batal, stok tidak jadi berkurang). Ini mencegah data setengah jadi.

**(4) Loop tiap item — hitung harga ulang di server (46-62):**
```php
foreach ($validated['items'] as $item) {
    $product  = Product::lockForUpdate()->findOrFail($item['product_id']); // (a)
    $quantity = (int) $item['quantity'];

    if ($product->stock < $quantity) {                                     // (b)
        throw new Exception("Stok {$product->name} tidak mencukupi. Tersedia {$product->stock}.");
    }

    $subtotal     = $product->price * $quantity;   // (c) harga dari DB, bukan form
    $totalAmount += $subtotal;

    $lines[] = ['product' => $product, 'quantity' => $quantity, 'subtotal' => $subtotal];
}
```
- **(a) `lockForUpdate()`:** mengunci baris produk di database selama transaksi berjalan.
  Kasir lain yang mencoba membaca/mengubah baris yang sama akan **menunggu** sampai
  transaksi ini selesai. Ini mencegah dua kasir menjual stok terakhir secara bersamaan
  (race condition).
- **(b) Validasi stok di server:** meski JS sudah cek, server tetap memeriksa ulang. Bila
  kurang → `throw new Exception` → otomatis memicu rollback.
- **(c) `$product->price`** diambil dari **database**, jadi walaupun user memanipulasi
  form/DevTools, total tetap benar.

**(5) Validasi uang bayar (64-70):**
```php
$paidAmount = (int) $validated['paid_amount'];
if ($paidAmount < $totalAmount) {
    throw new Exception('Uang bayar kurang dari total belanja.');
}
$changeAmount = $paidAmount - $totalAmount;
```
Kembalian dihitung di server (`paidAmount - totalAmount`), bukan dari klien.

**(6) Simpan header transaksi (72-78):**
```php
$transaction = Transaction::create([
    'user_id'       => Auth::id(),      // kasir yang sedang login
    'invoice_code'  => $invoiceCode,
    'total_amount'  => $totalAmount,    // hasil hitung server
    'paid_amount'   => $paidAmount,
    'change_amount' => $changeAmount,
]);
```

**(7) Simpan detail + kurangi stok (80-89):**
```php
foreach ($lines as $line) {
    $transaction->details()->create([         // memakai relasi hasMany details()
        'product_id' => $line['product']->id,
        'quantity'   => $line['quantity'],
        'price'      => $line['product']->price,  // harga saat transaksi disalin
        'subtotal'   => $line['subtotal'],
    ]);

    $line['product']->decrement('stock', $line['quantity']); // stok otomatis berkurang
}
```
- `details()->create(...)` memanfaatkan relasi `hasMany` (`Transaction.php:24`) sehingga
  `transaction_id` terisi otomatis.
- **`price` disalin** ke detail supaya jika harga produk berubah nanti, struk lama tidak
  berubah (histori tetap akurat).
- **`decrement('stock', $qty)`** mengurangi stok langsung di database secara atomik.

**(8) Return & redirect (91-100):**
```php
return ['transaction_id' => $transaction->id];
...
} catch (Exception $e) {
    return back()->with('error', $e->getMessage())->withInput();  // tampilkan error, isi ulang form
}
return redirect()->route('transactions.show', $result['transaction_id'])
    ->with('success', 'Transaksi berhasil disimpan.');
```
- Jika sukses → redirect ke halaman struk (`transactions.show`).
- Jika ada `Exception` (stok kurang / uang kurang / error DB) → semua perubahan
  di-rollback, user kembali ke halaman kasir dengan pesan `error` dan input sebelumnya
  (`withInput()`). Pesan error ditampilkan di `transactions/create.blade.php:12-14`.

> **Rangkuman mengapa ini lebih dari CRUD biasa (poin utama demo):**
> 1. Perhitungan harga & total **di server** (anti manipulasi).
> 2. **`DB::transaction()`** menjamin atomisitas (all-or-nothing).
> 3. **`lockForUpdate()`** mencegah race condition stok.
> 4. **Validasi stok & uang** berlapis (JS + server).
> 5. **`decrement()`** menjaga konsistensi stok otomatis.
> 6. Menyimpan **harga historis** di detail transaksi.

---

### 3.4 Dashboard, Riwayat & Struk — `dashboard`, `index`, `show`

#### a) Dashboard — `TransactionController@dashboard` (14-21)
```php
$totalProducts     = Product::count();                                // jumlah produk
$todayTransactions = Transaction::whereDate('created_at', today())->count(); // nota hari ini
$todayRevenue      = Transaction::whereDate('created_at', today())->sum('total_amount'); // omzet hari ini
```
- `count()` → hitung jumlah baris.
- `sum('total_amount')` → menjumlahkan kolom total dari transaksi hari ini.
- `whereDate('created_at', today())` → filter hanya tanggal hari ini (mengabaikan jam).
- Dikirim ke `dashboard.blade.php`, ditampilkan sebagai 3 kartu statistik
  (dashboard.blade.php:15-40) dengan `number_format(..., 0, ',', '.')` untuk format Rupiah.

#### b) Riwayat Transaksi — `index` (103-108)
```php
$transactions = Transaction::with(['user', 'details.product'])->latest()->get();
```
**Eager loading bertingkat:**
- `user` → nama kasir (relasi `belongsTo`).
- `details.product` → semua detail **beserta** produknya (detail `belongsTo` product).

Tanpa eager loading, tabel riwayat yang menampilkan `$transaction->user->name`
(index.blade.php:35) dan `$transaction->details->sum('quantity')` (:36) akan memicu
banyak query (N+1). Dengan `with([...])` semuanya dimuat efisien.
Kolom "Jumlah Item" dihitung dengan `sum('quantity')` pada koleksi `details`.

#### c) Struk / Detail — `show` (110-115)
```php
$transaction->load(['user', 'details.product']);
```
Route Model Binding (`Transaction $transaction`) mengambil transaksi dari `{transaction}`.
`load(...)` adalah eager loading untuk model yang **sudah** ada (kebalikan `with` yang
dipakai saat query baru). Hasilnya dikirim ke `transactions/show.blade.php`.

**Mekanisme cetak struk:**
- Tombol **"Cetak Struk"** memanggil `window.print()`:
  ```html
  <button onclick="window.print()" class="btn btn-primary">Cetak Struk</button>
  ```
  (`show.blade.php:97`)
- CSS `@media print` (`show.blade.php:17-34`) menyembunyikan elemen yang tidak perlu saat
  dicetak:
  ```css
  @media print {
      nav, .no-print { display: none !important; }   /* sembunyikan navbar & tombol */
      body { background: #fff !important; }           /* latar putih */
      main.container { max-width: 100% !important; padding: 0 !important; }
      .receipt { max-width: 100%; border: 0 !important; box-shadow: none !important; }
  }
  ```
  Tombol cetak & "Kembali" diberi class `no-print` (baris 96) agar tidak ikut tercetak.
  `.receipt` memakai font monospace ala struk kasir (baris 7-13).
- Rincian item dicetak dengan `@foreach ($transaction->details as $detail)` (baris 65-73)
  memakai relasi `details` dan `$detail->product->name` (relasi `product`).

---

## 4. Simulasi Tanya-Jawab (Q&A) Saat Demo ke Dosen

**Q1. "Mengapa fitur transaksi ini memenuhi syarat dan bukan sekadar CRUD relasi biasa?"**
> Karena `TransactionController@store` (TransactionController.php:30-101) melakukan jauh
> lebih dari simpan-baca. Ia (1) menghitung ulang harga & total **di server** dari
> `$product->price` (baris 54), bukan dari input klien; (2) membungkus seluruh proses dalam
> **`DB::transaction()`** (baris 42) agar atomik; (3) memakai **`lockForUpdate()`** (baris 47)
> untuk mengunci baris stok; (4) memvalidasi stok & uang bayar (baris 50-52, 66-68);
> (5) menyimpan header + banyak detail relasi `hasMany` (baris 72-86); dan (6) mengurangi
> stok otomatis via **`decrement()`** (baris 88). Ini adalah logika bisnis transaksional,
> bukan CRUD pasif.

**Q2. "Apa yang terjadi jika 2 kasir membeli barang terakhir di waktu bersamaan?"**
> Di dalam closure `DB::transaction`, setiap produk dibaca dengan
> `Product::lockForUpdate()->findOrFail(...)` (baris 47). `lockForUpdate()` memberi **row-level
> lock** di SQLite/DB: kasir kedua akan **menunggu** sampai transaksi pertama commit.
> Setelah commit, stok sudah berkurang, sehingga pengecekan `if ($product->stock < $quantity)`
> (baris 50) pada kasir kedua gagal dan melempar `Exception` → transaksinya **rollback**
> dengan pesan "Stok ... tidak mencukupi." Jadi tidak ada stok minus / oversell.

**Q3. "Bagaimana jika terjadi error di tengah penyimpanan detail transaksi?"**
> Semua langkah berada di dalam `DB::transaction(function () { ... })` (baris 42). Jika
> `Transaction::create` (baris 72) atau `details()->create` (baris 81) atau `decrement`
> (baris 88) melempar exception, Laravel menjalankan **ROLLBACK**: header transaksi, detail,
> dan pengurangan stok yang sudah sempat terjadi dibatalkan semua. `catch (Exception $e)`
> (baris 95) menangkapnya dan mengembalikan user ke form dengan `with('error')` +
> `withInput()`. Database tetap konsisten (tidak ada nota tanpa detail / stok terpotong
> tanpa nota).

**Q4. "Kenapa harga dan total dihitung ulang di server, padahal JavaScript sudah menghitung?"**
> JavaScript (`transactions/create.blade.php:132-138`) hanya untuk tampilan/UX. Data dari
> browser bisa dimanipulasi (DevTools, request palsu). Karena itu `store()` **tidak menerima**
> harga dari form — validasi hanya menerima `product_id` dan `quantity` (baris 35-36), lalu
> subtotal dihitung dari `$product->price` di database (baris 54). Dengan begitu total dan
> kembalian (baris 70) selalu benar dan aman.

**Q5. "Apa fungsi `decrement()` dan kenapa tidak pakai `$product->stock = ...; save()`?"**
> `decrement('stock', $qty)` (baris 88) menjalankan `UPDATE products SET stock = stock - qty`
> secara **atomik di level database**. Ini lebih aman daripada baca-lalu-tulis manual
> (`$product->stock = $product->stock - $qty`) yang bisa bentrok antar request. Dikombinasikan
> dengan `lockForUpdate()` dan `DB::transaction()`, stok tetap konsisten.

**Q6. "Mengapa memakai Eager Loading `with()`? Apa itu masalah N+1?"**
> N+1 terjadi saat kita query N baris lalu mengakses relasi tiap baris sehingga muncul N query
> tambahan. Contoh: `products/index.blade.php:35` membaca `$product->category->name`; tanpa
> eager loading, tiap produk memicu 1 query kategori. `Product::with('category')`
> (ProductController.php:14) memuat semua kategori sekaligus. Sama untuk riwayat:
> `Transaction::with(['user', 'details.product'])` (TransactionController.php:105) memuat
> kasir + detail + produk dalam beberapa query, bukan puluhan.

**Q7. "Apa efek `cascadeOnDelete()` dan apa risikonya?"**
> Di migration, `foreignId('category_id')->constrained()->cascadeOnDelete()`
> (create_products_table.php:16) membuat penghapusan kategori ikut menghapus produknya; di
> `transaction_details`, `transaction_id` dan `product_id` juga cascade
> (create_transaction_details_table.php:16-17). Efeknya menjaga **integritas referensial**
> (tidak ada FK menggantung), tapi risikonya penghapusan bisa berantai — misalnya hapus
> kategori menghapus banyak produk sekaligus. Karena itu saat demo harus berhati-hati.

**Q8. "Bagaimana keamanan login dan session-nya?"**
> Password di-hash otomatis (cast `'hashed'` di User.php:47) dan dicek via
> `Auth::attempt()` (AuthController.php:22). Setelah login, `session()->regenerate()`
> (baris 23) mencegah session fixation. Saat logout, `invalidate()` + `regenerateToken()`
> (baris 37-38) membersihkan session dan token CSRF. Semua route fitur dilindungi middleware
> `auth` (routes/web.php:18), dan setiap form memakai `@csrf` untuk mencegah CSRF.

**Q9. "Mengapa `invoice_code` dibuat dengan `now()->format('YmdHis')`?"**
> `TransactionController.php:39` membuat `INV-` + tanggal-jam hingga detik, mis.
> `INV-20261201103000`. Kolomnya `unique` (create_transactions_table.php:17) sehingga tiap
> nota punya identitas unik yang mudah dibaca. (Catatan jujur untuk dosen: karena berbasis
> detik, dua transaksi pada detik yang persis sama berpotensi bentrok; untuk skala demo hal
> ini dapat diterima, dan bisa ditingkatkan dengan menambahkan ID/random suffix.)

---

## Lampiran: Peta File Penting

| Kebutuhan | File |
|---|---|
| Daftar route | `routes/web.php` |
| Login/logout | `app/Http/Controllers/AuthController.php` |
| CRUD kategori | `app/Http/Controllers/CategoryController.php` |
| CRUD produk | `app/Http/Controllers/ProductController.php` |
| Dashboard + transaksi | `app/Http/Controllers/TransactionController.php` |
| Model & relasi | `app/Models/{User,Category,Product,Transaction,TransactionDetail}.php` |
| Migrasi tabel | `database/migrations/2026_11_25_*.php` |
| Data awal (seeder) | `database/seeders/DatabaseSeeder.php` |
| Layout utama | `resources/views/layouts/app.blade.php` |
| Halaman kasir + JS keranjang | `resources/views/transactions/create.blade.php` |
| Struk + `window.print()` | `resources/views/transactions/show.blade.php` |

**Akun demo:** email `kasir@minimarket.test` / password `password`.

**Perintah persiapan sebelum demo:**
```bash
php artisan migrate:fresh --seed   # bangun ulang database SQLite + data contoh
php artisan serve                  # jalankan server, buka http://127.0.0.1:8000
```

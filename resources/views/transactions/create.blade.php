@extends('layouts.app')

@section('title', 'Kasir')

@section('content')
    <h4 class="mb-3">Kasir</h4>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-semibold">Pilih Produk</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="productSelect" class="form-label">Produk</label>
                        <select id="productSelect" class="form-select">
                            <option value="">-- Pilih Produk --</option>
                            @foreach ($products as $product)
                                <option
                                    value="{{ $product->id }}"
                                    data-code="{{ $product->code }}"
                                    data-name="{{ $product->name }}"
                                    data-price="{{ $product->price }}"
                                    data-stock="{{ $product->stock }}"
                                >
                                    {{ $product->code }} - {{ $product->name }} - Rp {{ number_format($product->price, 0, ',', '.') }} (Stok: {{ $product->stock }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="qtyInput" class="form-label">Jumlah Beli</label>
                        <input type="number" id="qtyInput" class="form-control" value="1" min="1">
                    </div>
                    <button type="button" id="addBtn" class="btn btn-primary w-100">Tambah ke Keranjang</button>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <form action="{{ route('transactions.store') }}" method="POST" id="transactionForm">
                @csrf
                <div class="card shadow-sm">
                    <div class="card-header fw-semibold">Keranjang Belanja</div>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Produk</th>
                                    <th style="width: 110px;">Harga</th>
                                    <th style="width: 90px;">Qty</th>
                                    <th style="width: 130px;">Subtotal</th>
                                    <th style="width: 80px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="cartBody">
                                <tr id="emptyRow">
                                    <td colspan="5" class="text-center text-muted py-3">Keranjang masih kosong.</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-end">Total Belanja</th>
                                    <th colspan="2" id="totalDisplay">Rp 0</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="card-body">
                        <div id="itemsContainer"></div>
                        <div class="mb-3">
                            <label for="paidAmount" class="form-label">Uang Bayar</label>
                            <input type="number" id="paidAmount" name="paid_amount" class="form-control" min="0" value="{{ old('paid_amount') }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kembalian</label>
                            <div id="changeDisplay" class="form-control-plaintext fw-bold fs-5">Rp 0</div>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Simpan Transaksi</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const products = {};
            document.querySelectorAll('#productSelect option[data-code]').forEach(function (option) {
                products[option.value] = {
                    id: option.value,
                    code: option.dataset.code,
                    name: option.dataset.name,
                    price: parseInt(option.dataset.price, 10),
                    stock: parseInt(option.dataset.stock, 10),
                    qty: 0,
                };
            });

            const cart = new Map();
            const productSelect = document.getElementById('productSelect');
            const qtyInput = document.getElementById('qtyInput');
            const addBtn = document.getElementById('addBtn');
            const cartBody = document.getElementById('cartBody');
            const itemsContainer = document.getElementById('itemsContainer');
            const totalDisplay = document.getElementById('totalDisplay');
            const paidAmount = document.getElementById('paidAmount');
            const changeDisplay = document.getElementById('changeDisplay');
            const transactionForm = document.getElementById('transactionForm');

            function rupiah(value) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
            }

            function totalBelanja() {
                let total = 0;
                cart.forEach(function (item) {
                    total += item.price * item.qty;
                });
                return total;
            }

            function render() {
                cartBody.innerHTML = '';
                itemsContainer.innerHTML = '';

                if (cart.size === 0) {
                    cartBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">Keranjang masih kosong.</td></tr>';
                }

                let index = 0;
                cart.forEach(function (item) {
                    const row = document.createElement('tr');
                    row.innerHTML =
                        '<td>' + item.code + ' - ' + item.name + '</td>' +
                        '<td>' + rupiah(item.price) + '</td>' +
                        '<td>' + item.qty + '</td>' +
                        '<td>' + rupiah(item.price * item.qty) + '</td>' +
                        '<td><button type="button" class="btn btn-sm btn-danger remove-btn" data-id="' + item.id + '">Hapus</button></td>';
                    cartBody.appendChild(row);

                    const productInput = document.createElement('input');
                    productInput.type = 'hidden';
                    productInput.name = 'items[' + index + '][product_id]';
                    productInput.value = item.id;
                    itemsContainer.appendChild(productInput);

                    const qtyHidden = document.createElement('input');
                    qtyHidden.type = 'hidden';
                    qtyHidden.name = 'items[' + index + '][quantity]';
                    qtyHidden.value = item.qty;
                    itemsContainer.appendChild(qtyHidden);

                    index++;
                });

                const total = totalBelanja();
                totalDisplay.textContent = rupiah(total);
                updateChange();
            }

            function updateChange() {
                const total = totalBelanja();
                const paid = parseInt(paidAmount.value, 10) || 0;
                const change = paid - total;

                changeDisplay.textContent = rupiah(change);
                changeDisplay.classList.toggle('text-danger', change < 0);
                changeDisplay.classList.toggle('text-success', change >= 0 && paid > 0);
            }

            addBtn.addEventListener('click', function () {
                const id = productSelect.value;
                const qty = parseInt(qtyInput.value, 10) || 0;

                if (!id) {
                    alert('Pilih produk terlebih dahulu.');
                    return;
                }

                if (qty < 1) {
                    alert('Jumlah beli minimal 1.');
                    return;
                }

                const product = products[id];
                const existing = cart.get(id);
                const newQty = (existing ? existing.qty : 0) + qty;

                if (newQty > product.stock) {
                    alert('Stok ' + product.name + ' tidak mencukupi. Sisa stok: ' + product.stock + '.');
                    return;
                }

                cart.set(id, {
                    id: product.id,
                    code: product.code,
                    name: product.name,
                    price: product.price,
                    stock: product.stock,
                    qty: newQty,
                });

                productSelect.value = '';
                qtyInput.value = 1;
                render();
            });

            cartBody.addEventListener('click', function (event) {
                const button = event.target.closest('.remove-btn');
                if (!button) {
                    return;
                }

                cart.delete(button.dataset.id);
                render();
            });

            paidAmount.addEventListener('input', updateChange);

            transactionForm.addEventListener('submit', function (event) {
                if (cart.size === 0) {
                    event.preventDefault();
                    alert('Keranjang masih kosong.');
                    return;
                }

                if ((parseInt(paidAmount.value, 10) || 0) < totalBelanja()) {
                    event.preventDefault();
                    alert('Uang bayar kurang dari total belanja.');
                }
            });

            render();
        })();
    </script>
@endsection

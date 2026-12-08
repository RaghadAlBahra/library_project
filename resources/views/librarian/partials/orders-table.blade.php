<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold">Borrow Orders</div>
    <div class="card-body table-responsive">
        <table class="table table-bordered align-middle text-center">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Borrower</th>
                    <th>Address & Payment</th>
                    <th>Books & Return Dates</th>
                    <th>Total</th>
                    <th>Status & Payment Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td class="fw-bold">#{{ $order->id }}</td>
                        <td>
                            <div class="fw-semibold">{{ $order->user?->name }}</div>
                            <div class="small text-muted">{{ $order->user?->email }}</div>
                        </td>
                        <td>
                            <div>{{ $order->address }}</div>
                            <div class="small text-muted text-uppercase">{{ $order->payment_method }}</div>
                        </td>
                        <td class="text-start">
                            <ul class="list-unstyled mb-0 small">
                                @foreach ($order->items as $item)
                                    <li>
                                        • <strong>{{ $item->book?->title }}</strong> (x{{ $item->quantity }}) —
                                        Return: {{ $item->return_date ? \Carbon\Carbon::parse($item->return_date)->format('Y-m-d') : '-' }}
                                    </li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="fw-bold">{{ number_format($order->total_price, 2) }}</td>
                        <td>
                            <form method="POST" action="{{ route('librarian.orders.update', $order) }}"
                                  class="d-flex flex-wrap justify-content-center gap-1">
                                @csrf
                                @method('PATCH')
                                <select name="status" class="form-select form-select-sm w-auto">
                                    <option value="preparing" @selected($order->status === 'preparing')>Preparing</option>
                                    <option value="shipped" @selected($order->status === 'shipped')>Shipped</option>
                                    <option value="delivered" @selected($order->status === 'delivered')>Delivered</option>
                                </select>
                                <select name="payment_status" class="form-select form-select-sm w-auto">
                                    <option value="unpaid" @selected($order->payment_status === 'unpaid')>Unpaid</option>
                                    <option value="paid" @selected($order->payment_status === 'paid')>Paid</option>
                                </select>
                                <button type="submit" class="btn btn-sm btn-primary">Save</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-muted py-3">No orders found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-body">
                <div class="text-muted small">Categories</div>
                <div class="fs-4 fw-bold">{{ $categories->count() }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-body">
                <div class="text-muted small">Books</div>
                <div class="fs-4 fw-bold">{{ $books->count() }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-body">
                <div class="text-muted small">Orders</div>
                <div class="fs-4 fw-bold">{{ $orders->count() }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-body">
                <div class="text-muted small">Unread Alerts</div>
                <div class="fs-4 fw-bold text-primary">{{ $unreadNotificationsCount }}</div>
            </div>
        </div>
    </div>
</div>

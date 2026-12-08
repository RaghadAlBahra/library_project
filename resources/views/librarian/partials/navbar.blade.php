<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('librarian.dashboard') }}">
            Bookly Librarian
        </a>

        <div class="d-flex align-items-center gap-3">
            <span class="badge bg-primary">
                Unread Alerts: {{ $unreadNotificationsCount ?? 0 }}
            </span>

            <span class="text-light small">
                {{ auth()->user()->name }}
            </span>

            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm">Logout</button>
            </form>
        </div>
    </div>
</nav>

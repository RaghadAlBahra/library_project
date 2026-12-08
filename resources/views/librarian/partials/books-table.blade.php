<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-bold">Books Inventory</div>
    <div class="card-body table-responsive">
        <table class="table table-bordered align-middle text-center">
            <thead class="table-light">
                <tr>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Category</th>
                    <th>Stock</th>
                    <th>Price</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($books as $book)
                    <tr>
                        <form method="POST" action="{{ route('librarian.books.update', $book) }}">
                            @csrf
                            @method('PUT')
                            <td>
                                <input type="text" name="title" value="{{ $book->title }}" class="form-control form-control-sm" required>
                            </td>
                            <td>
                                <input type="text" name="author" value="{{ $book->author }}" class="form-control form-control-sm" required>
                            </td>
                            <td>
                                <select name="category_id" class="form-select form-select-sm" required>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected($book->category_id === $category->id)>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td style="width: 95px;">
                                <input type="number" name="stock" min="0" value="{{ $book->stock }}" class="form-control form-control-sm" required>
                            </td>
                            <td style="width: 110px;">
                                <input type="number" step="0.01" min="0" name="price" value="{{ $book->price }}" class="form-control form-control-sm" required>
                            </td>
                            <td>
                                <input type="text" name="description" value="{{ $book->description }}" class="form-control form-control-sm">
                            </td>
                            <td class="text-nowrap">
                                <button type="submit" class="btn btn-sm btn-success">Update</button>
                        </form>
                                <form method="POST" action="{{ route('librarian.books.destroy', $book) }}" class="d-inline"
                                      onsubmit="return confirm('Delete this book?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-muted py-3">No books found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

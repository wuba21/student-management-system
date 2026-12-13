@extends('backend.layouts.master')

@section('pageTitle') Library Books Catalog @endsection

@section('pageContent')
<section class="content-header">
    <h1>Library Books <small>Catalog &amp; Available Stock</small></h1>
</section>
<section class="content">
    <div class="row">
        <div class="col-md-4">
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title">Add Book to Catalog</h3></div>
                <form novalidate class="validate-form" action="{{ route('library.books_store') }}" method="POST">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required maxlength="200">
                            <span class="text-danger">{{ $errors->first('title') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Author <span class="text-danger">*</span></label>
                            <input type="text" name="author" class="form-control" required maxlength="160">
                            <span class="text-danger">{{ $errors->first('author') }}</span>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>ISBN</label>
                                    <input type="text" name="isbn" class="form-control" maxlength="40">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Category / Subject</label>
                                    <input type="text" name="category" class="form-control" placeholder="e.g. Physics, Amharic" maxlength="80">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Publisher</label>
                                    <input type="text" name="publisher" class="form-control" maxlength="160">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Shelf / Rack</label>
                                    <input type="text" name="shelf_location" class="form-control" maxlength="60">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Copies (Qty) <span class="text-danger">*</span></label>
                                    <input type="number" min="1" name="quantity" class="form-control" value="1" required>
                                    <span class="text-danger">{{ $errors->first('quantity') }}</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Unit Price (ETB)</label>
                                    <input type="number" step="0.01" min="0" name="price_etb" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-info pull-right"><i class="fa fa-plus-circle"></i> Add Book</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Book Inventory</h3>
                    <form method="GET" action="{{ route('library.books') }}" class="form-inline pull-right">
                        <input type="text" name="search" value="{{ $search }}" class="form-control input-sm" placeholder="Search title / author / ISBN">
                        <button type="submit" class="btn btn-default btn-sm">Search</button>
                    </form>
                </div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Category</th>
                                <th>Shelf</th>
                                <th>Total</th>
                                <th>Available</th>
                                <th>Price (ETB)</th>
                                <th width="60">Delete</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($books as $book)
                                <tr>
                                    <td><strong>{{ $book->title }}</strong><br><small class="text-muted">{{ $book->isbn }}</small></td>
                                    <td>{{ $book->author }}</td>
                                    <td>{{ $book->category ?: '-' }}</td>
                                    <td>{{ $book->shelf_location ?: '-' }}</td>
                                    <td>{{ $book->quantity }}</td>
                                    <td><span class="label label-{{ optional($book->stock)->quantity > 0 ? 'success' : 'danger' }}">{{ optional($book->stock)->quantity ?? 0 }}</span></td>
                                    <td>{{ $book->price_etb !== null ? number_format($book->price_etb, 2) : '-' }}</td>
                                    <td>
                                        <form action="{{ route('library.books_destroy', $book->id) }}" method="POST" onsubmit="return confirm('Delete this book?');">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted">No books in the library catalog yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="text-right">{{ $books->appends(request()->query())->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('extraScript')
<script type="text/javascript">
    $(document).ready(function () {
        Generic.initCommonPageJS();
    });
</script>
@endsection

<?php

namespace App\Http\Controllers\Backend;

use App\Book;
use App\BookIssue;
use App\BookStock;
use App\Employee;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\Services\AuditLogger;
use App\Services\RealtimeNotificationService;
use App\Student;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LibraryController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $books = Book::with('stock')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('title', 'like', '%'.$search.'%')
                        ->orWhere('author', 'like', '%'.$search.'%')
                        ->orWhere('isbn', 'like', '%'.$search.'%')
                        ->orWhere('category', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('title')
            ->paginate(25);

        return view('backend.library.books', compact('books', 'search'));
    }

    public function store(Request $request, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'isbn' => 'nullable|string|max:40',
            'title' => 'required|string|max:200',
            'author' => 'required|string|max:160',
            'publisher' => 'nullable|string|max:160',
            'category' => 'nullable|string|max:80',
            'shelf_location' => 'nullable|string|max:60',
            'quantity' => 'required|integer|min:1|max:5000',
            'price_etb' => 'nullable|numeric|min:0|max:999999',
        ]);

        $book = DB::transaction(function () use ($data) {
            $book = Book::create([
                'isbn' => $data['isbn'] ?? null,
                'title' => $data['title'],
                'author' => $data['author'],
                'publisher' => $data['publisher'] ?? null,
                'category' => $data['category'] ?? null,
                'shelf_location' => $data['shelf_location'] ?? null,
                'quantity' => $data['quantity'],
                'price_etb' => $data['price_etb'] ?? null,
                'status' => AppHelper::ACTIVE,
            ]);

            BookStock::create([
                'book_id' => $book->id,
                'quantity' => $data['quantity'],
            ]);

            return $book;
        });

        $auditLogger->record('library.book_created', $book);

        return redirect()->route('library.books')->with('success', 'Book added to library catalog.');
    }

    public function destroy($id, AuditLogger $auditLogger)
    {
        $book = Book::findOrFail($id);
        $activeIssues = BookIssue::where('book_id', $book->id)->where('status', '0')->exists();

        if ($activeIssues) {
            return redirect()->route('library.books')
                ->with('error', 'Cannot delete a book that currently has copies issued.');
        }

        DB::transaction(function () use ($book) {
            BookStock::where('book_id', $book->id)->delete();
            $book->delete();
        });

        $auditLogger->record('library.book_deleted', $book);

        return redirect()->route('library.books')->with('success', 'Book deleted.');
    }

    public function issues(Request $request)
    {
        $filter = $request->query('filter', 'issued');
        $issues = BookIssue::with(['book', 'student', 'employee'])
            ->when($filter === 'issued', function ($q) {
                $q->where('status', '0');
            })
            ->when($filter === 'overdue', function ($q) {
                $q->where('status', '0')->whereDate('due_date', '<', now()->toDateString());
            })
            ->when($filter === 'returned', function ($q) {
                $q->where('status', '1');
            })
            ->orderBy('id', 'desc')
            ->paginate(25);

        $books = Book::with('stock')
            ->where('status', AppHelper::ACTIVE)
            ->orderBy('title')
            ->get();
        $students = Student::where('status', AppHelper::ACTIVE)->orderBy('name')->get(['id', 'name', 'student_code']);
        $employees = Employee::where('status', AppHelper::ACTIVE)->orderBy('name')->get(['id', 'name', 'id_card']);

        return view('backend.library.issues', compact('issues', 'books', 'students', 'employees', 'filter'));
    }

    public function issueBook(Request $request, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'book_id' => 'required|integer|exists:books,id',
            'borrower_type' => 'required|in:STUDENT,EMPLOYEE',
            'student_id' => 'required_if:borrower_type,STUDENT|nullable|integer|exists:students,id',
            'employee_id' => 'required_if:borrower_type,EMPLOYEE|nullable|integer|exists:employees,id',
            'quantity' => 'required|integer|min:1|max:20',
            'issue_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:issue_date',
            'notes' => 'nullable|string|max:500',
        ]);

        $issue = DB::transaction(function () use ($data) {
            $stock = BookStock::where('book_id', $data['book_id'])->lockForUpdate()->first();
            if (!$stock || $stock->quantity < (int) $data['quantity']) {
                abort(422, 'Insufficient available copies in stock for this book.');
            }

            $stock->quantity -= (int) $data['quantity'];
            $stock->save();

            return BookIssue::create([
                'book_id' => $data['book_id'],
                'borrower_type' => $data['borrower_type'],
                'student_id' => $data['borrower_type'] === 'STUDENT' ? $data['student_id'] : null,
                'employee_id' => $data['borrower_type'] === 'EMPLOYEE' ? $data['employee_id'] : null,
                'quantity' => $data['quantity'],
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'],
                'fine_amount' => 0,
                'status' => '0',
                'notes' => $data['notes'] ?? null,
            ]);
        });

        $auditLogger->record('library.book_issued', $issue);
        $this->notifyBookActivity($issue, 'info', 'Book Issued');

        return redirect()->route('library.issues')->with('success', 'Book issued successfully.');
    }

    public function returnBook(Request $request, $id, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'return_date' => 'nullable|date',
            'fine_amount' => 'nullable|numeric|min:0|max:99999',
        ]);

        $issue = DB::transaction(function () use ($id, $data) {
            $issue = BookIssue::lockForUpdate()->findOrFail($id);
            if ($issue->status === '1') {
                return $issue;
            }

            $returnDate = Carbon::parse($data['return_date'] ?? now()->toDateString());
            $fine = $data['fine_amount'] ?? null;
            if ($fine === null && $returnDate->greaterThan($issue->due_date)) {
                $overdueDays = $issue->due_date->diffInDays($returnDate);
                $fine = $overdueDays * 5; // 5 ETB per overdue day default
            }

            $issue->return_date = $returnDate->toDateString();
            $issue->fine_amount = round((float) ($fine ?? 0), 2);
            $issue->status = '1';
            $issue->save();

            $stock = BookStock::where('book_id', $issue->book_id)->lockForUpdate()->first();
            if ($stock) {
                $stock->quantity += (int) $issue->quantity;
                $stock->save();
            }

            return $issue;
        });

        $auditLogger->record('library.book_returned', $issue, ['fine_etb' => $issue->fine_amount]);
        $this->notifyBookActivity($issue, 'success', 'Book Returned');

        return redirect()->route('library.issues')->with('success', 'Book marked as returned.');
    }

    private function notifyBookActivity(BookIssue $issue, string $type, string $action): void
    {
        $bookTitle = optional($issue->book)->title ?: ('Book #'.$issue->book_id);
        $due = $issue->due_date ? $issue->due_date->format('Y-m-d') : '';
        $message = "{$action}: {$bookTitle}"
            .($issue->status === '0' && $due ? " (Due {$due})." : (($issue->fine_amount > 0) ? " (Fine ETB {$issue->fine_amount})." : '.'));

        $realtime = app(RealtimeNotificationService::class);
        if ($issue->borrower_type === 'STUDENT' && $issue->student_id) {
            $realtime->notifyStudentAndParents((int) $issue->student_id, $type, $message);
        } elseif ($issue->borrower_type === 'EMPLOYEE' && $issue->employee_id) {
            $employee = Employee::find($issue->employee_id);
            if ($employee && $employee->user_id) {
                $realtime->notifyUsers(User::find($employee->user_id), $type, $message);
            }
        }
    }
}

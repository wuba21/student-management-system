<?php

namespace App\Http\Controllers\Backend;

use App\AcademicYear;
use App\FeeCategory;
use App\FeeStructure;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\IClass;
use App\Registration;
use App\Services\AuditLogger;
use App\Services\RealtimeNotificationService;
use App\Services\SmsNotificationService;
use App\StudentFeeInvoice;
use App\StudentFeePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeeController extends Controller
{
    public const FREQUENCIES = [
        'ONE_TIME' => 'One Time',
        'MONTHLY' => 'Monthly',
        'SEMESTER' => 'Semester',
        'ANNUAL' => 'Annual',
    ];

    public const PAYMENT_METHODS = [
        'CASH' => 'Cash',
        'CBE_TRANSFER' => 'CBE / Bank Transfer',
        'TELEBIRR' => 'Telebirr',
        'BANK_DEPOSIT' => 'Bank Deposit',
        'OTHER' => 'Other',
    ];

    public function categories()
    {
        $categories = FeeCategory::orderBy('name')->get();

        return view('backend.fees.categories', compact('categories'));
    }

    public function storeCategory(Request $request, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'code' => 'nullable|string|max:40',
            'description' => 'nullable|string|max:500',
            'is_mandatory' => 'nullable|boolean',
        ]);

        $category = FeeCategory::create([
            'name' => $data['name'],
            'code' => $data['code'] ?? null,
            'description' => $data['description'] ?? null,
            'is_mandatory' => $request->boolean('is_mandatory'),
            'status' => AppHelper::ACTIVE,
        ]);

        $auditLogger->record('fees.category_created', $category);

        return redirect()->route('fees.categories')->with('success', 'Fee category added.');
    }

    public function destroyCategory($id, AuditLogger $auditLogger)
    {
        $category = FeeCategory::findOrFail($id);
        $inUse = FeeStructure::where('fee_category_id', $category->id)->exists()
            || StudentFeeInvoice::where('fee_category_id', $category->id)->exists();

        if ($inUse) {
            return redirect()->route('fees.categories')
                ->with('error', 'Cannot delete fee category while structures or invoices reference it.');
        }

        $category->delete();
        $auditLogger->record('fees.category_deleted', $category);

        return redirect()->route('fees.categories')->with('success', 'Fee category deleted.');
    }

    public function structures(Request $request)
    {
        $academicYears = AcademicYear::where('status', AppHelper::ACTIVE)->orderBy('id', 'desc')->pluck('title', 'id');
        $classes = IClass::where('status', AppHelper::ACTIVE)->orderBy('order')->pluck('name', 'id');
        $categories = FeeCategory::where('status', AppHelper::ACTIVE)->orderBy('name')->pluck('name', 'id');
        $frequencies = self::FREQUENCIES;

        $selectedYear = (int) $request->query('academic_year_id', AppHelper::getAcademicYear());
        $selectedClass = (int) $request->query('class_id', 0);

        $structures = FeeStructure::with(['academicYear', 'classInfo', 'category'])
            ->when($selectedYear, function ($q) use ($selectedYear) {
                $q->where('academic_year_id', $selectedYear);
            })
            ->when($selectedClass, function ($q) use ($selectedClass) {
                $q->where('class_id', $selectedClass);
            })
            ->orderBy('class_id')
            ->orderBy('id', 'desc')
            ->get();

        return view('backend.fees.structures', compact(
            'structures',
            'academicYears',
            'classes',
            'categories',
            'frequencies',
            'selectedYear',
            'selectedClass'
        ));
    }

    public function storeStructure(Request $request, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'academic_year_id' => 'required|integer|exists:academic_years,id',
            'class_id' => 'required|integer|exists:i_classes,id',
            'fee_category_id' => 'required|integer|exists:fee_categories,id',
            'amount' => 'required|numeric|min:0.01|max:9999999',
            'frequency' => 'required|in:ONE_TIME,MONTHLY,SEMESTER,ANNUAL',
            'due_date' => 'nullable|date',
            'description' => 'nullable|string|max:500',
        ]);

        $structure = FeeStructure::create([
            'academic_year_id' => $data['academic_year_id'],
            'class_id' => $data['class_id'],
            'fee_category_id' => $data['fee_category_id'],
            'amount' => $data['amount'],
            'frequency' => $data['frequency'],
            'due_date' => $data['due_date'] ?? null,
            'description' => $data['description'] ?? null,
            'status' => AppHelper::ACTIVE,
        ]);

        $auditLogger->record('fees.structure_created', $structure);

        return redirect()->route('fees.structures')->with('success', 'Fee structure saved (ETB).');
    }

    public function destroyStructure($id, AuditLogger $auditLogger)
    {
        $structure = FeeStructure::findOrFail($id);
        $structure->delete();
        $auditLogger->record('fees.structure_deleted', $structure);

        return redirect()->route('fees.structures')->with('success', 'Fee structure deleted.');
    }

    public function invoices(Request $request)
    {
        $academicYears = AcademicYear::where('status', AppHelper::ACTIVE)->orderBy('id', 'desc')->pluck('title', 'id');
        $classes = IClass::where('status', AppHelper::ACTIVE)->orderBy('order')->pluck('name', 'id');
        $structures = FeeStructure::with(['category', 'classInfo', 'academicYear'])
            ->where('status', AppHelper::ACTIVE)
            ->orderBy('id', 'desc')
            ->get();
        $categories = FeeCategory::where('status', AppHelper::ACTIVE)->orderBy('name')->pluck('name', 'id');

        $selectedYear = (int) $request->query('academic_year_id', AppHelper::getAcademicYear());
        $selectedClass = (int) $request->query('class_id', 0);
        $selectedStatus = $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        $invoices = StudentFeeInvoice::with(['student', 'registration', 'classInfo', 'academicYear', 'category'])
            ->when($selectedYear, function ($q) use ($selectedYear) {
                $q->where('academic_year_id', $selectedYear);
            })
            ->when($selectedClass, function ($q) use ($selectedClass) {
                $q->where('class_id', $selectedClass);
            })
            ->when($selectedStatus !== '', function ($q) use ($selectedStatus) {
                $q->where('status', $selectedStatus);
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('invoice_no', 'like', '%'.$search.'%')
                        ->orWhere('title', 'like', '%'.$search.'%')
                        ->orWhereHas('student', function ($sq) use ($search) {
                            $sq->where('name', 'like', '%'.$search.'%');
                        })
                        ->orWhereHas('registration', function ($rq) use ($search) {
                            $rq->where('regi_no', 'like', '%'.$search.'%');
                        });
                });
            })
            ->orderBy('id', 'desc')
            ->paginate(25);

        $registrations = Registration::with(['student', 'class', 'section'])
            ->where('status', AppHelper::ACTIVE)
            ->when($selectedYear, function ($q) use ($selectedYear) {
                $q->where('academic_year_id', $selectedYear);
            })
            ->orderBy('id', 'desc')
            ->limit(250)
            ->get();

        return view('backend.fees.invoices', compact(
            'invoices',
            'academicYears',
            'classes',
            'structures',
            'categories',
            'registrations',
            'selectedYear',
            'selectedClass',
            'selectedStatus',
            'search'
        ));
    }

    public function generateBulk(Request $request, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'fee_structure_id' => 'required|integer|exists:fee_structures,id',
            'title' => 'required|string|max:180',
            'discount_amount' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
        ]);

        $structure = FeeStructure::findOrFail($data['fee_structure_id']);
        $discount = min((float) ($data['discount_amount'] ?? 0), (float) $structure->amount);
        $net = round((float) $structure->amount - $discount, 2);

        $registrations = Registration::where('academic_year_id', $structure->academic_year_id)
            ->where('class_id', $structure->class_id)
            ->where('status', AppHelper::ACTIVE)
            ->get();

        if ($registrations->isEmpty()) {
            return redirect()->route('fees.invoices')
                ->with('warning', 'No active student registrations matched that academic year and grade.');
        }

        $createdInvoices = [];
        DB::transaction(function () use ($registrations, $structure, $data, $discount, $net, &$createdInvoices) {
            foreach ($registrations as $registration) {
                $exists = StudentFeeInvoice::where('registration_id', $registration->id)
                    ->where('title', $data['title'])
                    ->exists();
                if ($exists) {
                    continue;
                }

                $createdInvoices[] = StudentFeeInvoice::create([
                    'invoice_no' => $this->nextInvoiceNo(),
                    'registration_id' => $registration->id,
                    'student_id' => $registration->student_id,
                    'academic_year_id' => $registration->academic_year_id,
                    'class_id' => $registration->class_id,
                    'fee_category_id' => $structure->fee_category_id,
                    'title' => $data['title'],
                    'subtotal' => $structure->amount,
                    'discount_amount' => $discount,
                    'net_amount' => $net,
                    'paid_amount' => 0,
                    'status' => $net <= 0 ? 'WAIVED' : 'UNPAID',
                    'due_date' => $data['due_date'] ?? $structure->due_date,
                ]);
            }
        });
        $created = count($createdInvoices);

        $realtime = app(RealtimeNotificationService::class);
        foreach ($createdInvoices as $invoice) {
            $realtime->notifyStudentAndParents(
                (int) $invoice->student_id,
                'info',
                "New Fee Invoice {$invoice->invoice_no}: ETB {$invoice->net_amount} ({$invoice->title})."
            );
        }

        $auditLogger->record('fees.bulk_invoices_generated', $structure, ['created_count' => $created]);

        return redirect()->route('fees.invoices')
            ->with('success', "Generated {$created} student fee invoice(s) in ETB.");
    }

    public function createInvoice(Request $request, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'registration_id' => 'required|integer|exists:registrations,id',
            'fee_category_id' => 'nullable|integer|exists:fee_categories,id',
            'title' => 'required|string|max:180',
            'subtotal' => 'required|numeric|min:0.01|max:9999999',
            'discount_amount' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $registration = Registration::findOrFail($data['registration_id']);
        $subtotal = round((float) $data['subtotal'], 2);
        $discount = min(round((float) ($data['discount_amount'] ?? 0), 2), $subtotal);
        $net = round($subtotal - $discount, 2);

        $invoice = StudentFeeInvoice::create([
            'invoice_no' => $this->nextInvoiceNo(),
            'registration_id' => $registration->id,
            'student_id' => $registration->student_id,
            'academic_year_id' => $registration->academic_year_id,
            'class_id' => $registration->class_id,
            'fee_category_id' => $data['fee_category_id'] ?? null,
            'title' => $data['title'],
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'net_amount' => $net,
            'paid_amount' => 0,
            'status' => $net <= 0 ? 'WAIVED' : 'UNPAID',
            'due_date' => $data['due_date'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        $auditLogger->record('fees.invoice_created', $invoice);
        app(RealtimeNotificationService::class)->notifyStudentAndParents(
            (int) $invoice->student_id,
            'info',
            "New Fee Invoice {$invoice->invoice_no}: ETB {$invoice->net_amount} ({$invoice->title})."
        );

        return redirect()->route('fees.invoice_show', $invoice->id)
            ->with('success', 'Fee invoice created.');
    }

    public function showInvoice($id)
    {
        $invoice = StudentFeeInvoice::with(['student', 'registration', 'classInfo', 'academicYear', 'category', 'payments.receiver'])
            ->findOrFail($id);
        $paymentMethods = self::PAYMENT_METHODS;

        return view('backend.fees.show', compact('invoice', 'paymentMethods'));
    }

    public function collectPayment(Request $request, $id, AuditLogger $auditLogger, SmsNotificationService $smsService)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:9999999',
            'payment_method' => 'required|in:CASH,CBE_TRANSFER,TELEBIRR,BANK_DEPOSIT,OTHER',
            'reference_no' => 'nullable|string|max:100',
            'paid_at' => 'required|date',
            'notes' => 'nullable|string|max:500',
            'send_sms' => 'nullable|boolean',
        ]);

        $payment = DB::transaction(function () use ($id, $data) {
            $invoice = StudentFeeInvoice::lockForUpdate()->findOrFail($id);
            $balance = max(0, round((float) $invoice->net_amount - (float) $invoice->paid_amount, 2));
            $amount = round((float) $data['amount'], 2);

            if ($amount > $balance) {
                abort(422, 'Payment amount exceeds remaining invoice balance.');
            }

            $payment = StudentFeePayment::create([
                'invoice_id' => $invoice->id,
                'receipt_no' => $this->nextReceiptNo(),
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'reference_no' => $data['reference_no'] ?? null,
                'paid_at' => $data['paid_at'],
                'received_by' => auth()->id(),
                'notes' => $data['notes'] ?? null,
            ]);

            $newPaid = round((float) $invoice->paid_amount + $amount, 2);
            $invoice->paid_amount = $newPaid;
            $invoice->status = $newPaid >= (float) $invoice->net_amount ? 'PAID' : 'PARTIAL';
            $invoice->save();

            return $payment;
        });

        $auditLogger->record('fees.payment_collected', $payment, [
            'invoice_id' => $id,
            'amount' => $payment->amount,
            'method' => $payment->payment_method,
        ]);

        $invoice = $payment->invoice()->with('student')->first();
        if ($invoice) {
            app(RealtimeNotificationService::class)->notifyStudentAndParents(
                (int) $invoice->student_id,
                'success',
                "Payment received: ETB {$payment->amount} for {$invoice->title} (Receipt {$payment->receipt_no})."
            );
        }

        if ($request->boolean('send_sms') && $smsService->isConfigured() && $invoice) {
            $phone = optional($invoice->student)->guardian_phone_no
                ?: optional($invoice->student)->father_phone_no
                ?: optional($invoice->student)->mother_phone_no
                ?: optional($invoice->student)->phone_no;
            $smsService->send(
                $phone,
                "Payment received: ETB {$payment->amount} for {$invoice->title} (Receipt {$payment->receipt_no})."
            );
        }

        return redirect()->route('fees.invoice_show', $id)
            ->with('success', "Payment recorded. Receipt #{$payment->receipt_no} issued.");
    }

    public function receipt($paymentId)
    {
        $payment = StudentFeePayment::with(['invoice.student', 'invoice.registration', 'invoice.classInfo', 'invoice.academicYear', 'receiver'])
            ->findOrFail($paymentId);

        return view('backend.fees.receipt', compact('payment'));
    }

    public function reports(Request $request)
    {
        $academicYears = AcademicYear::orderBy('id', 'desc')->pluck('title', 'id');
        $classes = IClass::where('status', AppHelper::ACTIVE)->orderBy('order')->pluck('name', 'id');

        $selectedYear = (int) $request->query('academic_year_id', AppHelper::getAcademicYear());
        $selectedClass = (int) $request->query('class_id', 0);

        $invoices = StudentFeeInvoice::with(['student', 'registration', 'classInfo'])
            ->when($selectedYear, function ($q) use ($selectedYear) {
                $q->where('academic_year_id', $selectedYear);
            })
            ->when($selectedClass, function ($q) use ($selectedClass) {
                $q->where('class_id', $selectedClass);
            })
            ->get();

        $summary = [
            'billed' => round((float) $invoices->sum('net_amount'), 2),
            'collected' => round((float) $invoices->sum('paid_amount'), 2),
            'outstanding' => round((float) $invoices->sum(function ($inv) {
                return max(0, (float) $inv->net_amount - (float) $inv->paid_amount);
            }), 2),
            'defaulters_count' => $invoices->whereIn('status', ['UNPAID', 'PARTIAL'])->count(),
        ];

        $defaulters = $invoices->whereIn('status', ['UNPAID', 'PARTIAL'])->values();

        return view('backend.fees.reports', compact(
            'academicYears',
            'classes',
            'selectedYear',
            'selectedClass',
            'summary',
            'defaulters'
        ));
    }

    private function nextInvoiceNo(): string
    {
        return 'INV-'.now()->format('Ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
    }

    private function nextReceiptNo(): string
    {
        return 'RCP-'.now()->format('Ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
    }
}

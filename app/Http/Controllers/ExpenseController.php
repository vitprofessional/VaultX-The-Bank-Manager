<?php

namespace App\Http\Controllers;

use App\Models\BankEmployee;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Support\AuditLogger;
use App\Support\CurrentEmployee;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/** দৈনিক খরচের আলাদা খাতা — দিনের ক্যাশ ও রিপোর্টে এর প্রভাব নেই। */
class ExpenseController extends Controller
{
    private function ready(): bool
    {
        return Schema::hasTable('expenses') && Schema::hasTable('expense_categories');
    }

    private function notReady()
    {
        return redirect()->route('home')->with('error', 'খরচের টেবিল নেই। আগে php artisan migrate চালান।');
    }

    private function filtered(Request $request)
    {
        $from = $request->filled('from') ? Carbon::parse($request->from) : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to) : now();
        $q = trim((string) $request->q);

        $query = Expense::query()->with(['category', 'creator'])
            ->whereDate('expense_date', '>=', $from->toDateString())
            ->whereDate('expense_date', '<=', $to->toDateString())
            ->when($request->filled('category'), fn ($x) => $x->where('category_id', (int) $request->category))
            ->when(in_array($request->method_filter, array_keys(Expense::METHODS), true), fn ($x) => $x->where('payment_method', $request->method_filter))
            ->when($q !== '', function ($x) use ($q) {
                $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
                $x->where(fn ($w) => $w->where('payee', 'like', $like)->orWhere('voucher_no', 'like', $like)->orWhere('note', 'like', $like));
            });

        return [$query, $from, $to];
    }

    public function index(Request $request)
    {
        if (!$this->ready()) {
            return $this->notReady();
        }
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'category' => ['nullable', 'integer'], 'method_filter' => ['nullable', 'string', 'max:20'], 'q' => ['nullable', 'string', 'max:100']]);

        [$query, $from, $to] = $this->filtered($request);
        $list = (clone $query)->orderByDesc('expense_date')->orderByDesc('id')->get();

        $monthStart = now()->startOfMonth()->toDateString();
        $month = Expense::whereDate('expense_date', '>=', $monthStart)->whereDate('expense_date', '<=', now()->toDateString())->get(['category_id', 'amount']);
        $byCat = $month->groupBy('category_id')->map(fn ($g) => (float) $g->sum('amount'))->sortDesc();
        $cats = ExpenseCategory::orderBy('sort')->get()->keyBy('id');

        return view('adminPanel.expense.index', [
            'list' => $list,
            'from' => $from,
            'to' => $to,
            'categories' => $cats->where('is_active', true),
            'allCategories' => $cats,
            'todayTotal' => (float) Expense::whereDate('expense_date', now()->toDateString())->sum('amount'),
            'todayCount' => Expense::whereDate('expense_date', now()->toDateString())->count(),
            'monthTotal' => (float) $month->sum('amount'),
            'monthCount' => $month->count(),
            'byCat' => $byCat->take(5),
            'topCat' => $byCat->keys()->first() ? ($cats[$byCat->keys()->first()]->name ?? null) : null,
            'topAmount' => (float) ($byCat->first() ?? 0),
            'days' => max(1, now()->day),
            'canDelete' => true,
        ]);
    }

    public function create()
    {
        if (!$this->ready()) {
            return $this->notReady();
        }

        return view('adminPanel.expense.form', $this->formData(null));
    }

    public function edit($id)
    {
        if (!$this->ready()) {
            return $this->notReady();
        }
        $expense = Expense::findOrFail($id);

        return view('adminPanel.expense.form', $this->formData($expense));
    }

    private function formData(?Expense $expense): array
    {
        $cats = ExpenseCategory::orderBy('sort')->get();

        return [
            'expense' => $expense,
            'categories' => $cats->filter(fn ($c) => $c->is_active || ($expense && (int) $expense->category_id === (int) $c->id))->values(),
            'todayTotal' => (float) Expense::whereDate('expense_date', now()->toDateString())->sum('amount'),
        ];
    }

    public function save(Request $request)
    {
        if (!$this->ready()) {
            return $this->notReady();
        }

        $data = $request->validate([
            'expense_id' => ['nullable', 'integer'],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')],
            'payee' => ['nullable', 'string', 'max:255'],
            'voucher_no' => ['nullable', 'string', 'max:60'],
            'payment_method' => ['required', Rule::in(array_keys(Expense::METHODS))],
            'note' => ['nullable', 'string', 'max:1000'],
            'receipt' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'expense_date.before_or_equal' => 'ভবিষ্যতের তারিখে খরচ লেখা যাবে না।',
            'amount.gt' => 'পরিমাণ শূন্যের বেশি হতে হবে।',
            'category_id.required' => 'একটি খাত বেছে নিন।',
            'receipt.max' => 'রসিদের ছবি সর্বোচ্চ ৩ MB হতে পারবে।',
            'receipt.image' => 'রসিদ হিসেবে JPG, PNG বা WEBP ছবি দিন।',
        ]);

        $category = ExpenseCategory::find($data['category_id']);
        $isUpdate = !empty($data['expense_id']);
        $expense = $isUpdate ? Expense::findOrFail($data['expense_id']) : new Expense();
        if (!$isUpdate && !$category->is_active) {
            return back()->withInput()->with('error', 'এই খাত বন্ধ আছে।');
        }

        $old = $isUpdate ? $expense->toArray() : null;
        $expense->fill([
            'expense_date' => $data['expense_date'],
            'amount' => $data['amount'],
            'category_id' => $data['category_id'],
            'payee' => $data['payee'] ?? null,
            'voucher_no' => $data['voucher_no'] ?? null,
            'payment_method' => $data['payment_method'],
            'note' => $data['note'] ?? null,
        ]);
        if ($isUpdate) {
            $expense->updated_by = CurrentEmployee::id();
        } else {
            $expense->created_by = CurrentEmployee::id();
        }
        if ($request->hasFile('receipt')) {
            $expense->receipt_path = $this->storeReceipt($request->file('receipt'), $expense->receipt_path);
        } elseif ($request->boolean('remove_receipt') && $expense->receipt_path) {
            $this->deleteReceipt($expense->receipt_path);
            $expense->receipt_path = null;
        }
        $expense->save();

        AuditLogger::log($isUpdate ? 'expense.update' : 'expense.create', $expense, $old, $expense->toArray(), $category->name . ' · ৳ ' . $expense->amount);

        if (!$isUpdate && $request->input('then') === 'again') {
            return redirect()->route('expenseCreate')->with('success', 'খরচ সংরক্ষণ হয়েছে। আরেকটি লিখুন।');
        }

        return redirect()->route('expenseList')->with('success', $isUpdate ? 'খরচ সংশোধন করা হয়েছে।' : 'খরচ সংরক্ষণ করা হয়েছে।');
    }

    public function destroy(Request $request, $id)
    {
        if (!$this->ready()) {
            return $this->notReady();
        }
        $expense = Expense::findOrFail($id);
        $old = $expense->toArray();
        $expense->delete();
        AuditLogger::log('expense.delete', $expense, $old, null, 'খরচ বাতিল: ' . ($expense->category->name ?? '') . ' · ৳ ' . $old['amount']);

        return back()->with('success', 'খরচটি বাতিল করা হয়েছে। অডিট লগে রেকর্ড থাকবে।');
    }

    public function categories()
    {
        if (!$this->ready()) {
            return $this->notReady();
        }
        $monthStart = now()->startOfMonth()->toDateString();

        return view('adminPanel.expense.categories', [
            'categories' => ExpenseCategory::orderBy('sort')->get(),
            'usage' => Expense::whereDate('expense_date', '>=', $monthStart)->get(['category_id'])->groupBy('category_id')->map->count(),
        ]);
    }

    public function saveCategory(Request $request)
    {
        $request->validate(['name' => ['required', 'string', 'max:80']], ['name.required' => 'খাতের নাম লিখুন।']);
        $name = trim($request->name);

        if ($request->filled('category_id')) {
            $cat = ExpenseCategory::findOrFail($request->category_id);
            if (ExpenseCategory::where('name', $name)->where('id', '!=', $cat->id)->exists()) {
                return back()->with('error', 'এই নামে খাত আগেই আছে।');
            }
            $old = $cat->toArray();
            $cat->name = $name;
            $cat->save();
            AuditLogger::log('expense_category.update', $cat, $old, $cat->toArray());

            return back()->with('success', 'খাতের নাম বদলানো হয়েছে।');
        }

        if (ExpenseCategory::where('name', $name)->exists()) {
            return back()->with('error', 'এই নামে খাত আগেই আছে।');
        }
        $cat = ExpenseCategory::create(['name' => $name, 'sort' => (int) ExpenseCategory::max('sort') + 1]);
        AuditLogger::log('expense_category.create', $cat, null, $cat->toArray());

        return back()->with('success', 'নতুন খাত যোগ হয়েছে।');
    }

    public function toggleCategory($id)
    {
        $cat = ExpenseCategory::findOrFail($id);
        if ($cat->is_system) {
            return back()->with('error', 'এটি স্থায়ী খাত, বন্ধ করা যায় না।');
        }
        $cat->is_active = !$cat->is_active;
        $cat->save();
        AuditLogger::log($cat->is_active ? 'expense_category.activate' : 'expense_category.deactivate', $cat);

        return back()->with('success', $cat->is_active ? 'খাত আবার চালু হয়েছে।' : 'খাত বন্ধ করা হয়েছে — পুরোনো খরচ ও রিপোর্টে থাকবে।');
    }

    public function report(Request $request)
    {
        if (!$this->ready()) {
            return $this->notReady();
        }
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $start = $request->filled('month') ? Carbon::createFromFormat('Y-m-d', $request->month . '-01')->startOfDay() : now()->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $upto = $end->isFuture() ? now() : $end;

        $rows = Expense::with('category')->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])->get();
        $total = (float) $rows->sum('amount');
        $prevRows = Expense::whereBetween('expense_date', [$start->copy()->subMonth()->startOfMonth()->toDateString(), $start->copy()->subMonth()->endOfMonth()->toDateString()])->sum('amount');

        $byCat = $rows->groupBy('category_id')->map(fn ($g) => ['name' => $g->first()->category->name ?? '—', 'count' => $g->count(), 'sum' => (float) $g->sum('amount')])->sortByDesc('sum')->values();
        $byDay = $rows->groupBy(fn ($r) => $r->expense_date->day)->map(fn ($g) => (float) $g->sum('amount'));
        $byMethod = $rows->groupBy('payment_method')->map(fn ($g) => ['count' => $g->count(), 'sum' => (float) $g->sum('amount')]);

        return view('adminPanel.expense.report', [
            'start' => $start, 'upto' => $upto, 'total' => $total, 'count' => $rows->count(),
            'prev' => (float) $prevRows, 'byCat' => $byCat, 'byDay' => $byDay, 'byMethod' => $byMethod,
            'withReceipt' => $rows->whereNotNull('receipt_path')->count(),
            'writers' => $rows->pluck('created_by')->unique()->count(),
        ]);
    }

    public function csv(Request $request)
    {
        if (!$this->ready()) {
            return $this->notReady();
        }
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'category' => ['nullable', 'integer'], 'method_filter' => ['nullable', 'string', 'max:20'], 'q' => ['nullable', 'string', 'max:100']]);
        [$query] = $this->filtered($request);
        $rows = $query->orderBy('expense_date')->orderBy('id')->limit(5000)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['তারিখ', 'খাত', 'প্রাপক', 'ভাউচার', 'পদ্ধতি', 'পরিমাণ', 'বিবরণ', 'লিখেছেন']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->expense_date->format('Y-m-d'), $r->category->name ?? '', $this->safe($r->payee), $this->safe($r->voucher_no), Expense::METHODS[$r->payment_method] ?? '', $r->amount, $this->safe($r->note), $r->creator->name ?? '']);
            }
            fclose($out);
        }, 'expenses-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safe(?string $v): string
    {
        $v = (string) $v;

        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    }

    private function storeReceipt(UploadedFile $file, ?string $old = null): string
    {
        $dir = public_path('upload/expenses');
        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $name = 'expense_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $file->move($dir, $name);
        if ($old) {
            $this->deleteReceipt($old);
        }

        return 'upload/expenses/' . $name;
    }

    private function deleteReceipt(string $path): void
    {
        if (str_starts_with($path, 'upload/expenses/') && File::exists(public_path($path))) {
            File::delete(public_path($path));
        }
    }
}

<?php

namespace App\Services;

use App\Models\FinanceAccountingAccount;
use App\Models\FinanceAccountingBook;
use App\Models\FinanceAccountingJournal;
use App\Models\FinanceAccountingJournalLine;
use App\Models\FinanceAccountingPeriod;
use App\Models\FinanceAccountingSourceEvent;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FinanceAccountingService
{
    public function __construct(private readonly FinanceMoney $money) {}

    public function createBook(array $data, int $userId): FinanceAccountingBook
    {
        return DB::transaction(function () use ($data, $userId): FinanceAccountingBook {
            $book = FinanceAccountingBook::create([
                'reference' => $data['reference'] ?? 'BOOK-'.strtoupper(str()->random(8)),
                'name' => $data['name'],
                'legal_entity' => $data['legal_entity'] ?? null,
                'functional_currency' => strtoupper($data['functional_currency']),
                'reporting_currency' => isset($data['reporting_currency']) ? strtoupper($data['reporting_currency']) : null,
                'framework' => $data['framework'] ?? 'management_reporting',
                'timezone' => $data['timezone'] ?? config('app.timezone', 'UTC'),
                'fiscal_year_start_month' => (int) ($data['fiscal_year_start_month'] ?? 1),
                'status' => 'active',
            ]);

            $this->createPeriods($book, (int) ($data['fiscal_year'] ?? now()->year));
            if (($data['starter_template'] ?? false) === true) {
                $this->seedStarterAccounts($book);
            }

            return $book->load(['periods', 'accounts']);
        });
    }

    public function createAccount(FinanceAccountingBook $book, array $data): FinanceAccountingAccount
    {
        if ($book->status !== 'active') {
            throw ValidationException::withMessages(['book_id' => 'Only active accounting books can receive accounts.']);
        }

        $class = $data['account_class'];
        $normalBalance = $data['normal_balance'] ?? (in_array($class, ['asset', 'expense'], true) ? 'debit' : 'credit');
        if (! empty($data['parent_id']) && ! FinanceAccountingAccount::where('book_id', $book->id)->whereKey($data['parent_id'])->exists()) {
            throw ValidationException::withMessages(['parent_id' => 'The parent account must belong to the selected accounting book.']);
        }

        return FinanceAccountingAccount::create([
            'book_id' => $book->id,
            'code' => $data['code'],
            'name' => $data['name'],
            'account_class' => $class,
            'account_group' => $data['account_group'] ?? null,
            'parent_id' => $data['parent_id'] ?? null,
            'normal_balance' => $normalBalance,
            'posting_allowed' => $data['posting_allowed'] ?? true,
            'control_account' => $data['control_account'] ?? false,
            'statement_section' => $data['statement_section'] ?? null,
            'currency' => isset($data['currency']) ? strtoupper($data['currency']) : null,
            'status' => 'active',
            'effective_from' => $data['effective_from'] ?? null,
        ]);
    }

    public function createDraftJournal(FinanceAccountingBook $book, array $data, int $userId): FinanceAccountingJournal
    {
        if ($book->status !== 'active') {
            throw ValidationException::withMessages(['book_id' => 'Only active accounting books can receive journals.']);
        }

        if (! empty($data['idempotency_key'])) {
            $existing = FinanceAccountingJournal::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing->load(['lines.account', 'period']);
            }
        }

        $entryDate = Carbon::parse($data['entry_date'])->toDateString();
        $period = $book->periods()->whereDate('period_start', '<=', $entryDate)->whereDate('period_end', '>=', $entryDate)->first();
        if (! $period) {
            throw ValidationException::withMessages(['entry_date' => 'The entry date is outside the accounting calendar.']);
        }

        $currency = strtoupper($data['currency']);
        $this->validateLinesBelongToBook($book, $data['lines'] ?? [], $currency);

        return DB::transaction(function () use ($book, $data, $userId, $period, $entryDate, $currency): FinanceAccountingJournal {
            $journal = FinanceAccountingJournal::create([
                'book_id' => $book->id,
                'period_id' => $period->id,
                'journal_type' => $data['journal_type'] ?? 'manual',
                'status' => 'draft',
                'entry_date' => $entryDate,
                'currency' => $currency,
                'description' => $data['description'] ?? null,
                'source_type' => $data['source_type'] ?? null,
                'source_id' => $data['source_id'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'created_by' => $userId,
            ]);

            foreach ($data['lines'] as $line) {
                $journal->lines()->create([
                    'account_id' => $line['account_id'],
                    'description' => $line['description'] ?? null,
                    'debit' => $this->money->normalize($line['debit'] ?? '0'),
                    'credit' => $this->money->normalize($line['credit'] ?? '0'),
                    'currency' => strtoupper($line['currency'] ?? $currency),
                    'exchange_rate' => $line['exchange_rate'] ?? null,
                    'base_debit' => $line['base_debit'] ?? null,
                    'base_credit' => $line['base_credit'] ?? null,
                    'project_id' => $line['project_id'] ?? null,
                    'client_id' => $line['client_id'] ?? null,
                    'cost_center' => $line['cost_center'] ?? null,
                ]);
            }

            return $journal->load(['lines.account', 'period']);
        });
    }

    public function submit(FinanceAccountingJournal $journal, int $userId): FinanceAccountingJournal
    {
        $this->ensureStatus($journal, 'draft');
        $this->ensureBalanced($journal);
        $this->ensurePeriodOpen($journal);
        $journal->update(['status' => 'submitted', 'submitted_by' => $userId, 'submitted_at' => now()]);

        return $journal->fresh(['lines.account', 'period']);
    }

    public function approve(FinanceAccountingJournal $journal, int $userId): FinanceAccountingJournal
    {
        $this->ensureStatus($journal, 'submitted');
        $this->ensurePeriodOpen($journal);
        $journal->update(['status' => 'approved', 'approved_by' => $userId, 'approved_at' => now()]);

        return $journal->fresh(['lines.account', 'period']);
    }

    public function post(FinanceAccountingJournal $journal, int $userId): FinanceAccountingJournal
    {
        $this->ensureStatus($journal, 'approved');
        $this->ensureBalanced($journal);
        $this->ensurePeriodOpen($journal);

        $journal->update([
            'status' => 'posted',
            'journal_number' => $journal->journal_number ?: 'JNL-'.$journal->entry_date->format('Y').'-'.str_pad((string) $journal->id, 6, '0', STR_PAD_LEFT),
            'posted_by' => $userId,
            'posted_at' => now(),
        ]);

        return $journal->fresh(['lines.account', 'period']);
    }

    public function trialBalance(array $filters): array
    {
        $lines = $this->postedLines($filters)->get();
        $rows = [];
        $totals = ['debit' => '0.00', 'credit' => '0.00'];
        $totalsByCurrency = [];
        foreach ($lines->groupBy(fn (FinanceAccountingJournalLine $line) => $line->account_id.'|'.$line->currency) as $group) {
            $line = $group->first();
            $debit = '0';
            $credit = '0';
            foreach ($group as $item) {
                $debit = $this->money->add($debit, (string) $item->debit);
                $credit = $this->money->add($credit, (string) $item->credit);
            }
            $totals['debit'] = $this->money->add($totals['debit'], $debit);
            $totals['credit'] = $this->money->add($totals['credit'], $credit);
            $totalsByCurrency[$line->currency] ??= ['debit' => '0.00', 'credit' => '0.00'];
            $totalsByCurrency[$line->currency]['debit'] = $this->money->add($totalsByCurrency[$line->currency]['debit'], $debit);
            $totalsByCurrency[$line->currency]['credit'] = $this->money->add($totalsByCurrency[$line->currency]['credit'], $credit);
            $rows[] = ['account_id' => $line->account_id, 'code' => $line->account->code, 'name' => $line->account->name, 'account_class' => $line->account->account_class, 'currency' => $line->currency, 'debit' => $debit, 'credit' => $credit, 'balance' => $this->money->subtract($debit, $credit)];
        }

        foreach ($totalsByCurrency as $code => $currencyTotals) $totalsByCurrency[$code]['difference'] = $this->money->subtract($currencyTotals['debit'], $currencyTotals['credit']);
        $reportTotals = count($totalsByCurrency) <= 1 ? $totals + ['difference' => $this->money->subtract($totals['debit'], $totals['credit'])] : ['by_currency' => $totalsByCurrency, 'debit' => null, 'credit' => null, 'difference' => null];
        return ['rows' => $rows, 'totals' => $reportTotals, 'filters' => $this->reportFilters($filters), 'currency_warning' => count($totalsByCurrency) > 1 ? 'Currencies are kept separate; select a currency before interpreting statement totals.' : null];
    }

    public function profitAndLoss(array $filters): array
    {
        $lines = $this->postedLines($filters)->get()->filter(fn (FinanceAccountingJournalLine $line) => in_array($line->account->account_class, ['revenue', 'expense'], true));
        $rows = [];
        foreach ($lines->groupBy(fn (FinanceAccountingJournalLine $line) => $line->account_id.'|'.$line->currency) as $group) {
            $line = $group->first();
            $amount = '0';
            foreach ($group as $item) {
                $amount = $this->money->add($amount, $line->account->account_class === 'revenue' ? $this->money->subtract((string) $item->credit, (string) $item->debit) : $this->money->subtract((string) $item->debit, (string) $item->credit));
            }
            $rows[] = ['account_id' => $line->account_id, 'code' => $line->account->code, 'name' => $line->account->name, 'account_class' => $line->account->account_class, 'currency' => $line->currency, 'amount' => $amount];
        }

        $revenue = '0.00';
        $expenses = '0.00';
        $totalsByCurrency = [];
        foreach ($rows as $row) {
            $totalsByCurrency[$row['currency']] ??= ['revenue' => '0.00', 'expenses' => '0.00'];
            if ($row['account_class'] === 'revenue') {
                $revenue = $this->money->add($revenue, $row['amount']);
                $totalsByCurrency[$row['currency']]['revenue'] = $this->money->add($totalsByCurrency[$row['currency']]['revenue'], $row['amount']);
            }
            if ($row['account_class'] === 'expense') {
                $expenses = $this->money->add($expenses, $row['amount']);
                $totalsByCurrency[$row['currency']]['expenses'] = $this->money->add($totalsByCurrency[$row['currency']]['expenses'], $row['amount']);
            }
        }
        foreach ($totalsByCurrency as $code => $currencyTotals) $totalsByCurrency[$code]['net_income'] = $this->money->subtract($currencyTotals['revenue'], $currencyTotals['expenses']);
        $reportTotals = count($totalsByCurrency) <= 1 ? ['revenue' => $revenue, 'expenses' => $expenses, 'net_income' => $this->money->subtract($revenue, $expenses)] : ['by_currency' => $totalsByCurrency, 'revenue' => null, 'expenses' => null, 'net_income' => null];

        return ['rows' => $rows, 'totals' => $reportTotals, 'filters' => $this->reportFilters($filters), 'currency_warning' => count($totalsByCurrency) > 1 ? 'Currencies are kept separate; select a currency before interpreting statement totals.' : null, 'boundary' => 'Amounts are posted journal activity only; source documents remain operational until an approved account mapping posts them.'];
    }

    public function balanceSheet(array $filters): array
    {
        $lines = $this->postedLines($filters)->get()->filter(fn (FinanceAccountingJournalLine $line) => in_array($line->account->account_class, ['asset', 'liability', 'equity'], true));
        $rows = [];
        $totals = ['asset' => '0.00', 'liability' => '0.00', 'equity' => '0.00'];
        $totalsByCurrency = [];
        foreach ($lines->groupBy(fn (FinanceAccountingJournalLine $line) => $line->account_id.'|'.$line->currency) as $group) {
            $line = $group->first();
            $debit = '0';
            $credit = '0';
            foreach ($group as $item) {
                $debit = $this->money->add($debit, (string) $item->debit);
                $credit = $this->money->add($credit, (string) $item->credit);
            }
            $amount = in_array($line->account->account_class, ['asset'], true) ? $this->money->subtract($debit, $credit) : $this->money->subtract($credit, $debit);
            $totals[$line->account->account_class] = $this->money->add($totals[$line->account->account_class], $amount);
            $totalsByCurrency[$line->currency] ??= ['asset' => '0.00', 'liability' => '0.00', 'equity' => '0.00'];
            $totalsByCurrency[$line->currency][$line->account->account_class] = $this->money->add($totalsByCurrency[$line->currency][$line->account->account_class], $amount);
            $rows[] = ['account_id' => $line->account_id, 'code' => $line->account->code, 'name' => $line->account->name, 'account_class' => $line->account->account_class, 'currency' => $line->currency, 'amount' => $amount];
        }
        foreach ($totalsByCurrency as $code => $currencyTotals) $totalsByCurrency[$code]['difference'] = $this->money->subtract($currencyTotals['asset'], $this->money->add($currencyTotals['liability'], $currencyTotals['equity']));
        $reportTotals = count($totalsByCurrency) <= 1 ? $totals + ['difference' => $this->money->subtract($totals['asset'], $this->money->add($totals['liability'], $totals['equity']))] : ['by_currency' => $totalsByCurrency, 'asset' => null, 'liability' => null, 'equity' => null, 'difference' => null];

        return ['rows' => $rows, 'totals' => $reportTotals, 'filters' => $this->reportFilters($filters), 'currency_warning' => count($totalsByCurrency) > 1 ? 'Currencies are kept separate; select a currency before interpreting statement totals.' : null, 'boundary' => 'Net income is shown in Profit & Loss and is not closed into retained earnings automatically.'];
    }

    public function overview(): array
    {
        $books = FinanceAccountingBook::withCount(['accounts', 'journals'])->with(['periods' => fn ($query) => $query->where('status', 'open')->orderBy('period_start')])->orderBy('name')->get();
        return [
            'books' => $books,
            'metrics' => [
                'books' => $books->count(),
                'open_periods' => $books->sum(fn (FinanceAccountingBook $book) => $book->periods->count()),
                'draft_journals' => FinanceAccountingJournal::where('status', 'draft')->count(),
                'awaiting_approval' => FinanceAccountingJournal::whereIn('status', ['submitted', 'approved'])->count(),
                'posted_journals' => FinanceAccountingJournal::where('status', 'posted')->count(),
                'pending_source_events' => FinanceAccountingSourceEvent::where('status', 'pending')->count(),
            ],
            'boundaries' => ['automatic_posting' => 'Invoice, payment, expense, procurement, tax, fixed asset, and bank mappings are not assumed. They require an approved policy and account mapping before source events can post.', 'opening_balances' => 'No opening balances are created by this foundation.'],
        ];
    }

    public function registerSourceEvent(array $data): FinanceAccountingSourceEvent
    {
        return FinanceAccountingSourceEvent::firstOrCreate([
            'book_id' => $data['book_id'],
            'source_type' => $data['source_type'],
            'source_id' => $data['source_id'],
            'event_type' => $data['event_type'],
        ], ['status' => 'pending', 'evidence' => $data['evidence'] ?? null]);
    }

    private function createPeriods(FinanceAccountingBook $book, int $year): void
    {
        $month = (int) $book->fiscal_year_start_month;
        $start = Carbon::create($year, $month, 1)->startOfDay();
        for ($index = 0; $index < 12; $index++) {
            $periodStart = $start->copy()->addMonths($index);
            $periodEnd = $periodStart->copy()->endOfMonth();
            $book->periods()->create(['name' => $periodStart->format('M Y'), 'period_start' => $periodStart->toDateString(), 'period_end' => $periodEnd->toDateString(), 'status' => 'open']);
        }
    }

    private function seedStarterAccounts(FinanceAccountingBook $book): void
    {
        $groups = [
            ['code' => '1000', 'name' => 'Assets', 'class' => 'asset', 'normal' => 'debit'],
            ['code' => '2000', 'name' => 'Liabilities', 'class' => 'liability', 'normal' => 'credit'],
            ['code' => '3000', 'name' => 'Equity', 'class' => 'equity', 'normal' => 'credit'],
            ['code' => '4000', 'name' => 'Revenue', 'class' => 'revenue', 'normal' => 'credit'],
            ['code' => '5000', 'name' => 'Cost of sales', 'class' => 'expense', 'normal' => 'debit'],
            ['code' => '6000', 'name' => 'Operating expenses', 'class' => 'expense', 'normal' => 'debit'],
        ];
        $parents = [];
        foreach ($groups as $group) {
            $parents[$group['code']] = $this->createAccount($book, ['code' => $group['code'], 'name' => $group['name'], 'account_class' => $group['class'], 'normal_balance' => $group['normal'], 'posting_allowed' => false]);
        }
        $children = [
            ['code' => '1100', 'name' => 'Operating bank', 'class' => 'asset', 'normal' => 'debit', 'parent' => '1000'],
            ['code' => '1200', 'name' => 'Accounts receivable', 'class' => 'asset', 'normal' => 'debit', 'parent' => '1000', 'control' => true],
            ['code' => '2100', 'name' => 'Accounts payable', 'class' => 'liability', 'normal' => 'credit', 'parent' => '2000', 'control' => true],
            ['code' => '3100', 'name' => 'Contributed capital', 'class' => 'equity', 'normal' => 'credit', 'parent' => '3000'],
            ['code' => '3200', 'name' => 'Retained earnings', 'class' => 'equity', 'normal' => 'credit', 'parent' => '3000'],
            ['code' => '4100', 'name' => 'Service revenue', 'class' => 'revenue', 'normal' => 'credit', 'parent' => '4000'],
            ['code' => '5100', 'name' => 'Direct service costs', 'class' => 'expense', 'normal' => 'debit', 'parent' => '5000'],
            ['code' => '6100', 'name' => 'General operating expense', 'class' => 'expense', 'normal' => 'debit', 'parent' => '6000'],
        ];
        foreach ($children as $child) {
            $this->createAccount($book, ['code' => $child['code'], 'name' => $child['name'], 'account_class' => $child['class'], 'normal_balance' => $child['normal'], 'parent_id' => $parents[$child['parent']]->id, 'control_account' => $child['control'] ?? false]);
        }
    }

    private function validateLinesBelongToBook(FinanceAccountingBook $book, array $lines, string $currency): void
    {
        if (count($lines) < 2) throw ValidationException::withMessages(['lines' => 'A journal needs at least two lines.']);
        $accounts = FinanceAccountingAccount::where('book_id', $book->id)->whereIn('id', collect($lines)->pluck('account_id'))->get()->keyBy('id');
        foreach ($lines as $index => $line) {
            $account = $accounts->get($line['account_id'] ?? 0);
            if (! $account || $account->status !== 'active' || ! $account->posting_allowed) throw ValidationException::withMessages(["lines.$index.account_id" => 'The selected account is not an active posting account in this book.']);
            $debit = $this->money->normalize($line['debit'] ?? '0');
            $credit = $this->money->normalize($line['credit'] ?? '0');
            if (($this->money->compare($debit, '0') > 0) === ($this->money->compare($credit, '0') > 0)) throw ValidationException::withMessages(["lines.$index" => 'Each line must contain either a debit or a credit amount.']);
            if (strtoupper($line['currency'] ?? $currency) !== $currency) throw ValidationException::withMessages(["lines.$index.currency" => 'All journal lines must use the journal currency in this foundation.']);
        }
    }

    private function ensureBalanced(FinanceAccountingJournal $journal): void
    {
        $journal->loadMissing('lines');
        $debit = '0';
        $credit = '0';
        foreach ($journal->lines as $line) {
            $debit = $this->money->add($debit, (string) $line->debit);
            $credit = $this->money->add($credit, (string) $line->credit);
        }
        if ($this->money->compare($debit, $credit) !== 0) throw ValidationException::withMessages(['lines' => "Journal is not balanced: debit {$debit}, credit {$credit}."]);
    }

    private function ensurePeriodOpen(FinanceAccountingJournal $journal): void
    {
        $journal->loadMissing('period');
        if (! $journal->period || $journal->period->status !== 'open') throw ValidationException::withMessages(['period_id' => 'The accounting period is closed.']);
    }

    private function ensureStatus(FinanceAccountingJournal $journal, string $expected): void
    {
        if ($journal->status !== $expected) throw ValidationException::withMessages(['status' => "Only {$expected} journals can take this action."]); 
    }

    private function postedLines(array $filters): Builder
    {
        $from = $filters['from'] ?? now()->startOfYear()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();
        return FinanceAccountingJournalLine::query()->with('account')->whereHas('journal', function (Builder $query) use ($filters, $from, $to): void {
            $query->where('status', 'posted')->whereBetween('entry_date', [$from, $to])->when(isset($filters['book_id']), fn (Builder $builder) => $builder->where('book_id', $filters['book_id']))->when(! empty($filters['currency']), fn (Builder $builder) => $builder->where('currency', strtoupper($filters['currency'])));
        });
    }

    private function reportFilters(array $filters): array
    {
        return ['book_id' => $filters['book_id'] ?? null, 'from' => $filters['from'] ?? now()->startOfYear()->toDateString(), 'to' => $filters['to'] ?? now()->toDateString(), 'currency' => isset($filters['currency']) ? strtoupper($filters['currency']) : null];
    }
}

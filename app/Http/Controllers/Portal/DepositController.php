<?php

namespace App\Http\Controllers\Portal;

use App\Enums\DepositMethod;
use App\Exceptions\ApiDomainException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\RedirectsWithPortalErrors;
use App\Http\Requests\Portal\StartDepositRequest;
use App\Http\Requests\Portal\StoreDepositRequest;
use App\Models\Deposit;
use App\Services\DepositService;
use App\States\Deposit\Confirmed;
use App\Support\DepositReceiptPdf;
use App\Support\DepositReference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DepositController extends Controller
{
    use RedirectsWithPortalErrors;

    public const DRAFT_SESSION_KEY = 'deposit_draft';

    private const INDEX_RECENT_LIMIT = 5;

    public function __construct(private DepositService $deposits) {}

    public function index(Request $request): Response
    {
        $member = $request->member();
        $member->refresh();

        $recent = $this->deposits
            ->listForMember($member, self::INDEX_RECENT_LIMIT)
            ->map(fn ($deposit) => $deposit->toApiArray())
            ->values()
            ->all();

        $totalCount = $member->deposits()->count();

        return Inertia::render('portal/deposits', [
            'walletBalance' => $member->balanceFloatNum,
            'deposits' => $recent,
            'totalCount' => $totalCount,
            'hasOpenDeposit' => $this->deposits->hasOpenDeposit($member),
            'allowConcurrentDeposits' => $this->deposits->allowsConcurrentDeposits($member),
        ]);
    }

    public function history(Request $request): Response
    {
        $member = $request->member();
        $member->refresh();

        $deposits = $this->deposits
            ->listForMember($member)
            ->map(fn ($deposit) => $deposit->toApiArray())
            ->values()
            ->all();

        return Inertia::render('portal/deposits-history', [
            'deposits' => $deposits,
            'walletBalance' => $member->balanceFloatNum,
        ]);
    }

    public function show(Request $request, Deposit $deposit): Response
    {
        try {
            $owned = $this->deposits->findForMember($request->member(), $deposit->id);
        } catch (ApiDomainException $exception) {
            throw new HttpException($exception->status, $exception->getMessage());
        }

        return Inertia::render('portal/deposits-receipt', [
            'deposit' => $owned->toApiArray(),
        ]);
    }

    public function receipt(Request $request, Deposit $deposit): SymfonyResponse
    {
        try {
            $owned = $this->deposits->findForMember($request->member(), $deposit->id);
        } catch (ApiDomainException $exception) {
            throw new HttpException($exception->status, $exception->getMessage());
        }

        $filename = DepositReceiptPdf::filename($owned);

        // Confirmed receipts are stored once; other statuses stream a fresh
        // render so the document never shows a stale status.
        if ($owned->status->equals(Confirmed::class)) {
            $path = DepositReceiptPdf::store($owned);

            return DepositReceiptPdf::disk()->download($path, $filename);
        }

        return DepositReceiptPdf::render($owned)->download($filename);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        $member = $request->member();

        try {
            $this->deposits->assertNoOpenDeposit($member);
        } catch (ApiDomainException $exception) {
            return redirect()
                ->route('portal.deposits')
                ->with('error', $exception->getMessage());
        }

        $methods = collect(DepositMethod::selectable())
            ->map(fn (DepositMethod $method) => $method->toPortalArray())
            ->values()
            ->all();

        return Inertia::render('portal/deposits-new', [
            'paymentMethods' => $methods,
            'quickAmounts' => config('deposits.quick_amounts', []),
            'prefillAmount' => $request->query('amount'),
            'walletBalance' => $member->balanceFloatNum,
        ]);
    }

    public function start(StartDepositRequest $request): RedirectResponse
    {
        try {
            $this->deposits->assertNoOpenDeposit($request->member());
        } catch (ApiDomainException $exception) {
            return $this->backWithDomainError($exception);
        }

        $request->session()->put(self::DRAFT_SESSION_KEY, [
            'method' => $request->string('method')->toString(),
            'amount' => (float) $request->validated('amount'),
            'reference' => DepositReference::generate(),
        ]);

        return redirect()->route('portal.deposits.payment');
    }

    public function payment(Request $request): Response|RedirectResponse
    {
        $draft = $this->draftFromSession($request);

        if ($draft === null) {
            return redirect()->route('portal.deposits.create');
        }

        $method = DepositMethod::from($draft['method']);

        return Inertia::render('portal/deposits-payment', [
            'amount' => $draft['amount'],
            'reference' => $draft['reference'],
            'paymentMethod' => $method->toPortalArray(),
        ]);
    }

    public function store(StoreDepositRequest $request): RedirectResponse
    {
        $draft = $this->draftFromSession($request);

        if ($draft === null) {
            return redirect()
                ->route('portal.deposits.create')
                ->withErrors(['portal' => 'Start a deposit by choosing a method and amount first.']);
        }

        try {
            $method = DepositMethod::from($draft['method']);

            $deposit = $this->deposits->submit(
                $request->member(),
                $method,
                (float) $draft['amount'],
                $request->file('proof'),
                $draft['reference'],
            );
        } catch (ApiDomainException $exception) {
            return $this->backWithDomainError($exception);
        }

        $request->session()->forget(self::DRAFT_SESSION_KEY);

        return redirect()
            ->route('portal.deposits.show', $deposit)
            ->with('success', 'Deposit submitted for review.');
    }

    /**
     * @return array{method: string, amount: float, reference: string}|null
     */
    private function draftFromSession(Request $request): ?array
    {
        $draft = $request->session()->get(self::DRAFT_SESSION_KEY);

        if (! is_array($draft)) {
            return null;
        }

        $method = $draft['method'] ?? null;
        $amount = $draft['amount'] ?? null;
        $reference = $draft['reference'] ?? null;

        if (! is_string($method) || ! DepositMethod::tryFrom($method)) {
            return null;
        }

        if (! is_numeric($amount) || (float) $amount <= 0) {
            return null;
        }

        if (! is_string($reference) || trim($reference) === '') {
            $reference = DepositReference::generate();
            $draft['reference'] = $reference;
            $request->session()->put(self::DRAFT_SESSION_KEY, $draft);
        }

        return [
            'method' => $method,
            'amount' => (float) $amount,
            'reference' => trim($reference),
        ];
    }
}

<?php

namespace App\Services\Return;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Enums\LoanStatus;
use App\Exceptions\InvalidReturnException;
use App\Models\BookCopy;
use App\Models\BookReturn;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use App\Services\ActivityLogger;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Processes a full or partial return for a loan.
 *
 * Selected items are locked, validated against the loan, and marked returned
 * inside one transaction. The loan only becomes completed when no open item
 * remains. Damaged copies move to maintenance instead of available.
 */
class ReturnService
{
    public function __construct(
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * @param  array<int, array{loan_item_id: int|string, condition?: string}>  $items
     *
     * @throws InvalidReturnException
     */
    public function process(
        Loan $loan,
        array $items,
        User $staff,
        CarbonInterface $returnedAt,
        ?string $notes = null,
    ): BookReturn {
        $items = collect($items)
            ->filter(fn ($item) => filled($item['loan_item_id'] ?? null))
            ->keyBy(fn ($item) => (int) $item['loan_item_id']);

        if ($items->isEmpty()) {
            throw InvalidReturnException::noItemsSelected();
        }

        $return = DB::transaction(function () use ($loan, $items, $staff, $returnedAt, $notes) {
            /** @var Loan $lockedLoan */
            $lockedLoan = Loan::query()
                ->whereKey($loan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLoan->status !== LoanStatus::Active) {
                throw new InvalidReturnException('This loan is already completed.');
            }

            $loanItems = LoanItem::query()
                ->where('loan_id', $lockedLoan->getKey())
                ->whereIn('id', $items->keys()->all())
                ->lockForUpdate()
                ->get();

            if ($loanItems->count() !== $items->count()) {
                throw InvalidReturnException::notPartOfLoan('unknown copy');
            }

            foreach ($loanItems as $item) {
                if ($item->isReturned()) {
                    throw InvalidReturnException::alreadyReturned(
                        $item->bookCopy?->inventory_number ?? (string) $item->book_copy_id
                    );
                }
            }

            $return = BookReturn::create([
                'loan_id' => $lockedLoan->getKey(),
                'processed_by' => $staff->getKey(),
                'returned_at' => Carbon::parse($returnedAt),
                'notes' => $notes,
            ]);

            foreach ($loanItems as $item) {
                $condition = BookCondition::tryFrom((string) ($items[$item->getKey()]['condition'] ?? ''))
                    ?? BookCondition::Good;

                $item->forceFill([
                    'book_return_id' => $return->getKey(),
                    'returned_at' => Carbon::parse($returnedAt),
                    'return_condition' => $condition,
                ])->save();

                $copy = BookCopy::query()
                    ->whereKey($item->book_copy_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $copy->forceFill([
                    'status' => $condition->requiresMaintenance()
                        ? BookCopyStatus::Maintenance
                        : BookCopyStatus::Available,
                ])->save();
            }

            $stillOpen = $lockedLoan->openItems()->exists();

            if (! $stillOpen) {
                $lockedLoan->forceFill([
                    'status' => LoanStatus::Completed,
                    'returned_at' => Carbon::parse($returnedAt),
                ])->save();
            }

            $this->logger->log(
                action: $stillOpen ? 'loan.partially_returned' : 'loan.completed',
                description: $stillOpen
                    ? "Partial return recorded for loan {$lockedLoan->loan_number}."
                    : "Loan {$lockedLoan->loan_number} completed.",
                subject: $lockedLoan,
                properties: [
                    'return_id' => $return->getKey(),
                    'copies' => $loanItems->map(fn (LoanItem $item) => [
                        'id' => $item->book_copy_id,
                        'condition' => $items[$item->getKey()]['condition'] ?? null,
                    ])->all(),
                    'returned_at' => Carbon::parse($returnedAt)->toDateTimeString(),
                ],
                user: $staff,
            );

            return $return;
        }, attempts: 3);

        return $return->refresh()->load('items.bookCopy');
    }
}

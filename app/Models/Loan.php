<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    use SoftDeletes;

    // Loan Statuses
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_PAID = 'paid';
    public const STATUS_PARTIALLY_PAID = 'partially_paid';
    public const STATUS_CANCELLED = 'cancelled';

    // Loan Types
    public const TYPE_PERSONAL = 'personal';
    public const TYPE_HOME = 'home';
    public const TYPE_CAR = 'car';
    public const TYPE_EDUCATION = 'education';
    public const TYPE_MEDICAL = 'medical';
    public const TYPE_OTHER = 'other';

    // Interest Types
    public const INTEREST_TYPE_FLAT = 'flat';
    public const INTEREST_TYPE_REDUCING = 'reducing';

    // Repayment Frequencies
    public const FREQUENCY_MONTHLY = 'monthly';
    public const FREQUENCY_QUARTERLY = 'quarterly';
    public const FREQUENCY_HALF_YEARLY = 'half_yearly';
    public const FREQUENCY_YEARLY = 'yearly';

    protected $fillable = [
        'employee_id',
        'loan_type_id',
        'loan_number',
        'amount',
        'remaining_amount',
        'interest_rate',
        'interest_type',
        'term_months',
        'repayment_frequency',
        'start_date',
        'end_date',
        'purpose',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'notes',
        'deduct_from_salary',
        'emi_amount',
        'total_interest',
        'total_payable',
        'documents',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'term_months' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'approved_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'deduct_from_salary' => 'boolean',
        'emi_amount' => 'decimal:2',
        'total_interest' => 'decimal:2',
        'total_payable' => 'decimal:2',
        'documents' => 'array',
    ];

    protected $appends = [
        'status_badge',
        'formatted_start_date',
        'formatted_end_date',
        'formatted_approved_date',
        'formatted_emi_amount',
        'formatted_total_interest',
        'formatted_total_payable',
        'formatted_remaining_amount',
        'paid_percentage',
    ];

    /**
     * Get the employee that owns the loan.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get the loan type that owns the loan.
     */
    public function loanType(): BelongsTo
    {
        return $this->belongsTo(LoanType::class);
    }

    /**
     * Get the user who approved the loan.
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get the user who cancelled the loan.
     */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Get the repayments for the loan.
     */
    public function repayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class)->orderBy('due_date');
    }

    /**
     * Get the paid repayments for the loan.
     */
    public function paidRepayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class)
            ->where('status', LoanRepayment::STATUS_PAID)
            ->orderBy('paid_date');
    }

    /**
     * Get the pending repayments for the loan.
     */
    public function pendingRepayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class)
            ->whereIn('status', [LoanRepayment::STATUS_PENDING, LoanRepayment::STATUS_PARTIALLY_PAID])
            ->orderBy('due_date');
    }

    /**
     * Get the next repayment due.
     */
    public function nextRepayment(): ?LoanRepayment
    {
        return $this->pendingRepayments()->orderBy('due_date')->first();
    }

    /**
     * Get the status badge HTML.
     */
    public function getStatusBadgeAttribute(): string
    {
        $statuses = [
            self::STATUS_PENDING => ['warning', 'Pending'],
            self::STATUS_APPROVED => ['info', 'Approved'],
            self::STATUS_REJECTED => ['danger', 'Rejected'],
            self::STATUS_PAID => ['success', 'Paid'],
            self::STATUS_PARTIALLY_PAID => ['primary', 'Partially Paid'],
            self::STATUS_CANCELLED => ['secondary', 'Cancelled'],
        ];

        [$color, $label] = $statuses[$this->status] ?? ['secondary', 'Unknown'];
        return "<span class='badge bg-{$color}'>{$label}</span>";
    }

    /**
     * Get the formatted start date.
     */
    public function getFormattedStartDateAttribute(): string
    {
        return $this->start_date->format('M d, Y');
    }

    /**
     * Get the formatted end date.
     */
    public function getFormattedEndDateAttribute(): string
    {
        return $this->end_date ? $this->end_date->format('M d, Y') : 'N/A';
    }

    /**
     * Get the formatted approved date.
     */
    public function getFormattedApprovedDateAttribute(): ?string
    {
        return $this->approved_at ? $this->approved_at->format('M d, Y') : null;
    }

    /**
     * Get the formatted EMI amount.
     */
    public function getFormattedEmiAmountAttribute(): string
    {
        return '₹' . number_format($this->emi_amount, 2);
    }

    /**
     * Get the formatted total interest.
     */
    public function getFormattedTotalInterestAttribute(): string
    {
        return '₹' . number_format($this->total_interest, 2);
    }

    /**
     * Get the formatted total payable amount.
     */
    public function getFormattedTotalPayableAttribute(): string
    {
        return '₹' . number_format($this->total_payable, 2);
    }

    /**
     * Get the formatted remaining amount.
     */
    public function getFormattedRemainingAmountAttribute(): string
    {
        return '₹' . number_format($this->remaining_amount, 2);
    }

    /**
     * Get the paid percentage.
     */
    public function getPaidPercentageAttribute(): float
    {
        if ($this->amount <= 0) {
            return 0;
        }

        $paidAmount = $this->amount - $this->remaining_amount;
        return min(100, round(($paidAmount / $this->amount) * 100, 2));
    }

    /**
     * Check if the loan is approved.
     */
    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * Check if the loan is pending.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if the loan is rejected.
     */
    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    /**
     * Check if the loan is fully paid.
     */
    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    /**
     * Check if the loan is partially paid.
     */
    public function isPartiallyPaid(): bool
    {
        return $this->status === self::STATUS_PARTIALLY_PAID;
    }

    /**
     * Check if the loan is cancelled.
     */
    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Approve the loan.
     */
    public function approve(int $approvedBy): bool
    {
        if ($this->isApproved()) {
            return false;
        }

        $this->update([
            'status' => self::STATUS_APPROVED,
            'approved_by' => $approvedBy,
            'approved_at' => now(),
        ]);

        // Generate repayment schedule
        $this->generateRepaymentSchedule();

        return true;
    }

    /**
     * Reject the loan.
     */
    public function reject(int $rejectedBy, string $reason): bool
    {
        if (!$this->isPending()) {
            return false;
        }

        $this->update([
            'status' => self::STATUS_REJECTED,
            'rejection_reason' => $reason,
        ]);

        return true;
    }

    /**
     * Cancel the loan.
     */
    public function cancel(int $cancelledBy, string $reason): bool
    {
        if ($this->isCancelled() || $this->isRejected() || $this->isPaid()) {
            return false;
        }

        $this->update([
            'status' => self::STATUS_CANCELLED,
            'cancelled_by' => $cancelledBy,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        // Cancel all pending repayments
        $this->pendingRepayments()->update([
            'status' => LoanRepayment::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancelled_by' => $cancelledBy,
        ]);

        return true;
    }

    /**
     * Generate the repayment schedule for the loan.
     */
    public function generateRepaymentSchedule(): void
    {
        if (!$this->isApproved()) {
            return;
        }

        $repayments = [];
        $dueDate = Carbon::parse($this->start_date);
        $principalPerMonth = $this->amount / $this->term_months;
        $remainingAmount = $this->amount;

        for ($i = 1; $i <= $this->term_months; $i++) {
            // Calculate due date based on repayment frequency
            $dueDate = $this->calculateNextDueDate($dueDate, $i);

            // Calculate interest for the current period
            $interest = $this->calculateInterest($remainingAmount, $this->interest_rate, $this->interest_type);
            
            // Calculate principal for the current period
            $principal = min($principalPerMonth, $remainingAmount);
            
            // Calculate EMI (Equal Monthly Installment)
            $emi = $principal + $interest;

            $repayments[] = [
                'loan_id' => $this->id,
                'installment_number' => $i,
                'due_date' => $dueDate,
                'principal_amount' => $principal,
                'interest_amount' => $interest,
                'emi_amount' => $emi,
                'remaining_principal' => max(0, $remainingAmount - $principal),
                'status' => LoanRepayment::STATUS_PENDING,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $remainingAmount -= $principal;
        }

        // Insert all repayments in a single query
        LoanRepayment::insert($repayments);
    }

    /**
     * Calculate the next due date based on repayment frequency.
     */
    protected function calculateNextDueDate(Carbon $startDate, int $installmentNumber): Carbon
    {
        $dueDate = clone $startDate;
        
        switch ($this->repayment_frequency) {
            case self::FREQUENCY_MONTHLY:
                return $dueDate->addMonths($installmentNumber);
                
            case self::FREQUENCY_QUARTERLY:
                return $dueDate->addMonths($installmentNumber * 3);
                
            case self::FREQUENCY_HALF_YEARLY:
                return $dueDate->addMonths($installmentNumber * 6);
                
            case self::FREQUENCY_YEARLY:
                return $dueDate->addYears($installmentNumber);
                
            default:
                return $dueDate->addMonths($installmentNumber);
        }
    }

    /**
     * Calculate interest for the current period.
     */
    protected function calculateInterest(float $principal, float $rate, string $type): float
    {
        $annualRate = $rate / 100;
        $monthlyRate = $annualRate / 12;
        
        if ($type === self::INTEREST_TYPE_FLAT) {
            // Flat interest calculation
            return ($principal * $annualRate * $this->term_months) / 12;
        } else {
            // Reducing balance interest calculation (default)
            return $principal * $monthlyRate;
        }
    }

    /**
     * Record a payment for the loan.
     */
    public function recordPayment(float $amount, string $paymentDate, ?string $paymentMethod, ?string $transactionId = null, ?string $notes = null): ?LoanRepayment
    {
        if ($this->isPaid() || $this->isCancelled()) {
            return null;
        }

        $repayment = $this->nextRepayment();
        
        if (!$repayment) {
            return null;
        }

        $paymentDate = Carbon::parse($paymentDate);
        $isLate = $paymentDate->gt($repayment->due_date);
        
        // Calculate late fee if payment is late
        $lateFee = 0;
        if ($isLate) {
            $lateFee = $this->calculateLateFee($repayment->due_date, $paymentDate);
        }

        $totalAmount = $amount - $lateFee;
        
        // Update repayment status
        if ($totalAmount >= $repayment->emi_amount) {
            // Full payment
            $repayment->update([
                'paid_date' => $paymentDate,
                'paid_amount' => $totalAmount,
                'late_fee' => $lateFee,
                'status' => LoanRepayment::STATUS_PAID,
                'payment_method' => $paymentMethod,
                'transaction_id' => $transactionId,
                'notes' => $notes,
            ]);
        } else {
            // Partial payment
            $repayment->update([
                'paid_date' => $paymentDate,
                'paid_amount' => $totalAmount,
                'late_fee' => $lateFee,
                'status' => LoanRepayment::STATUS_PARTIALLY_PAID,
                'payment_method' => $payment_method,
                'transaction_id' => $transactionId,
                'notes' => $notes,
            ]);
        }

        // Update loan status and remaining amount
        $this->remaining_amount = max(0, $this->remaining_amount - $amount);
        
        if ($this->remaining_amount <= 0) {
            $this->status = self::STATUS_PAID;
            $this->end_date = now();
        } elseif ($this->status !== self::STATUS_PARTIALLY_PAID) {
            $this->status = self::STATUS_PARTIALLY_PAID;
        }
        
        $this->save();

        return $repayment;
    }

    /**
     * Calculate late fee for overdue payment.
     */
    protected function calculateLateFee(Carbon $dueDate, Carbon $paymentDate): float
    {
        $lateDays = $paymentDate->diffInDays($dueDate);
        
        // Example: 1% of EMI per month or part thereof
        $lateFeeRate = 0.01; // 1%
        
        // Calculate number of months late (rounded up)
        $monthsLate = ceil($lateDays / 30);
        
        return $this->emi_amount * $lateFeeRate * $monthsLate;
    }
}

<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanRepayment extends Model
{
    use SoftDeletes;

    // Status constants
    public const STATUS_PENDING = 'pending';
    public const STATUS_PARTIALLY_PAID = 'partially_paid';
    public const STATUS_PAID = 'paid';
    public const STATUS_OVERDUE = 'overdue';
    public const STATUS_CANCELLED = 'cancelled';

    // Payment methods
    public const PAYMENT_METHOD_CASH = 'cash';
    public const PAYMENT_METHOD_CHEQUE = 'cheque';
    public const PAYMENT_METHOD_BANK_TRANSFER = 'bank_transfer';
    public const PAYMENT_METHOD_ONLINE_PAYMENT = 'online_payment';
    public const PAYMENT_METHOD_SALARY_DEDUCTION = 'salary_deduction';
    public const PAYMENT_METHOD_OTHER = 'other';

    protected $fillable = [
        'loan_id',
        'installment_number',
        'due_date',
        'principal_amount',
        'interest_amount',
        'emi_amount',
        'paid_date',
        'paid_amount',
        'late_fee',
        'remaining_principal',
        'status',
        'payment_method',
        'transaction_id',
        'transaction_reference',
        'notes',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
    ];

    protected $casts = [
        'due_date' => 'date',
        'paid_date' => 'date',
        'principal_amount' => 'decimal:2',
        'interest_amount' => 'decimal:2',
        'emi_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'late_fee' => 'decimal:2',
        'remaining_principal' => 'decimal:2',
        'cancelled_at' => 'datetime',
    ];

    protected $appends = [
        'status_badge',
        'formatted_due_date',
        'formatted_paid_date',
        'formatted_principal_amount',
        'formatted_interest_amount',
        'formatted_emi_amount',
        'formatted_paid_amount',
        'formatted_late_fee',
        'formatted_remaining_principal',
        'is_overdue',
        'days_overdue',
        'payment_method_label',
    ];

    /**
     * The "booting" method of the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Update status to overdue if due date has passed
        static::saving(function ($model) {
            if ($model->isDirty('status') && $model->status === self::STATUS_PAID && !$model->paid_date) {
                $model->paid_date = now();
            }
        });
    }

    /**
     * Get the loan that owns the repayment.
     */
    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    /**
     * Get the user who cancelled the repayment.
     */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Scope a query to only include pending repayments.
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope a query to only include overdue repayments.
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', self::STATUS_OVERDUE)
            ->orWhere(function ($q) {
                $q->where('status', self::STATUS_PENDING)
                  ->where('due_date', '<', now()->toDateString());
            });
    }

    /**
     * Scope a query to only include paid repayments.
     */
    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_PAID);
    }

    /**
     * Get the status badge HTML.
     */
    public function getStatusBadgeAttribute(): string
    {
        $statuses = [
            self::STATUS_PENDING => ['warning', 'Pending'],
            self::STATUS_PARTIALLY_PAID => ['info', 'Partially Paid'],
            self::STATUS_PAID => ['success', 'Paid'],
            self::STATUS_OVERDUE => ['danger', 'Overdue'],
            self::STATUS_CANCELLED => ['secondary', 'Cancelled'],
        ];

        [$color, $label] = $statuses[$this->status] ?? ['secondary', 'Unknown'];
        return "<span class='badge bg-{$color}'>{$label}</span>";
    }

    /**
     * Get the formatted due date.
     */
    public function getFormattedDueDateAttribute(): string
    {
        return $this->due_date->format('M d, Y');
    }

    /**
     * Get the formatted paid date.
     */
    public function getFormattedPaidDateAttribute(): ?string
    {
        return $this->paid_date ? $this->paid_date->format('M d, Y') : null;
    }

    /**
     * Get the formatted principal amount.
     */
    public function getFormattedPrincipalAmountAttribute(): string
    {
        return '₹' . number_format($this->principal_amount, 2);
    }

    /**
     * Get the formatted interest amount.
     */
    public function getFormattedInterestAmountAttribute(): string
    {
        return '₹' . number_format($this->interest_amount, 2);
    }

    /**
     * Get the formatted EMI amount.
     */
    public function getFormattedEmiAmountAttribute(): string
    {
        return '₹' . number_format($this->emi_amount, 2);
    }

    /**
     * Get the formatted paid amount.
     */
    public function getFormattedPaidAmountAttribute(): ?string
    {
        return $this->paid_amount ? '₹' . number_format($this->paid_amount, 2) : null;
    }

    /**
     * Get the formatted late fee.
     */
    public function getFormattedLateFeeAttribute(): string
    {
        return '₹' . number_format($this->late_fee ?? 0, 2);
    }

    /**
     * Get the formatted remaining principal.
     */
    public function getFormattedRemainingPrincipalAttribute(): string
    {
        return '₹' . number_format($this->remaining_principal, 2);
    }

    /**
     * Check if the repayment is overdue.
     */
    public function getIsOverdueAttribute(): bool
    {
        return $this->status === self::STATUS_OVERDUE || 
               ($this->status === self::STATUS_PENDING && $this->due_date->isPast());
    }

    /**
     * Get the number of days the repayment is overdue.
     */
    public function getDaysOverdueAttribute(): ?int
    {
        if (!$this->is_overdue) {
            return null;
        }

        return now()->diffInDays($this->due_date, false) * -1;
    }

    /**
     * Get the payment method label.
     */
    public function getPaymentMethodLabelAttribute(): ?string
    {
        $methods = [
            self::PAYMENT_METHOD_CASH => 'Cash',
            self::PAYMENT_METHOD_CHEQUE => 'Cheque',
            self::PAYMENT_METHOD_BANK_TRANSFER => 'Bank Transfer',
            self::PAYMENT_METHOD_ONLINE_PAYMENT => 'Online Payment',
            self::PAYMENT_METHOD_SALARY_DEDUCTION => 'Salary Deduction',
            self::PAYMENT_METHOD_OTHER => 'Other',
        ];

        return $this->payment_method ? ($methods[$this->payment_method] ?? $this->payment_method) : null;
    }

    /**
     * Check if the repayment is pending.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if the repayment is partially paid.
     */
    public function isPartiallyPaid(): bool
    {
        return $this->status === self::STATUS_PARTIALLY_PAID;
    }

    /**
     * Check if the repayment is paid.
     */
    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    /**
     * Check if the repayment is overdue.
     */
    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_OVERDUE || 
               ($this->status === self::STATUS_PENDING && $this->due_date->isPast());
    }

    /**
     * Check if the repayment is cancelled.
     */
    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Record a payment for the repayment.
     */
    public function recordPayment(float $amount, string $paymentDate, ?string $paymentMethod = null, ?string $transactionId = null, ?string $notes = null): bool
    {
        if ($this->isPaid() || $this->isCancelled()) {
            return false;
        }

        $paymentDate = Carbon::parse($paymentDate);
        $isLate = $paymentDate->gt($this->due_date);
        $lateFee = $isLate ? $this->calculateLateFee($paymentDate) : 0;
        $totalAmount = $amount - $lateFee;
        
        // Update repayment status based on payment amount
        if ($totalAmount >= $this->emi_amount) {
            // Full payment
            $this->update([
                'paid_date' => $paymentDate,
                'paid_amount' => $totalAmount,
                'late_fee' => $lateFee,
                'status' => self::STATUS_PAID,
                'payment_method' => $paymentMethod,
                'transaction_id' => $transactionId,
                'notes' => $notes,
            ]);
        } else {
            // Partial payment
            $this->update([
                'paid_date' => $paymentDate,
                'paid_amount' => $totalAmount,
                'late_fee' => $lateFee,
                'status' => self::STATUS_PARTIALLY_PAID,
                'payment_method' => $paymentMethod,
                'transaction_id' => $transactionId,
                'notes' => $notes,
            ]);
        }

        // Update loan status and remaining amount
        $this->loan->remaining_amount = max(0, $this->loan->remaining_amount - $amount);
        
        if ($this->loan->remaining_amount <= 0) {
            $this->loan->status = Loan::STATUS_PAID;
            $this->loan->end_date = now();
        } elseif ($this->loan->status !== Loan::STATUS_PARTIALLY_PAID) {
            $this->loan->status = Loan::STATUS_PARTIALLY_PAID;
        }
        
        $this->loan->save();

        return true;
    }

    /**
     * Calculate late fee for the repayment.
     */
    protected function calculateLateFee(Carbon $paymentDate): float
    {
        if (!$this->is_overdue) {
            return 0;
        }

        $lateDays = $paymentDate->diffInDays($this->due_date);
        
        // Example: 1% of EMI per month or part thereof
        $lateFeeRate = 0.01; // 1%
        
        // Calculate number of months late (rounded up)
        $monthsLate = ceil($lateDays / 30);
        
        return $this->emi_amount * $lateFeeRate * $monthsLate;
    }

    /**
     * Mark the repayment as paid.
     */
    public function markAsPaid(string $paymentDate, ?string $paymentMethod = null, ?string $transactionId = null, ?string $notes = null): bool
    {
        return $this->recordPayment($this->emi_amount, $paymentDate, $paymentMethod, $transactionId, $notes);
    }

    /**
     * Cancel the repayment.
     */
    public function cancel(int $cancelledBy, string $reason): bool
    {
        if ($this->isPaid() || $this->isCancelled()) {
            return false;
        }

        $this->update([
            'status' => self::STATUS_CANCELLED,
            'cancelled_by' => $cancelledBy,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        return true;
    }
}

<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payroll extends Model
{
    use SoftDeletes;

    // Payroll Statuses
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_PAID = 'paid';
    public const STATUS_CANCELLED = 'cancelled';

    // Payment Methods
    public const PAYMENT_METHOD_BANK_TRANSFER = 'bank_transfer';
    public const PAYMENT_METHOD_CHEQUE = 'cheque';
    public const PAYMENT_METHOD_CASH = 'cash';
    public const PAYMENT_METHOD_ONLINE = 'online';
    public const PAYMENT_METHOD_OTHER = 'other';

    // Pay Periods
    public const PERIOD_MONTHLY = 'monthly';
    public const PERIOD_BIWEEKLY = 'biweekly';
    public const PERIOD_WEEKLY = 'weekly';
    public const PERIOD_DAILY = 'daily';

    protected $fillable = [
        'employee_id',
        'pay_period',
        'pay_date',
        'start_date',
        'end_date',
        'basic_salary',
        'gross_salary',
        'net_salary',
        'total_earnings',
        'total_deductions',
        'total_allowances',
        'total_tax',
        'total_loan_deductions',
        'total_other_deductions',
        'payment_method',
        'payment_reference',
        'payment_date',
        'status',
        'notes',
        'approved_by',
        'approved_at',
        'processed_by',
        'processed_at',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected $casts = [
        'pay_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'payment_date' => 'date',
        'basic_salary' => 'decimal:2',
        'gross_salary' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'total_earnings' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'total_allowances' => 'decimal:2',
        'total_tax' => 'decimal:2',
        'total_loan_deductions' => 'decimal:2',
        'total_other_deductions' => 'decimal:2',
        'approved_at' => 'datetime',
        'processed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected $appends = [
        'status_badge',
        'formatted_pay_date',
        'formatted_payment_date',
        'formatted_basic_salary',
        'formatted_gross_salary',
        'formatted_net_salary',
        'formatted_total_earnings',
        'formatted_total_deductions',
        'formatted_total_allowances',
        'formatted_total_tax',
        'formatted_total_loan_deductions',
        'formatted_total_other_deductions',
        'payment_method_label',
        'pay_period_label',
        'is_editable',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted()
    {
        static::creating(function ($payroll) {
            $payroll->payroll_number = static::generatePayrollNumber();
        });
    }

    /**
     * Generate a unique payroll number.
     */
    public static function generatePayrollNumber(): string
    {
        $prefix = 'PAY';
        $date = now()->format('Ym');
        $lastPayroll = static::where('payroll_number', 'like', "{$prefix}{$date}%")
            ->orderBy('id', 'desc')
            ->first();

        $number = $lastPayroll 
            ? (int) substr($lastPayroll->payroll_number, -4) + 1 
            : 1;

        return sprintf('%s%04d', $prefix . $date, $number);
    }

    /**
     * Get the employee that owns the payroll.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get the user who approved the payroll.
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get the user who processed the payroll.
     */
    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Get the user who cancelled the payroll.
     */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Get the payroll items for the payroll.
     */
    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    /**
     * Get the earnings items for the payroll.
     */
    public function earnings(): HasMany
    {
        return $this->items()->where('type', PayrollItem::TYPE_EARNING);
    }

    /**
     * Get the deduction items for the payroll.
     */
    public function deductions(): HasMany
    {
        return $this->items()->where('type', PayrollItem::TYPE_DEDUCTION);
    }

    /**
     * Get the allowance items for the payroll.
     */
    public function allowances(): HasMany
    {
        return $this->earnings()->where('is_allowance', true);
    }

    /**
     * Get the bonus items for the payroll.
     */
    public function bonuses(): HasMany
    {
        return $this->earnings()->where('is_bonus', true);
    }

    /**
     * Get the loan deduction items for the payroll.
     */
    public function loanDeductions(): HasMany
    {
        return $this->deductions()->where('is_loan_deduction', true);
    }

    /**
     * Get the tax items for the payroll.
     */
    public function taxes(): HasMany
    {
        return $this->deductions()->where('is_tax', true);
    }

    /**
     * Get the status badge HTML.
     */
    public function getStatusBadgeAttribute(): string
    {
        $statuses = [
            self::STATUS_DRAFT => ['secondary', 'Draft'],
            self::STATUS_PROCESSING => ['info', 'Processing'],
            self::STATUS_COMPLETED => ['primary', 'Completed'],
            self::STATUS_PAID => ['success', 'Paid'],
            self::STATUS_CANCELLED => ['danger', 'Cancelled'],
        ];

        [$color, $label] = $statuses[$this->status] ?? ['secondary', 'Unknown'];
        return "<span class='badge bg-{$color}'>{$label}</span>";
    }

    /**
     * Get the formatted pay date.
     */
    public function getFormattedPayDateAttribute(): string
    {
        return $this->pay_date->format('M d, Y');
    }

    /**
     * Get the formatted payment date.
     */
    public function getFormattedPaymentDateAttribute(): ?string
    {
        return $this->payment_date ? $this->payment_date->format('M d, Y') : null;
    }

    /**
     * Get the formatted basic salary.
     */
    public function getFormattedBasicSalaryAttribute(): string
    {
        return '₹' . number_format($this->basic_salary, 2);
    }

    /**
     * Get the formatted gross salary.
     */
    public function getFormattedGrossSalaryAttribute(): string
    {
        return '₹' . number_format($this->gross_salary, 2);
    }

    /**
     * Get the formatted net salary.
     */
    public function getFormattedNetSalaryAttribute(): string
    {
        return '₹' . number_format($this->net_salary, 2);
    }

    /**
     * Get the formatted total earnings.
     */
    public function getFormattedTotalEarningsAttribute(): string
    {
        return '₹' . number_format($this->total_earnings, 2);
    }

    /**
     * Get the formatted total deductions.
     */
    public function getFormattedTotalDeductionsAttribute(): string
    {
        return '₹' . number_format($this->total_deductions, 2);
    }

    /**
     * Get the formatted total allowances.
     */
    public function getFormattedTotalAllowancesAttribute(): string
    {
        return '₹' . number_format($this->total_allowances, 2);
    }

    /**
     * Get the formatted total tax.
     */
    public function getFormattedTotalTaxAttribute(): string
    {
        return '₹' . number_format($this->total_tax, 2);
    }

    /**
     * Get the formatted total loan deductions.
     */
    public function getFormattedTotalLoanDeductionsAttribute(): string
    {
        return '₹' . number_format($this->total_loan_deductions, 2);
    }

    /**
     * Get the formatted total other deductions.
     */
    public function getFormattedTotalOtherDeductionsAttribute(): string
    {
        return '₹' . number_format($this->total_other_deductions, 2);
    }

    /**
     * Get the payment method label.
     */
    public function getPaymentMethodLabelAttribute(): ?string
    {
        $methods = [
            self::PAYMENT_METHOD_BANK_TRANSFER => 'Bank Transfer',
            self::PAYMENT_METHOD_CHEQUE => 'Cheque',
            self::PAYMENT_METHOD_CASH => 'Cash',
            self::PAYMENT_METHOD_ONLINE => 'Online Payment',
            self::PAYMENT_METHOD_OTHER => 'Other',
        ];

        return $this->payment_method ? ($methods[$this->payment_method] ?? $this->payment_method) : null;
    }

    /**
     * Get the pay period label.
     */
    public function getPayPeriodLabelAttribute(): string
    {
        $periods = [
            self::PERIOD_MONTHLY => 'Monthly',
            self::PERIOD_BIWEEKLY => 'Bi-Weekly',
            self::PERIOD_WEEKLY => 'Weekly',
            self::PERIOD_DAILY => 'Daily',
        ];

        return $periods[$this->pay_period] ?? ucfirst($this->pay_period);
    }

    /**
     * Check if the payroll is editable.
     */
    public function getIsEditableAttribute(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_PROCESSING]);
    }

    /**
     * Check if the payroll is in draft status.
     */
    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Check if the payroll is being processed.
     */
    public function isProcessing(): bool
    {
        return $this->status === self::STATUS_PROCESSING;
    }

    /**
     * Check if the payroll is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Check if the payroll is paid.
     */
    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    /**
     * Check if the payroll is cancelled.
     */
    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Mark the payroll as processing.
     */
    public function markAsProcessing(int $userId): bool
    {
        if (!$this->isDraft()) {
            return false;
        }

        $this->update([
            'status' => self::STATUS_PROCESSING,
            'processed_by' => $userId,
            'processed_at' => now(),
        ]);

        return true;
    }

    /**
     * Mark the payroll as completed.
     */
    public function markAsCompleted(): bool
    {
        if (!$this->isProcessing()) {
            return false;
        }

        $this->update([
            'status' => self::STATUS_COMPLETED,
        ]);

        return true;
    }

    /**
     * Mark the payroll as paid.
     */
    public function markAsPaid(string $paymentDate, string $paymentMethod, ?string $paymentReference = null): bool
    {
        if (!$this->isCompleted()) {
            return false;
        }

        $this->update([
            'status' => self::STATUS_PAID,
            'payment_date' => $paymentDate,
            'payment_method' => $paymentMethod,
            'payment_reference' => $paymentReference,
        ]);

        return true;
    }

    /**
     * Cancel the payroll.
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

    /**
     * Calculate the payroll amounts.
     */
    public function calculate(): array
    {
        $basicSalary = $this->basic_salary;
        $allowances = $this->allowances->sum('amount');
        $bonuses = $this->bonuses->sum('amount');
        $earnings = $this->earnings->sum('amount');
        $deductions = $this->deductions->sum('amount');
        $taxes = $this->taxes->sum('amount');
        $loanDeductions = $this->loanDeductions->sum('amount');
        $otherDeductions = $deductions - $taxes - $loanDeductions;

        $grossSalary = $basicSalary + $allowances + $bonuses + $earnings;
        $totalDeductions = $deductions;
        $netSalary = $grossSalary - $totalDeductions;

        return [
            'basic_salary' => $basicSalary,
            'gross_salary' => $grossSalary,
            'net_salary' => $netSalary,
            'total_earnings' => $earnings,
            'total_allowances' => $allowances,
            'total_bonuses' => $bonuses,
            'total_deductions' => $totalDeductions,
            'total_tax' => $taxes,
            'total_loan_deductions' => $loanDeductions,
            'total_other_deductions' => $otherDeductions,
        ];
    }

    /**
     * Recalculate and update the payroll amounts.
     */
    public function recalculate(): bool
    {
        if ($this->isPaid() || $this->isCancelled()) {
            return false;
        }

        $amounts = $this->calculate();
        
        $this->update([
            'gross_salary' => $amounts['gross_salary'],
            'net_salary' => $amounts['net_salary'],
            'total_earnings' => $amounts['total_earnings'],
            'total_allowances' => $amounts['total_allowances'],
            'total_deductions' => $amounts['total_deductions'],
            'total_tax' => $amounts['total_tax'],
            'total_loan_deductions' => $amounts['total_loan_deductions'],
            'total_other_deductions' => $amounts['total_other_deductions'],
        ]);

        return true;
    }
}

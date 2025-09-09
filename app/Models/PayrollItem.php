<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItem extends Model
{
    use SoftDeletes;

    // Item Types
    public const TYPE_EARNING = 'earning';
    public const TYPE_DEDUCTION = 'deduction';

    // Common Item Names
    public const BASIC_SALARY = 'Basic Salary';
    public const HOUSE_RENT_ALLOWANCE = 'House Rent Allowance';
    public const DEARNESS_ALLOWANCE = 'Dearness Allowance';
    public const CONVEYANCE_ALLOWANCE = 'Conveyance Allowance';
    public const MEDICAL_ALLOWANCE = 'Medical Allowance';
    public const SPECIAL_ALLOWANCE = 'Special Allowance';
    public const BONUS = 'Bonus';
    public const INCENTIVE = 'Incentive';
    public const OVERTIME = 'Overtime';
    public const LEAVE_ENCASHMENT = 'Leave Encashment';
    public const INCOME_TAX = 'Income Tax';
    public const PROFESSIONAL_TAX = 'Professional Tax';
    public const PROVIDENT_FUND = 'Provident Fund';
    public const EMPLOYEE_STATE_INSURANCE = 'Employee State Insurance';
    public const LOAN_REPAYMENT = 'Loan Repayment';
    public const ADVANCE_SALARY = 'Advance Salary';
    public const LATE_ATTENDANCE = 'Late Attendance';
    public const OTHER_DEDUCTION = 'Other Deduction';
    public const OTHER_EARNING = 'Other Earning';

    protected $fillable = [
        'payroll_id',
        'name',
        'type',
        'amount',
        'is_taxable',
        'is_allowance',
        'is_bonus',
        'is_loan_deduction',
        'is_tax',
        'description',
        'meta',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_taxable' => 'boolean',
        'is_allowance' => 'boolean',
        'is_bonus' => 'boolean',
        'is_loan_deduction' => 'boolean',
        'is_tax' => 'boolean',
        'meta' => 'array',
    ];

    protected $appends = [
        'formatted_amount',
        'type_label',
        'is_editable',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted()
    {
        static::saving(function ($item) {
            // Ensure type is valid
            if (!in_array($item->type, [self::TYPE_EARNING, self::TYPE_DEDUCTION])) {
                throw new \InvalidArgumentException("Invalid payroll item type: {$item->type}");
            }

            // Set appropriate flags based on item name
            $item->setItemFlags();
        });
    }

    /**
     * Set item flags based on name.
     */
    protected function setItemFlags(): void
    {
        $this->is_allowance = in_array($this->name, [
            self::HOUSE_RENT_ALLOWANCE,
            self::DEARNESS_ALLOWANCE,
            self::CONVEYANCE_ALLOWANCE,
            self::MEDICAL_ALLOWANCE,
            self::SPECIAL_ALLOWANCE,
        ]);

        $this->is_bonus = in_array($this->name, [
            self::BONUS,
            self::INCENTIVE,
        ]);

        $this->is_loan_deduction = $this->name === self::LOAN_REPAYMENT;
        $this->is_tax = in_array($this->name, [
            self::INCOME_TAX,
            self::PROFESSIONAL_TAX,
        ]);

        // Default taxable status
        if ($this->is_taxable === null) {
            $this->is_taxable = !$this->is_tax && !$this->is_loan_deduction;
        }
    }

    /**
     * Get the payroll that owns the item.
     */
    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }

    /**
     * Get the formatted amount.
     */
    public function getFormattedAmountAttribute(): string
    {
        $prefix = $this->type === self::TYPE_DEDUCTION ? '-' : '';
        return $prefix . '₹' . number_format($this->amount, 2);
    }

    /**
     * Get the type label.
     */
    public function getTypeLabelAttribute(): string
    {
        return ucfirst($this->type);
    }

    /**
     * Check if the item is editable.
     */
    public function getIsEditableAttribute(): bool
    {
        return $this->payroll->is_editable;
    }

    /**
     * Scope a query to only include earning items.
     */
    public function scopeEarnings($query)
    {
        return $query->where('type', self::TYPE_EARNING);
    }

    /**
     * Scope a query to only include deduction items.
     */
    public function scopeDeductions($query)
    {
        return $query->where('type', self::TYPE_DEDUCTION);
    }

    /**
     * Scope a query to only include taxable items.
     */
    public function scopeTaxable($query)
    {
        return $query->where('is_taxable', true);
    }

    /**
     * Scope a query to only include allowance items.
     */
    public function scopeAllowances($query)
    {
        return $query->where('is_allowance', true);
    }

    /**
     * Scope a query to only include bonus items.
     */
    public function scopeBonuses($query)
    {
        return $query->where('is_bonus', true);
    }

    /**
     * Scope a query to only include loan deduction items.
     */
    public function scopeLoanDeductions($query)
    {
        return $query->where('is_loan_deduction', true);
    }

    /**
     * Scope a query to only include tax items.
     */
    public function scopeTaxes($query)
    {
        return $query->where('is_tax', true);
    }

    /**
     * Create a new earning item.
     */
    public static function createEarning(array $attributes): self
    {
        $attributes['type'] = self::TYPE_EARNING;
        return static::create($attributes);
    }

    /**
     * Create a new deduction item.
     */
    public static function createDeduction(array $attributes): self
    {
        $attributes['type'] = self::TYPE_DEDUCTION;
        return static::create($attributes);
    }

    /**
     * Create a new allowance item.
     */
    public static function createAllowance(string $name, float $amount, bool $isTaxable = true, ?string $description = null, ?array $meta = null): self
    {
        return static::create([
            'name' => $name,
            'type' => self::TYPE_EARNING,
            'amount' => $amount,
            'is_taxable' => $isTaxable,
            'is_allowance' => true,
            'description' => $description,
            'meta' => $meta,
        ]);
    }

    /**
     * Create a new bonus item.
     */
    public static function createBonus(string $name, float $amount, bool $isTaxable = true, ?string $description = null, ?array $meta = null): self
    {
        return static::create([
            'name' => $name,
            'type' => self::TYPE_EARNING,
            'amount' => $amount,
            'is_taxable' => $isTaxable,
            'is_bonus' => true,
            'description' => $description,
            'meta' => $meta,
        ]);
    }

    /**
     * Create a new tax item.
     */
    public static function createTax(string $name, float $amount, ?string $description = null, ?array $meta = null): self
    {
        return static::create([
            'name' => $name,
            'type' => self::TYPE_DEDUCTION,
            'amount' => $amount,
            'is_taxable' => false,
            'is_tax' => true,
            'description' => $description,
            'meta' => $meta,
        ]);
    }

    /**
     * Create a new loan deduction item.
     */
    public static function createLoanDeduction(float $amount, ?string $description = null, ?array $meta = null): self
    {
        return static::create([
            'name' => self::LOAN_REPAYMENT,
            'type' => self::TYPE_DEDUCTION,
            'amount' => $amount,
            'is_taxable' => false,
            'is_loan_deduction' => true,
            'description' => $description,
            'meta' => $meta,
        ]);
    }
}

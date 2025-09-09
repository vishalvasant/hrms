<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanType extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'code',
        'min_amount',
        'max_amount',
        'min_tenure_months',
        'max_tenure_months',
        'interest_rate',
        'interest_type',
        'is_active',
        'requires_approval',
        'eligibility_criteria',
        'documents_required',
        'terms_and_conditions',
    ];

    protected $casts = [
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'min_tenure_months' => 'integer',
        'max_tenure_months' => 'integer',
        'interest_rate' => 'decimal:2',
        'is_active' => 'boolean',
        'requires_approval' => 'boolean',
        'documents_required' => 'array',
    ];

    protected $appends = [
        'formatted_interest_rate',
        'formatted_min_amount',
        'formatted_max_amount',
        'formatted_tenure_range',
    ];

    // Interest Types
    public const INTEREST_TYPE_FLAT = 'flat';
    public const INTEREST_TYPE_REDUCING = 'reducing';

    /**
     * Get the loans associated with this loan type.
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class, 'loan_type_id');
    }

    /**
     * Scope a query to only include active loan types.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the formatted interest rate.
     */
    public function getFormattedInterestRateAttribute(): string
    {
        return number_format($this->interest_rate, 2) . '%';
    }

    /**
     * Get the formatted minimum amount.
     */
    public function getFormattedMinAmountAttribute(): string
    {
        return '₹' . number_format($this->min_amount, 2);
    }

    /**
     * Get the formatted maximum amount.
     */
    public function getFormattedMaxAmountAttribute(): string
    {
        return '₹' . number_format($this->max_amount, 2);
    }

    /**
     * Get the formatted tenure range.
     */
    public function getFormattedTenureRangeAttribute(): string
    {
        $yearsMin = floor($this->min_tenure_months / 12);
        $monthsMin = $this->min_tenure_months % 12;
        
        $yearsMax = floor($this->max_tenure_months / 12);
        $monthsMax = $this->max_tenure_months % 12;
        
        $range = [];
        
        if ($yearsMin > 0) {
            $range[] = $yearsMin . ' ' . ($yearsMin === 1 ? 'year' : 'years');
        }
        if ($monthsMin > 0) {
            $range[] = $monthsMin . ' ' . ($monthsMin === 1 ? 'month' : 'months');
        }
        
        $minRange = implode(' ', $range);
        $range = [];
        
        if ($yearsMax > 0) {
            $range[] = $yearsMax . ' ' . ($yearsMax === 1 ? 'year' : 'years');
        }
        if ($monthsMax > 0) {
            $range[] = $monthsMax . ' ' . ($monthsMax === 1 ? 'month' : 'months');
        }
        
        $maxRange = implode(' ', $range);
        
        return $minRange . ' - ' . $maxRange;
    }

    /**
     * Get the interest type label.
     */
    public function getInterestTypeLabelAttribute(): string
    {
        return $this->interest_type === self::INTEREST_TYPE_FLAT ? 'Flat Rate' : 'Reducing Balance';
    }

    /**
     * Check if the loan type is available for the given amount and tenure.
     */
    public function isEligible(float $amount, int $tenureMonths): bool
    {
        return $amount >= $this->min_amount &&
               $amount <= $this->max_amount &&
               $tenureMonths >= $this->min_tenure_months &&
               $tenureMonths <= $this->max_tenure_months &&
               $this->is_active;
    }

    /**
     * Calculate the EMI for a given loan amount and tenure.
     */
    public function calculateEMI(float $amount, int $tenureMonths): float
    {
        if (!$this->isEligible($amount, $tenureMonths)) {
            return 0;
        }

        $monthlyRate = $this->interest_rate / 12 / 100;
        
        if ($this->interest_type === self::INTEREST_TYPE_FLAT) {
            // Flat interest calculation
            $totalInterest = ($amount * $this->interest_rate * $tenureMonths) / 1200;
            return ($amount + $totalInterest) / $tenureMonths;
        } else {
            // Reducing balance interest calculation
            if ($monthlyRate === 0) {
                return $amount / $tenureMonths;
            }
            
            $emi = ($amount * $monthlyRate * pow(1 + $monthlyRate, $tenureMonths)) / 
                  (pow(1 + $monthlyRate, $tenureMonths) - 1);
                  
            return $emi;
        }
    }
}

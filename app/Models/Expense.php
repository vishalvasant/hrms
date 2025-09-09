<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Employee;
use App\Models\User;
use App\Models\ExpenseCategory;

class Expense extends Model
{
    use HasFactory, SoftDeletes;

    // Status constants
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    // Payment status constants
    public const PAYMENT_PENDING = 'pending';
    public const PAYMENT_PAID = 'paid';
    public const PAYMENT_FAILED = 'failed';

    // Billable status constants
    public const BILLABLE_BILLABLE = 'billable';
    public const BILLABLE_NON_BILLABLE = 'non_billable';
    public const BILLABLE_BILLED = 'billed';

    protected $fillable = [
        'expense_number',
        'employee_id',
        'category_id',
        'title',
        'description',
        'amount',
        'expense_date',
        'submission_date',
        'payment_status',
        'payment_method',
        'transaction_reference',
        'payment_date',
        'status',
        'approved_by',
        'approved_at',
        'approval_notes',
        'rejection_reason',
        'has_receipt',
        'receipt_path',
        'receipt_name',
        'receipt_mime_type',
        'project_name',
        'client_name',
        'is_billable_to_client',
        'billable_status',
        'invoice_id',
        'notes',
        'custom_fields',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'submission_date' => 'datetime',
        'payment_date' => 'datetime',
        'approved_at' => 'datetime',
        'amount' => 'decimal:2',
        'is_billable_to_client' => 'boolean',
        'has_receipt' => 'boolean',
        'custom_fields' => 'array',
    ];

    /**
     * Get the employee that owns the expense.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get the expense category.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    /**
     * Get the user who approved the expense.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
    
    /**
     * Get the formatted amount with currency symbol.
     */
    public function getFormattedAmountAttribute(): string
    {
        return '₹' . number_format($this->amount, 2);
    }
    
    /**
     * Check if the expense is pending approval.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
    
    /**
     * Check if the expense is approved.
     */
    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }
    
    /**
     * Check if the expense is rejected.
     */
    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    /**
     * Scope a query to only include pending expenses.
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope a query to only include approved expenses.
     */
    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * Scope a query to only include rejected expenses.
     */
    public function scopeRejected($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }
}

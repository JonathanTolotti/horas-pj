<?php

namespace App\Models;

use App\Observers\TimeEntryObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(TimeEntryObserver::class)]
class TimeEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'client_uuid',
        'project_id',
        'on_call_period_id',
        'invoice_id',
        'date',
        'start_time',
        'end_time',
        'hours',
        'description',
        'month_reference',
    ];

    protected $casts = [
        'date' => 'date',
        'hours' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function onCallPeriod(): BelongsTo
    {
        return $this->belongsTo(OnCallPeriod::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function taskNotes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TaskNote::class)->orderBy('created_at', 'asc');
    }

    public function isInvoiced(): bool
    {
        return !is_null($this->invoice_id);
    }

    public function scopeNotInvoiced($query)
    {
        return $query->whereNull('invoice_id');
    }

    public function scopeForMonth($query, string $monthReference, int $cycleDay = 1)
    {
        if ($cycleDay <= 1) {
            return $query->where('month_reference', $monthReference);
        }

        $dayStr = str_pad($cycleDay, 2, '0', STR_PAD_LEFT);
        $start = \Carbon\Carbon::parse($monthReference . '-' . $dayStr)->startOfDay();
        $end = $start->copy()->addMonthNoOverflow()->subDay()->endOfDay();

        return $query->whereBetween('date', [$start, $end]);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }
}

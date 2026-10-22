<?php

namespace App\Models;

use App\Models\Concerns\BelongsToService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;

class Order extends Model
{
    use BelongsToService;

    protected $hidden = ['request_id'];

    public const STATUSES = ['Waiting', 'In Progress', 'Waiting for Parts', 'Ready', 'Completed', 'Cancelled'];

    public function changeStatus(string $status): void
    {
        if ($status !== $this->status) {
            $this->completed_at = $status === 'Completed' ? now() : null;
        }
        $this->status = $status;
    }

    protected $fillable = [
        'vehicle_id',
        'client_id',
        'mileage',
        'car',
        'plate',
        'customer',
        'description',
        'customer_request',
        'status',
        'price',
    ];

    protected function casts(): array
    {
        return ['created_by' => 'integer', 'vehicle_id' => 'integer', 'client_id' => 'integer', 'mileage' => 'integer', 'completed_at' => 'datetime'];
    }

    public function pricingSummary(): array
    {
        $parts = $this->parts()->get(['purchase_price', 'customer_price']);
        $labours = $this->labours()->get(['customer_price']);
        $cents = static function ($amount): int {
            [$whole, $fraction] = explode('.', (string) $amount);

            return (int) $whole * 100 + (int) $fraction;
        };
        $partsTotal = $parts->sum(fn ($part) => $cents($part->customer_price));
        $purchase = $parts->sum(fn ($part) => $cents($part->purchase_price));
        $labourTotal = $labours->sum(fn ($labour) => $cents($labour->customer_price));
        $format = static fn (int $value): string => number_format($value / 100, 2, '.', '');

        return ['parts' => $format($partsTotal), 'labour' => $format($labourTotal),
            'purchase' => $format($purchase), 'parts_margin' => $format($partsTotal - $purchase),
            'total' => $format($partsTotal + $labourTotal)];
    }

    public function recalculatePrice(): void
    {
        if ($this->pricing_mode !== 'automatic') {
            return;
        }
        $total = $this->pricingSummary()['total'];
        if ((float) $total > 99999999.99) {
            throw ValidationException::withMessages(['customer_price' => 'The order total must not exceed 99999999.99.']);
        }
        $this->price = $total;
        $this->save();
    }

    public function appointment(): HasOne
    {
        return $this->hasOne(Appointment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(OrderAttachment::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class);
    }

    public function labours(): HasMany
    {
        return $this->hasMany(OrderLabour::class);
    }

    public function parts(): HasMany
    {
        return $this->hasMany(OrderPart::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}

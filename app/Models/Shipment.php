<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use App\Events\ShipmentStatusUpdated;
use App\Notifications\ShipmentStatusChanged;
use Database\Factories\ShipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'tracking_number', 'status'])]
class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::updated(function (Shipment $shipment): void {
            if ($shipment->wasChanged('status')) {
                ShipmentStatusUpdated::dispatch($shipment);
                $shipment->user->notify(new ShipmentStatusChanged($shipment));
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

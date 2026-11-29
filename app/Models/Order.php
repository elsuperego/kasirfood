<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'customer_name',
        'order_type',
        'table_number',
        'plaque_number',
        'table_no',
        'total_amount',
        'payment_method',
        'payment_reference',
        'payment_url',
        'idempotency_key',
        'va_number',
        'paid_at',
        'status',
    ];

    protected $casts = [
        'total_amount' => 'integer',
        'paid_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getOrderTypeLabelAttribute(): string
    {
        return $this->order_type === 'dine_in' ? 'Dine In' : 'Take Away';
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'cash' => 'Tunai (Kasir)',
            'edc' => 'EDC Kiosk (Kartu)',
            'va' => 'Virtual Account',
            default => 'DOKU (Online)',
        };
    }

    /**
     * Apakah pembayaran diselesaikan langsung di kiosk (tanpa gateway).
     */
    public function getIsManualPaymentAttribute(): bool
    {
        return in_array($this->payment_method, ['cash', 'edc'], true);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'paid' => 'Lunas',
            'preparing' => 'Sedang dimasak',
            'ready' => 'Siap diantar',
            'done' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => 'Menunggu Pembayaran',
        };
    }

    public function getQueueNumberAttribute(): string
    {
        return Str::afterLast($this->order_number, '-');
    }

    /**
     * Badge pengiriman untuk kitchen display.
     */
    public function getDeliveryBadgeAttribute(): string
    {
        if ($this->table_no !== null) {
            return 'MEJA '.$this->table_no;
        }

        if ($this->plaque_number !== null) {
            return 'PLANG '.$this->plaque_number;
        }

        return 'COUNTER';
    }
}

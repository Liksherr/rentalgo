<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleReturn extends Model
{
    use HasFactory;

    protected $fillable = [
        'rental_id', 'inspected_by', 'returned_at', 'condition', 'late_fee',
        'damage_fee', 'notes', 'inspection_photo_path',
    ];

    protected function casts(): array
    {
        return [
            'returned_at' => 'datetime',
            'late_fee' => 'decimal:2',
            'damage_fee' => 'decimal:2',
        ];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }
}

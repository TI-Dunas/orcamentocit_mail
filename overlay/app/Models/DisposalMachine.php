<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DisposalMachine extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'name',
        'description',
        'reason',
        'disposal_date',
        'created_by',
    ];

    protected $casts = [
        'disposal_date' => 'date',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

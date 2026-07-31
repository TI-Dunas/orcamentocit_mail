<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_name',
        'service',
        'value',
        'document_date',
        'approved',
        'original_filename',
        'selb_name',
    ];

    protected $casts = [
        'document_date' => 'date',
        'value' => 'decimal:2',
        'approved' => 'boolean',
    ];
}

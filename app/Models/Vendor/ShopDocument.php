<?php
// app/Models/Vendor/VendorDocument.php

namespace App\Models\Vendor;

use Illuminate\Database\Eloquent\Model;

class ShopDocument extends Model
{
    protected $table = 'shop_documents';

    protected $fillable = [
        'shop_id',
        'document_type',
        'document_name',
        'document_path',
        'document_number',
        'notes',
        'verification_status',
        'reviewed_at',
        'reviewed_by',
        'review_notes',
    ];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function getDocumentUrlAttribute()
    {
        return $this->document_path && auth('admin')->check() && auth('admin')->user()->can('approve_vendors') ? route('admin.verification-documents.download', $this->id) : null;
    }
}

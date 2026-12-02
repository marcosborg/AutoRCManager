<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VehicleInvoiceRecipient extends Model
{
    protected $fillable = ['vehicle_id', 'client_id', 'history'];
    protected $casts = ['history' => 'array'];

    public function client()
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }
}

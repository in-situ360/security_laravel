<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserBillingData extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user-billing-data';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'address',
        'email',
        'entity_identification',
        'city',
        'province',
        'zip_code',
        'user_id',
    ];

    /**
     * Get the user that owns the billing data.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

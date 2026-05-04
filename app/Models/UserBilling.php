<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserBilling extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'user-billings';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'pdf_url',
        'user_id',
        'title',
        'subtitle',
        'stripe_code'
    ];


    protected $appends=["thepdfurl"];

    public function getThePdfUrlAttribute($value)
    {
        if(!empty($this->attributes['pdf_url'])) {
            return url('storage/' . $this->attributes['pdf_url']);
        }
        return url('');
    }

    /**
     * Get the user that owns the billing.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

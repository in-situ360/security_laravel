<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Reporvalue;
use App\Models\User;

class Reporter extends Model
{
    use HasFactory;

    protected $table = "reporters";
    protected $primaryKey = "id";
    protected $guarded = ['id'];
    protected $fillable = ['user_id', 'user_reported_id', 'description'];

    // Relación muchos a muchos con Reporvalue usando la tabla pivote
    public function reporvalues()
    {
        return $this->belongsToMany(Reporvalue::class, 'reporter_reporvalue')
                    ->using(ReporterReporvalue::class)
                    ->withTimestamps();
    }

    // Relación uno a muchos (inversa) con el modelo User
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relación uno a muchos (inversa) con el usuario reportado
    public function reportedUser()
    {
        return $this->belongsTo(User::class, 'user_reported_id');
    }
}

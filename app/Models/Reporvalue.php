<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Reporter;

class Reporvalue extends Model
{
    use HasFactory;

    protected $table = "reporvalues";
    protected $primaryKey = "id";
    protected $guarded = ['id'];
    protected $fillable = ['value'];

    // Relación muchos a muchos con Reporter usando la tabla pivote
    public function reporters()
    {
        return $this->belongsToMany(Reporter::class, 'reporter_reporvalue')
                    ->using(ReporterReporvalue::class)
                    ->withTimestamps();
    }
}

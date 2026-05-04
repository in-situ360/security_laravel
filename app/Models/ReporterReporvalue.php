<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ReporterReporvalue extends Pivot
{
    use HasFactory;

    protected $table = 'reporter_reporvalue';
    protected $guarded = ['id'];
    protected $primaryKey = "id";

    // Si necesitas alguna lógica o campos extra en la tabla pivote, puedes definirla aquí
}

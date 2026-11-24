<?php
namespace App\Models;

use App\Enums\Especie;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Animal extends Model
{
    use HasUuids;

    protected $table = 'animales';
    protected $fillable = ['nombre', 'especie', 'racion_diaria', 'ultima_alimentacion'];
    protected $casts = [
        'especie' => Especie::class,
        'racion_diaria' => 'integer',
        'ultima_alimentacion' => 'date',
    ];
}
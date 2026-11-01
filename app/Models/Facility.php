<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property bool $is_filterable
 */
class Facility extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_filterable' => 'boolean'];
    }
}

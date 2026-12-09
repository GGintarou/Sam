<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $fillable = ['title', 'due_on', 'done'];

    protected function casts(): array
    {
        return ['due_on' => 'date:Y-m-d', 'done' => 'boolean'];
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\HasTrash;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Publisher extends Model
{
    use HasFactory, HasTrash;

    protected $fillable = ['name', 'city'];

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }
}

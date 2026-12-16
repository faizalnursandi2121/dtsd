<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name', 'uses_serial', 'uses_condition', 'uses_unit', 'uses_min_stock', 'uses_size', 'uses_photo', 'uses_status', 'sort_order'];
    protected $casts = [
        'uses_serial' => 'boolean', 'uses_condition' => 'boolean', 'uses_unit' => 'boolean',
        'uses_min_stock' => 'boolean', 'uses_size' => 'boolean', 'uses_photo' => 'boolean', 'uses_status' => 'boolean',
    ];

    public function subCategories()
    {
        return $this->hasMany(SubCategory::class);
    }
}

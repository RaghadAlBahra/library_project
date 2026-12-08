<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
#[Fillable(['title','author','category_id','stock','price','description'])]
class Book extends Model
{

protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'price' => 'decimal:2',
        ];
    }

    public function category(){
        return $this->belongsTo(Category::class);
    }

     public function favorites(){
        return $this->hasMany(Favorite::class);
    }

     public function fovoritedByUser(){
        return $this->belongsToMany(User::class,'favorites');
    }
}

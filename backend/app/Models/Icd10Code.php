<?php

namespace App\Models;

use Database\Factories\Icd10CodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name_id', 'name_en'])]
class Icd10Code extends Model
{
    /** @use HasFactory<Icd10CodeFactory> */
    use HasFactory;
}

<?php

namespace App\Models;

use Database\Factories\Icd10CodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name_id', 'name_en'])]
class Icd10Code extends Model
{
    /** @use HasFactory<Icd10CodeFactory> */
    use HasFactory;

    #[Scope]
    protected function matching(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $pattern = "%{$search}%";
        $query->where(function (Builder $query) use ($pattern): void {
            $query->where('code', 'like', $pattern)
                ->orWhere('name_id', 'like', $pattern)
                ->orWhere('name_en', 'like', $pattern);
        });
    }

    public function displayName(): string
    {
        return $this->name_id ?: ($this->name_en ?? '');
    }
}

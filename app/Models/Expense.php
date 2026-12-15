<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonInterface $spent_at
 */
#[Fillable(['category', 'amount', 'note', 'spent_at', 'user_id'])]
class Expense extends Model
{
    public const CATEGORIES = ['Rent', 'Salary', 'Utilities', 'Transport', 'Supplies', 'Maintenance', 'Other'];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'spent_at' => 'date:Y-m-d',
        ];
    }
}

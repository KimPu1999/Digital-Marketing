<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinanceVendor extends Model
{
    use SoftDeletes;

    protected $table = 'finance_vendors';

    protected $guarded = [];
}

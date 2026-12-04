<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['data_ordini', 'data_anagrafica'])]
#[Table(name: 'ordini')]
class Ordini extends Model
{
    //
}

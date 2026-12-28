<?php

namespace App\Http\Controllers\Backend;

use App\Models\Product\Product;
use JamstackVietnam\Core\Traits\HasCrudActions;
use Illuminate\Routing\Controller;

class ProductController extends Controller
{
    use HasCrudActions;
    public $model = Product::class;

    public $with = [
        'form' => ['posts'],
    ];

    private function getTable()
    {
        return 'Products/Products';
    }
}

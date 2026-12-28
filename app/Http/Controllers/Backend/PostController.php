<?php

namespace App\Http\Controllers\Backend;

use App\Models\Post\Post;
use Illuminate\Routing\Controller;
use App\Traits\HasCrudActions;

class PostController extends Controller
{
    use HasCrudActions;
    public $model = Post::class;

    public $with = [
        'form' => ['relatedPosts', 'products']
    ];

    private function beforeIndex($query)
    {
        return $query->where('type', 'POST')
            ->orderBy('id', 'DESC');
    }
}

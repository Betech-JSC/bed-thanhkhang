<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use JamstackVietnam\Sitemap\Sitemap;
use App\Models\Post\Post;
use App\Models\Post\PostCategory;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use App\Models\Policy\Policy;
use App\Models\Service;

class SitemapController extends Controller
{
    public function index()
    {
        $data = Sitemap::create()
            ->addStaticRoutes()
            ->add(Post::active()->get())
            ->add(PostCategory::active()->get())
            ->add(ProductCategory::active()->with(['translations', 'parent.translations', 'parent.parent.translations'])->get())
            ->add(Product::active()->get())
            ->add(Service::active()->get())
            ->add(Policy::active()->get())
            ->render();
        return $data;
    }
}

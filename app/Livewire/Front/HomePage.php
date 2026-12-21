<?php

namespace App\Livewire\Front;

use App\Models\Category;
use App\Models\SiteSetting;
use Livewire\Component;

class HomePage extends Component
{
    public function render()
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->withCount(['menuItems', 'extraItems'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $winterOn = (bool) config('cafe.winter_theme');
        $hasWinter = $winterOn && $categories->contains(fn ($c) => $c->is_winter);

        // الأقسام الشتوية تظهر فقط عند فتح البنر الشتوي (صفحة /winter)، لا مع باقي الأقسام
        if ($winterOn) {
            $categories = $categories->reject(fn ($c) => $c->is_winter)->values();
        }

        return view('livewire.front.home-page', [
            'categories' => $categories,
            'hero' => SiteSetting::hero('home'),
            'hasWinter' => $hasWinter,
        ])->layout('layouts.app');
    }
}

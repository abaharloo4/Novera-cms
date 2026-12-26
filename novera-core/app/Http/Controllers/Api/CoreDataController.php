<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Content\Models\Menu;
use App\Content\Models\Taxonomy;
use App\Core\Models\Setting;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class CoreDataController extends Controller
{
    // Settings — masked (encrypted values hidden)
    public function index(Request $request): Response
    {
        $scope = $request->query('scope', 'global');

        $settings = Setting::where('scope', $scope)->get()->map(function ($setting) {
            return [
                'key' => $setting->key,
                'type' => $setting->type,
                'value' => $setting->is_encrypted ? '***masked***' : $setting->value,
                'is_encrypted' => $setting->is_encrypted,
            ];
        });

        return response()->json(['data' => $settings]);
    }

    // Taxonomies
    public function taxonomies(Request $request): Response
    {
        $taxonomies = Taxonomy::all();

        return response()->json(['data' => $taxonomies]);
    }

    // Menus
    public function menus(Request $request): Response
    {
        $menus = Menu::with('items')->get();

        return response()->json(['data' => $menus]);
    }
}

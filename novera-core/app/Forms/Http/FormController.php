<?php

declare(strict_types=1);

namespace App\Forms\Http;

use App\Forms\Actions\FormService;
use App\Forms\Models\Form;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class FormController extends Controller
{
    public function submit(Request $request, string $slug, FormService $forms): JsonResponse|RedirectResponse
    {
        $form = Form::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();

        $forms->submit(
            form: $form,
            input: $request->all(),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'submitted',
                'message' => $form->success_message,
            ], 201);
        }

        return back()->with('success', $form->success_message);
    }
}

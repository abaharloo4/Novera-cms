<?php

declare(strict_types=1);

namespace App\PageBuilder\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\PageBuilder\Actions\TemplateLibraryService;
use App\PageBuilder\Models\BuilderTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;

final class TemplateLibraryController extends Controller
{
    public function __construct(
        private readonly TemplateLibraryService $templates,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorizeBuilder($request);

        $type = is_string($request->query('type')) ? $request->query('type') : null;
        $locale = is_string($request->query('locale')) ? $request->query('locale') : null;

        $items = $this->templates->list($type, $locale)->map(static fn (BuilderTemplate $tpl): array => [
            'id' => $tpl->id,
            'title' => $tpl->title,
            'type' => $tpl->type,
            'locale' => $tpl->locale,
            'schema_version' => $tpl->schema_version,
            'payload' => $tpl->json_payload,
        ])->values()->all();

        return response()->json(['items' => $items]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeBuilder($request);

        /** @var array{title: string, type: string, locale?: string, payload: array<string, mixed>} $validated */
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'type' => ['required', 'string', 'in:page,section,container'],
            'locale' => ['sometimes', 'string', 'max:10'],
            'payload' => ['required', 'array'],
        ]);

        $userId = $request->user()?->getAuthIdentifier();
        try {
            $tpl = $this->templates->save(
                title: $validated['title'],
                type: $validated['type'],
                payload: $validated['payload'],
                locale: $validated['locale'] ?? 'fa',
                authorId: is_numeric($userId) ? (int) $userId : null,
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'id' => $tpl->id,
            'title' => $tpl->title,
            'type' => $tpl->type,
            'locale' => $tpl->locale,
            'schema_version' => $tpl->schema_version,
            'payload' => $tpl->json_payload,
        ], 201);
    }

    public function export(Request $request, BuilderTemplate $template): Response
    {
        $this->authorizeBuilder($request);

        $json = $this->templates->exportJson($template);

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="novera-template-'.$template->id.'.json"',
        ]);
    }

    public function import(Request $request): JsonResponse
    {
        $this->authorizeBuilder($request);

        /** @var array{json: string} $validated */
        $validated = $request->validate([
            'json' => ['required', 'string'],
        ]);

        $userId = $request->user()?->getAuthIdentifier();
        try {
            $tpl = $this->templates->importJson(
                json: $validated['json'],
                authorId: is_numeric($userId) ? (int) $userId : null,
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'id' => $tpl->id,
            'title' => $tpl->title,
            'type' => $tpl->type,
            'locale' => $tpl->locale,
            'schema_version' => $tpl->schema_version,
            'payload' => $tpl->json_payload,
        ], 201);
    }

    public function destroy(Request $request, BuilderTemplate $template): JsonResponse
    {
        $this->authorizeBuilder($request);
        $template->delete();

        return response()->json(['status' => 'deleted']);
    }

    private function authorizeBuilder(Request $request): void
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermission('builder.edit'), 403);
    }
}

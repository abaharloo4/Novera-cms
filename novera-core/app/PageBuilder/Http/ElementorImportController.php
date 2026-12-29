<?php

declare(strict_types=1);

namespace App\PageBuilder\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\PageBuilder\Actions\DocumentService;
use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\ElementorJsonImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

final class ElementorImportController extends Controller
{
    public function __construct(
        private readonly BlockRegistry $blocks,
        private readonly DocumentService $documents,
    ) {}

    public function preview(Request $request): JsonResponse
    {
        $user = $this->authorizeBuilder($request);

        /** @var array{json: string, source_dir?: string} $validated */
        $validated = $request->validate([
            'json' => ['required', 'string'],
            'source_dir' => ['sometimes', 'string', 'in:rtl,ltr'],
        ]);

        $importer = new ElementorJsonImporter($this->blocks);
        try {
            $result = $importer->convert(
                input: $validated['json'],
                sourceDir: $validated['source_dir'] ?? 'rtl',
                allowCustomCss: $user->hasPermission('builder.publish'),
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'preview',
            'report' => $result['report'],
            'document' => $result['document'],
        ]);
    }

    public function import(Request $request): JsonResponse
    {
        $user = $this->authorizeBuilder($request);

        /** @var array{title: string, json: string, source_dir?: string, locale?: string} $validated */
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'json' => ['required', 'string'],
            'source_dir' => ['sometimes', 'string', 'in:rtl,ltr'],
            'locale' => ['sometimes', 'string', 'max:10'],
        ]);

        $importer = new ElementorJsonImporter($this->blocks);
        try {
            $result = $importer->convert(
                input: $validated['json'],
                sourceDir: $validated['source_dir'] ?? 'rtl',
                allowCustomCss: $user->hasPermission('builder.publish'),
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $authorId = $user->getAuthIdentifier();
        $document = $this->documents->createDocument(
            title: $validated['title'],
            docType: is_string($result['document']['type'] ?? null) ? $result['document']['type'] : 'page',
            locale: $validated['locale'] ?? 'fa',
            initialPayload: $result['document'],
            authorId: is_numeric($authorId) ? (int) $authorId : null,
        );

        return response()->json([
            'status' => 'draft',
            'document_id' => $document->id,
            'report' => $result['report'],
        ], 201);
    }

    private function authorizeBuilder(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermission('builder.edit'), 403);

        return $user;
    }
}

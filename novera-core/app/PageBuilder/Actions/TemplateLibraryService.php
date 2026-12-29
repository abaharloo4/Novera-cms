<?php

declare(strict_types=1);

namespace App\PageBuilder\Actions;

use App\PageBuilder\Domain\BlockRegistry;
use App\PageBuilder\Domain\DocumentSchemaValidator;
use App\PageBuilder\Models\BuilderTemplate;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use JsonException;

final class TemplateLibraryService
{
    public const int EXPORT_VERSION = 1;

    /** @var list<string> */
    private const array ALLOWED_TYPES = ['page', 'section', 'container'];

    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly DocumentSchemaValidator $validator,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function save(
        string $title,
        string $type,
        array $payload,
        string $locale = 'fa',
        ?int $authorId = null,
    ): BuilderTemplate {
        $safeTitle = trim($title);
        if ($safeTitle === '') {
            throw new InvalidArgumentException('Template title cannot be empty.');
        }

        if (! in_array($type, self::ALLOWED_TYPES, true)) {
            throw new InvalidArgumentException("Unsupported template type [{$type}].");
        }

        $validated = $this->validator->validate($payload, $this->registry);

        return BuilderTemplate::query()->create([
            'title' => mb_substr($safeTitle, 0, 190),
            'type' => $type,
            'locale' => $locale !== '' ? mb_substr($locale, 0, 10) : 'fa',
            'schema_version' => (int) $validated['schema_version'],
            'json_payload' => $validated,
            'author_id' => $authorId,
        ]);
    }

    /**
     * @return Collection<int, BuilderTemplate>
     */
    public function list(?string $type = null, ?string $locale = null): Collection
    {
        $query = BuilderTemplate::query()->orderByDesc('id');

        if ($type !== null && $type !== '') {
            $query->where('type', $type);
        }

        if ($locale !== null && $locale !== '') {
            $query->where('locale', $locale);
        }

        return $query->get();
    }

    public function exportJson(BuilderTemplate $template): string
    {
        return json_encode([
            'novera_template_version' => self::EXPORT_VERSION,
            'title' => $template->title,
            'type' => $template->type,
            'locale' => $template->locale,
            'payload' => $template->json_payload,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function importJson(string $json, ?int $authorId = null): BuilderTemplate
    {
        if (strlen($json) > DocumentSchemaValidator::MAX_BYTES) {
            throw new InvalidArgumentException('Template JSON exceeds maximum allowed size of 2MB.');
        }

        try {
            $decoded = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException('Invalid template JSON: '.$e->getMessage(), 0, $e);
        }

        if (! is_array($decoded) || ($decoded['novera_template_version'] ?? null) !== self::EXPORT_VERSION) {
            throw new InvalidArgumentException('Missing or unsupported novera_template_version.');
        }

        if (! is_string($decoded['title'] ?? null) || ! is_string($decoded['type'] ?? null) || ! is_array($decoded['payload'] ?? null)) {
            throw new InvalidArgumentException('Template envelope must include title, type, and payload.');
        }

        /** @var array<string, mixed> $payload */
        $payload = $decoded['payload'];
        $locale = is_string($decoded['locale'] ?? null) ? $decoded['locale'] : 'fa';

        return $this->save(
            title: $decoded['title'],
            type: $decoded['type'],
            payload: $payload,
            locale: $locale,
            authorId: $authorId,
        );
    }
}

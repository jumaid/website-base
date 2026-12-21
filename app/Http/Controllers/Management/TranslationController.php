<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Http\Requests\Management\TranslateContentRequest;
use App\Services\TranslationService;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * "Auto-translate" endpoint used by multilingual admin forms; returns suggestions that staff review before saving (OD-01).
 */
class TranslationController extends Controller
{
    public function __invoke(TranslateContentRequest $request, TranslationService $translationService): JsonResponse
    {
        /** @var array<string, string|null> $fields */
        $fields = $request->validated('fields');

        try {
            $translated = $translationService->translate(
                $fields,
                (string) $request->validated('source_locale'),
                (string) $request->validated('target_locale'),
            );
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['fields' => $translated]);
    }
}

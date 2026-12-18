<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\Translation;
use App\Models\TranslationKey;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LanguageController extends Controller
{
    public function publicLanguages(): JsonResponse
    {
        return response()->json(['data' => Language::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get()]);
    }

    public function publicTranslations(Request $request): JsonResponse
    {
        $language = Language::query()->where('code', $request->query('locale'))->where('is_active', true)->first()
            ?? Language::query()->where('is_default', true)->where('is_active', true)->first();
        if (! $language) {
            return response()->json(['data' => ['locale' => null, 'translations' => []]]);
        }

        $translationsQuery = Translation::query()->where('language_id', $language->getKey())
            ->whereNotNull('value')->where('value', '<>', '')
            ->with('translationKey:id,module,key,source_text');
        if ($request->filled('module')) {
            $translationsQuery->whereHas('translationKey', fn ($query) => $query->where('module', $request->query('module')));
        }
        $translations = $translationsQuery->get()
            ->mapWithKeys(fn (Translation $translation): array => [$translation->translationKey->source_text => $translation->value]);

        return response()->json(['data' => ['locale' => $language->code, 'translations' => $translations]]);
    }

    public function updatePreference(Request $request): JsonResponse
    {
        $validated = $request->validate(['locale' => ['required', 'string', 'exists:languages,code']]);
        abort_unless(Language::query()->where('code', $validated['locale'])->where('is_active', true)->exists(), 422, 'This language is not enabled.');
        $request->user()->forceFill(['preferred_locale' => $validated['locale']])->save();

        return response()->json(['message' => 'Language preference saved.', 'data' => ['locale' => $validated['locale']]]);
    }

    public function adminIndex(): JsonResponse
    {
        $languages = Language::query()->orderByDesc('is_default')->orderBy('name')->get();
        $keyCount = TranslationKey::query()->count();
        $languages->each(function (Language $language) use ($keyCount): void {
            $completed = Translation::query()->where('language_id', $language->getKey())->whereNotNull('value')->where('value', '<>', '')->count();
            $language->setAttribute('translation_keys_count', $keyCount);
            $language->setAttribute('completed_translations', $completed);
            $language->setAttribute('coverage', $keyCount === 0 ? 0 : round($completed * 100 / $keyCount, 1));
        });

        return response()->json(['data' => ['languages' => $languages, 'modules' => TranslationKey::query()->select('module')->distinct()->orderBy('module')->pluck('module'), 'key_count' => $keyCount]]);
    }

    public function storeLanguage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10', 'regex:/^[a-z]{2,3}(?:-[A-Z]{2})?$/', 'unique:languages,code'],
            'name' => ['required', 'string', 'max:100'], 'native_name' => ['required', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $language = Language::query()->create($validated + ['is_active' => true, 'is_default' => false]);

        return response()->json(['message' => 'Language added.', 'data' => $language], 201);
    }

    public function updateLanguage(Request $request, Language $language): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'], 'native_name' => ['sometimes', 'required', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        abort_if(array_key_exists('is_active', $validated) && ! $validated['is_active'] && ($language->is_default || Language::query()->where('is_active', true)->count() <= 1), 422, 'The default or last enabled language cannot be disabled.');
        $language->update($validated);

        return response()->json(['message' => 'Language updated.', 'data' => $language->fresh()]);
    }

    public function setDefault(Language $language): JsonResponse
    {
        abort_unless($language->is_active, 422, 'Enable this language before setting it as default.');
        DB::transaction(function () use ($language): void {
            Language::query()->where('is_default', true)->update(['is_default' => false]);
            $language->update(['is_default' => true]);
        });

        return response()->json(['message' => 'Default language updated.', 'data' => $language->fresh()]);
    }

    public function translations(Request $request): JsonResponse
    {
        $validated = $request->validate(['module' => ['sometimes', 'nullable', 'string', 'max:100'], 'search' => ['sometimes', 'nullable', 'string', 'max:190']]);
        $query = TranslationKey::query()->with(['translations.language:id,code,name,native_name,is_active,is_default']);
        if (! empty($validated['module'])) {
            $query->where('module', $validated['module']);
        }
        if (! empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(fn ($builder) => $builder->where('key', 'like', "%{$search}%")->orWhere('source_text', 'like', "%{$search}%"));
        }

        return response()->json(['data' => ['items' => $query->orderBy('module')->orderBy('key')->limit(500)->get(), 'languages' => Language::query()->where('is_active', true)->orderByDesc('is_default')->get(['id', 'code', 'name', 'native_name', 'is_default'])]]);
    }

    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate(['items' => ['required', 'array', 'max:1000'], 'items.*.module' => ['required', 'string', 'max:60'], 'items.*.key' => ['required', 'string', 'max:180'], 'items.*.source_text' => ['required', 'string', 'max:5000'], 'items.*.translations' => ['sometimes', 'array'], 'items.*.translations.*' => ['nullable', 'string', 'max:5000']]);
        $created = 0;
        DB::transaction(function () use ($validated, &$created): void {
            foreach ($validated['items'] as $item) {
                $key = TranslationKey::query()->firstOrCreate(['module' => $item['module'], 'key' => $item['key']], ['source_text' => $item['source_text']]);
                if ($key->wasRecentlyCreated) {
                    $created++;
                } elseif ($key->source_text !== $item['source_text']) {
                    $key->update(['source_text' => $item['source_text']]);
                }
                foreach ($item['translations'] ?? [] as $code => $value) {
                    $language = Language::query()->where('code', $code)->first();
                    if ($language && $value !== '') {
                        Translation::query()->firstOrCreate(
                            ['translation_key_id' => $key->getKey(), 'language_id' => $language->getKey()],
                            ['value' => $value],
                        );
                    }
                }
            }
        });

        return response()->json(['message' => 'Interface labels scanned.', 'data' => ['created' => $created, 'total' => count($validated['items'])]]);
    }

    public function saveTranslations(Request $request, TranslationKey $translationKey): JsonResponse
    {
        $validated = $request->validate(['translations' => ['required', 'array'], 'translations.*' => ['nullable', 'string', 'max:5000']]);
        $languages = Language::query()->whereIn('code', array_keys($validated['translations']))->pluck('id', 'code');
        DB::transaction(function () use ($validated, $languages, $translationKey): void {
            foreach ($languages as $code => $id) {
                Translation::query()->updateOrCreate(['translation_key_id' => $translationKey->getKey(), 'language_id' => $id], ['value' => $validated['translations'][$code] ?? null]);
            }
        });

        return response()->json(['message' => 'Translations saved.']);
    }
}

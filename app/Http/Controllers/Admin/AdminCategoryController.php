<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class AdminCategoryController extends AdminController
{
    public function index()
    {
        return $this->page('admin.categories.index', [
            'categories' => Category::withCount(['products', 'activeProducts'])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:500'],
            ...$this->translationRules(),
        ]);
        $data['slug'] = Category::generateSlug($data['name']);
        $translations = $data['translations'] ?? [];
        unset($data['translations']);
        DB::transaction(function () use ($data, $translations) {
            $category = Category::create($data);
            $this->saveTranslations($category, $translations);
        });

        return response()->json($this->savedData('Category added.'));
    }

    public function edit(Category $category)
    {
        $category->load('translations');
        return $this->page('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('categories', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:500'],
            ...$this->translationRules(),
        ]);

        if ($data['name'] !== $category->name) {
            $data['slug'] = Category::generateSlug($data['name'], $category->id);
        }

        $translations = $data['translations'] ?? [];
        unset($data['translations']);
        DB::transaction(function () use ($category, $data, $translations) {
            $category->update($data);
            $this->saveTranslations($category, $translations);
        });

        return response()->json($this->savedData('Category updated.', 'admin.categories'));
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return response()->json($this->savedData('Category removed. Its products were kept and are now uncategorised.'));
    }

    private function translationRules(): array
    {
        return [
            'translations' => ['sometimes', 'array'],
            'translations.en' => ['sometimes', 'array'],
            'translations.en.name' => ['nullable', 'required_with:translations.en.description', 'string', 'max:80'],
            'translations.en.description' => ['nullable', 'string', 'max:500'],
            'translations.ar' => ['sometimes', 'array'],
            'translations.ar.name' => ['nullable', 'required_with:translations.ar.description', 'string', 'max:80'],
            'translations.ar.description' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function saveTranslations(Category $category, array $translations): void
    {
        foreach (['en', 'ar'] as $locale) {
            $values = $translations[$locale] ?? [];
            if (filled($values['name'] ?? null)) {
                $category->translations()->updateOrCreate(['locale' => $locale], [
                    'name' => trim($values['name']),
                    'description' => $values['description'] ?? null,
                ]);
            }
        }
    }
}

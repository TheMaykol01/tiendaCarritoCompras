<?php

namespace App\Observers;

use App\Actions\BuildStoreSystemPrompt;
use App\Support\CatalogSemanticSearch;
use Illuminate\Database\Eloquent\Model;

/**
 * Clears assistant catalog caches whenever merchandise, stock, or categories change.
 */
final class InvalidateAssistantCatalogCacheObserver
{
    public function saved(Model $modelo): void
    {
        $this->limpiar();
    }

    public function deleted(Model $modelo): void
    {
        $this->limpiar();
    }

    private function limpiar(): void
    {
        BuildStoreSystemPrompt::limpiarCache();
        CatalogSemanticSearch::limpiarCache();
    }
}

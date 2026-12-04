<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EarlyWarningResource;
use App\Models\EarlyWarning;
use App\Models\EarlyWarningSource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EarlyWarningController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return EarlyWarningResource::collection(
            EarlyWarning::query()
                ->active()
                ->with('sourceMetadata')
                ->orderByDesc(EarlyWarningSource::query()
                    ->select('source_published_at')
                    ->whereColumn('early_warning_id', 'early_warnings.id'))
                ->orderByDesc('id')
                ->paginate(20),
        );
    }

    public function show(int $id): EarlyWarningResource
    {
        return new EarlyWarningResource(
            EarlyWarning::query()->active()->with('sourceMetadata')->findOrFail($id),
        );
    }
}

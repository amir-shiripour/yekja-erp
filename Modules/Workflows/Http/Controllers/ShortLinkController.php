<?php

namespace Modules\Workflows\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Schema;
use Modules\Workflows\Entities\WorkflowShortLink;

class ShortLinkController extends Controller
{
    public function redirect(string $code)
    {
        if (!Schema::hasTable('workflow_short_links')) {
            abort(404);
        }

        $link = WorkflowShortLink::query()
            ->where('code', $code)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->first();

        if (!$link) {
            abort(404);
        }

        $link->increment('clicks');

        return redirect()->away($link->target_url);
    }
}

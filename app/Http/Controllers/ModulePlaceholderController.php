<?php

namespace App\Http\Controllers;

use App\Enums\ModuleKey;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModulePlaceholderController extends Controller
{
    public function show(Request $request, string $module): View
    {
        $moduleKey = ModuleKey::tryFrom($module);
        abort_if(! $moduleKey || $moduleKey === ModuleKey::DASHBOARD, 404);

        abort_unless(
            $request->user()?->can($moduleKey->permission()),
            403,
            __('messages.unauthorized_module')
        );

        return view('modules.placeholder', [
            'moduleKey' => $moduleKey,
            'moduleTitle' => __($moduleKey->translationKey()),
        ]);
    }
}

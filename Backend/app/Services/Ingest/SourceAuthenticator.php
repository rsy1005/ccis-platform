<?php

namespace App\Services\Ingest;

use App\Models\SourceRegistry;

/**
 * 来源身份识别（基线详细设计 §7.1）。
 *
 * 来源只能由注册表识别，不接受入站载荷指定县域；
 * 凭据与来源一一绑定，凭据定位来源后再判断是否可用。
 */
class SourceAuthenticator
{
    public function findByCredential(string $credential): ?SourceRegistry
    {
        return SourceRegistry::query()
            ->where('credential', $credential)
            ->first();
    }
}

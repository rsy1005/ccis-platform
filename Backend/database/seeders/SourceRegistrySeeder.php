<?php

namespace Database\Seeders;

use App\Models\SourceRegistry;
use Illuminate\Database\Seeder;

/**
 * 来源注册种子。
 *
 * 与模拟器（simulator/internal/sources/registry.go）的 12 个契约族一一对应，
 * 凭据刻意保持一致，使模拟器无需额外配置即可对接。
 *
 * 注意：这里的凭据是明文演示值。生产中必须改为密钥管理下发，
 * 库内只存哈希与引用，不得明文落库。
 */
class SourceRegistrySeeder extends Seeder
{
    public function run(): void
    {
        $sources = [
            ['sim-120', 'CP-120-IN', '120 急救来源'],
            ['sim-his', 'CP-HIS-MPI', 'HIS/EMR/MPI 患者身份'],
            ['sim-lis', 'CP-LIS-OBS', 'LIS 检验'],
            ['sim-pacs', 'CP-PACS-IMG', 'PACS/RIS 影像摘要'],
            ['sim-nis', 'CP-NIS-ICU-OBS', 'NIS/ICU 临床观察'],
            ['sim-bedside', 'CP-BEDSIDE-TEL', '床旁设备遥测'],
            ['sim-vehicle', 'CP-VEHICLE-TEL', '车载遥测'],
            ['sim-notify', 'CP-NOTIFY', '消息通道'],
            ['sim-av', 'CP-AV', '音视频会话'],
            ['sim-regional', 'CP-REGIONAL', '区域平台'],
            ['sim-county', 'CP-COUNTY-DC', '县域到中心上送'],
            ['sim-center', 'CP-DC-RECEIPT', '中心回执与对账'],
        ];

        foreach ($sources as [$sourceSystemId, $contractId, $name]) {
            SourceRegistry::updateOrCreate(
                ['source_system_id' => $sourceSystemId],
                [
                    'county_id' => '510100',
                    'org_id' => 'ORG-ICU-001',
                    'source_type' => $name,
                    'contract_id' => $contractId,
                    'credential' => $sourceSystemId . '-cred-001',
                    'adapter_type' => 'MOCK',
                    'schema_version' => '1.0',
                    'enabled' => true,
                ]
            );
        }
    }
}

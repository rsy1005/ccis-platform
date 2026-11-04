<?php

namespace App\Services\EmergencyDispatch\Patient\Ocr;

/**
 * 身份证 OCR 模拟实现。
 *
 * 依据图片地址哈希生成稳定可复现的识别结果，
 * 供联调与前端表单回填联测使用；接入真实引擎后替换绑定即可。
 */
class MockIdCardOcrProvider implements OcrProvider
{
    /** 姓氏池 */
    private const SURNAMES = ['张', '李', '王', '刘', '陈', '杨', '赵', '黄', '周', '吴'];

    /** 名字池 */
    private const GIVEN_NAMES = ['伟', '芳', '秀英', '强', '静', '磊', '军', '敏', '杰', '丽华'];

    /** 地址池 */
    private const ADDRESSES = [
        '成都市武侯区人民南路三段 18 号',
        '成都市锦江区春熙路 28 号',
        '成都市青羊区青龙街 51 号',
        '成都市金牛区一环路北二段 9 号',
    ];

    public function recognizeIdCard(string $imageUrl): array
    {
        $seed = crc32(md5($imageUrl));
        $surname = self::SURNAMES[$seed % count(self::SURNAMES)];
        $given = self::GIVEN_NAMES[($seed >> 4) % count(self::GIVEN_NAMES)];
        $gender = ($seed >> 8) % 2 === 0 ? 'MALE' : 'FEMALE';
        $address = self::ADDRESSES[($seed >> 12) % count(self::ADDRESSES)];

        $year = 1950 + ($seed >> 16) % 60;
        $month = 1 + ($seed >> 22) % 12;
        $day = 1 + ($seed >> 26) % 28;

        // 6 位地区码 + 8 位出生日期 + 3 位顺序码 + 1 位校验位（模拟数据，不做校验算法）
        $idCardNo = sprintf('510107%04d%02d%02d%03d', $year % 10000, $month, $day, $seed % 1000);
        $idCardNo .= (string) (($seed >> 3) % 10);

        return [
            'result' => [
                'name' => $surname.$given,
                'gender' => $gender,
                'idCardNo' => $idCardNo,
                'address' => $address,
                'birthDate' => sprintf('%04d-%02d-%02d', $year, $month, $day),
            ],
            'confidence' => (float) (88 + ($seed % 120) / 10),
        ];
    }
}

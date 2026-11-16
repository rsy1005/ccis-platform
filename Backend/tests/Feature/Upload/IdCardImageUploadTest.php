<?php

namespace Tests\Feature\Upload;

use App\Models\SysFile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * 证件图片上传（POST /api/v1/uploads/id-card）的语义测试。
 *
 * 重点：返回 imageUrl 可直接作为 4.4.4 OCR 的 imageUrl 参数；
 * sys_file 主档登记（biz_type=ID_CARD、storage_key/url 唯一）；
 * 类型白名单与大小上限；OSS 用 fake，不触真实存储。
 */
class IdCardImageUploadTest extends TestCase
{
    use DatabaseTransactions;

    private const URI = '/api/v1/uploads/id-card';

    protected function setUp(): void
    {
        parent::setUp();

        // Storage::fake() 会先实例化真实 disk，再替换为 fake；
        // 这里给 OSS 填一组测试占位值，避免因缺少凭据在 fake 之前就抛异常。
        config([
            'filesystems.disks.oss.key' => 'test-key',
            'filesystems.disks.oss.secret' => 'test-secret',
            'filesystems.disks.oss.region' => 'test-region',
            'filesystems.disks.oss.bucket' => 'test-bucket',
            'filesystems.disks.oss.endpoint' => 'http://localhost',
            'filesystems.disks.oss.url' => 'https://eccis-platform.oss-cn-chengdu.aliyuncs.com',
        ]);
    }

    public function test_未登录_返回401(): void
    {
        // 不带 Authorization 头，走 auth:api 中间件 401
        $this->postJson(self::URI)->assertStatus(401);
    }

    public function test_缺少文件_返回422(): void
    {
        $this->postJson(self::URI, [], $this->authHeaders())
            ->assertStatus(422);
    }

    public function test_非图片类型_返回422(): void
    {
        Storage::fake('oss', ['url' => 'https://eccis-platform.oss-cn-chengdu.aliyuncs.com']);

        $this->post(
            self::URI,
            ['file' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')],
            $this->authHeaders(),
        )->assertStatus(422);
    }

    public function test_超过大小上限_返回422(): void
    {
        Storage::fake('oss', ['url' => 'https://eccis-platform.oss-cn-chengdu.aliyuncs.com']);

        $maxKilobytes = (int) config('project.upload.max_size_mb', 20) * 1024;

        $this->post(
            self::URI,
            ['file' => UploadedFile::fake()->image('id.jpg', 10, 10)->size($maxKilobytes + 1)],
            $this->authHeaders(),
        )->assertStatus(422);
    }

    public function test_上传成功_返回image_url并登记sys_file(): void
    {
        $disk = Storage::fake('oss', ['url' => 'https://eccis-platform.oss-cn-chengdu.aliyuncs.com']);

        $response = $this->post(
            self::URI,
            ['file' => UploadedFile::fake()->image('身份证.jpg')],
            $this->authHeaders(),
        );

        $response->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('msg', '上传成功');

        $data = $response->json('data');
        $this->assertArrayHasKey('imageUrl', $data);
        $this->assertMatchesRegularExpression('#^https?://#', $data['imageUrl']);
        $this->assertArrayHasKey('fileId', $data);

        // 主档登记：biz_type、storage_key、url
        $record = SysFile::query()->where('id', (int) $data['fileId'])->first();
        $this->assertNotNull($record);
        $this->assertSame('ID_CARD', $record->biz_type);
        $this->assertSame($data['imageUrl'], $record->url);
        $this->assertStringContainsString('ID_CARD/', $record->storage_key);
        $this->assertGreaterThan(0, $record->size_bytes);

        // 物理文件已落盘且可公开访问（OCR 服务经公网 URL 拉取）
        $this->assertTrue($disk->exists($record->storage_key));
        $this->assertSame('public', $disk->visibility($record->storage_key));
    }

    public function test_重复上传_每次独立登记(): void
    {
        Storage::fake('oss', ['url' => 'https://eccis-platform.oss-cn-chengdu.aliyuncs.com']);

        $first = $this->post(self::URI, ['file' => UploadedFile::fake()->image('a.jpg')], $this->authHeaders())->json('data');
        $second = $this->post(self::URI, ['file' => UploadedFile::fake()->image('b.jpg')], $this->authHeaders())->json('data');

        $this->assertNotSame($first['imageUrl'], $second['imageUrl']);
        $this->assertSame(2, SysFile::query()->whereIn('id', [$first['fileId'], $second['fileId']])->count());
    }
}

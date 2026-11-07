<?php

namespace Tests\Feature\Consultation;

use App\Models\CstConsultationHandover;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\Support\ConsultationFixtures;
use Tests\TestCase;

/**
 * 会诊定时任务。
 *
 * 两件事：应接单时限状态落库（供大屏与统计使用）、
 * 超时未处理的转交记录收敛为已过期（否则该会诊永远无法再次转交）。
 */
class ConsultationScheduledTaskTest extends TestCase
{
    use ConsultationFixtures;
    use DatabaseTransactions;

    public function test_时限状态任务按实时口径落库(): void
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $queue = $this->makeQueue($org, $dept, ['confirm_limit_minutes' => 30]);

        $normal = $this->ageConsultation($this->makeConsultation([
            'queue_id' => $queue->id,
            'assignment_status' => 'PENDING',
        ]), 10);

        $warning = $this->ageConsultation($this->makeConsultation([
            'queue_id' => $queue->id,
            'assignment_status' => 'PENDING',
        ]), 25);

        $overdue = $this->ageConsultation($this->makeConsultation([
            'queue_id' => $queue->id,
            'assignment_status' => 'PENDING',
        ]), 45);

        $this->artisan('consultation:sla-status')->assertSuccessful();

        $this->assertDatabaseHas('cst_consultation', ['id' => $normal->id, 'sla_status' => 'NORMAL']);
        $this->assertDatabaseHas('cst_consultation', ['id' => $warning->id, 'sla_status' => 'WARNING']);
        $this->assertDatabaseHas('cst_consultation', ['id' => $overdue->id, 'sla_status' => 'OVERDUE']);
    }

    public function test_时限状态任务不动已接单的会诊(): void
    {
        $org = $this->makeOrg();
        $dept = $this->makeDept($org);
        $queue = $this->makeQueue($org, $dept, ['confirm_limit_minutes' => 30]);
        $doctor = $this->makeUser();

        $accepted = $this->ageConsultation($this->makeConsultation([
            'queue_id' => $queue->id,
            'assignment_status' => 'ACCEPTED',
            'assignee_id' => $doctor->id,
            'assigned_at' => Carbon::now(),
            'sla_status' => 'NORMAL',
        ]), 45);

        $this->artisan('consultation:sla-status')->assertSuccessful();

        $this->assertDatabaseHas('cst_consultation', ['id' => $accepted->id, 'sla_status' => 'NORMAL']);
    }

    public function test_转交超时任务不处理未超时的记录(): void
    {
        $handover = CstConsultationHandover::query()->create([
            'consultation_id' => $this->makeConsultation()->id,
            'from_doctor_id' => $this->makeUser()->id,
            'to_doctor_id' => $this->makeUser()->id,
            'reason' => '未超时',
            'status' => 'PENDING',
            'created_by' => $this->makeUser()->id,
            'expires_at' => Carbon::now()->addMinutes(30),
        ]);

        $this->artisan('consultation:handover-expire')->assertSuccessful();

        $this->assertDatabaseHas('cst_consultation_handover', [
            'id' => $handover->id,
            'status' => 'PENDING',
        ]);
    }
}

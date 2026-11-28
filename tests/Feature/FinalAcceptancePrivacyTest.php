<?php
namespace Tests\Feature;

use Tests\TestCase;
use App\Models\{User, SystemNotification, AuditLog, PortalMessage, StudyPlan, Module};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Storage, Mail, DB};

class FinalAcceptancePrivacyTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(\Tests\Fixtures\PortalFixtures::class); Mail::fake(); }
    private function student(): User { return User::where('role_id',4)->firstOrFail(); }
    private function admin(): User { return User::where('role_id',1)->firstOrFail(); }

    public function test_alerts_and_activity_do_not_leak_to_other_users_even_admins(): void
    {
        $student=$this->student();$admin=$this->admin();
        $private=SystemNotification::create(['user_id'=>$student->id,'title'=>'Private Student Topic','message'=>'Confidential note','metadata'=>['secret'=>'not-for-api']]);
        DB::table('system_notifications')->insert(['role_target'=>'admin,admissions','title'=>'Legacy broadcast','message'=>'Retained, not delivered','created_at'=>now(),'updated_at'=>now()]);
        AuditLog::log($admin->id,'Private administrative event','Unrelated student document details');
        AuditLog::log($student->id,'My action','My own request');
        $own=$this->actingAs($student)->getJson('/notifications')->assertOk();
        $own->assertSee('Private Student Topic')->assertDontSee('Legacy broadcast')->assertDontSee('Unrelated student document details')->assertDontSee('not-for-api');
        $this->actingAs($admin)->getJson('/notifications')->assertDontSee('Private Student Topic')->assertDontSee('Legacy broadcast');
        $this->actingAs($admin)->postJson('/notifications/'.$private->id.'/read')->assertNotFound();
        $this->postJson('/notifications/mark-all-read')->assertOk();
        $this->assertNull($private->fresh()->read_at);
        $this->actingAs($student)->postJson('/notifications/'.$private->id.'/read')->assertOk();
        $this->assertNotNull($private->fresh()->read_at);
    }

    public function test_priority_order_and_unread_total_are_not_limited_to_fifty_rows(): void
    {
        $user=$this->student();
        $urgent=SystemNotification::create(['user_id'=>$user->id,'title'=>'Urgent earlier','message'=>'Action','priority'=>'urgent']);
        $high=SystemNotification::create(['user_id'=>$user->id,'title'=>'High earlier','message'=>'Action','priority'=>'high']);
        for($i=0;$i<53;$i++) SystemNotification::create(['user_id'=>$user->id,'title'=>'Normal '.$i,'message'=>'Info']);
        $r=$this->actingAs($user)->getJson('/notifications')->assertOk()->assertJsonPath('unread_count',55);
        $this->assertCount(50,$r->json('notifications'));
        $urgentOnly=$this->getJson('/notifications?priority=urgent')->assertOk()->assertJsonPath('unread_count',55);
        $this->assertCount(1,$urgentOnly->json('notifications'));
        $this->getJson('/notifications?priority=bogus')->assertUnprocessable();
        $r->assertJsonPath('notifications.0.id',$urgent->id)->assertJsonPath('notifications.1.id',$high->id);
        $this->postJson('/notifications/mark-all-read')->assertOk();
        $this->getJson('/notifications')->assertJsonPath('unread_count',0);
    }

    public function test_private_messages_only_reach_the_chosen_recipient_and_can_be_replied_to(): void
    {
        $student=$this->student();$admin=$this->admin();
        $this->actingAs($student)->post('/messages',['recipient_id'=>$admin->id,'subject'=>'Plan question','body'=>'Private body <script>alert(1)</script>','priority'=>'high'])->assertRedirect();
        $message=PortalMessage::firstOrFail();
        $this->assertSame($admin->id,$message->recipient_id);
        $this->assertDatabaseHas('system_notifications',['user_id'=>$admin->id,'type'=>'private_message','priority'=>'high']);
        $this->assertSame(1,SystemNotification::where('type','private_message')->count());
        $this->assertStringNotContainsString('Private body',AuditLog::where('action','Sent Private Message')->first()->description);
        $this->actingAs($admin)->get('/messages?thread='.$message->thread_id)->assertOk()->assertSee('&lt;script&gt;',false)->assertDontSee('<script>alert(1)</script>',false);
        $this->assertNull($message->fresh()->read_at); // Viewing a GET does not acknowledge messages.
        $this->post('/messages/'.$message->thread_id.'/read')->assertRedirect();
        $this->assertNotNull($message->fresh()->read_at);
        $this->post('/messages',['recipient_id'=>$student->id,'subject'=>'Ignored alternate subject','body'=>'Reply inside portal','priority'=>'normal','thread_id'=>$message->thread_id])->assertRedirect();
        $this->assertSame(2,PortalMessage::where('thread_id',$message->thread_id)->count());
        $this->assertSame('Plan question',PortalMessage::latest('id')->first()->subject);
        Mail::assertNothingOutgoing();
    }

    public function test_unrelated_user_cannot_open_read_or_inject_a_reply_into_a_thread(): void
    {
        $student=$this->student();$admin=$this->admin();$other=User::where('role_id',4)->where('id','!=',$student->id)->firstOrFail();
        $this->actingAs($student)->post('/messages',['recipient_id'=>$admin->id,'subject'=>'Confidential thread','body'=>'For admin only','priority'=>'normal']);
        $message=PortalMessage::firstOrFail();
        $this->actingAs($other)->get('/messages?thread='.$message->thread_id)->assertNotFound();
        $this->post('/messages/'.$message->thread_id.'/read')->assertNotFound();
        $this->post('/messages',['recipient_id'=>$admin->id,'subject'=>'Injected','body'=>'Not a participant','priority'=>'normal','thread_id'=>$message->thread_id])->assertNotFound();
        $this->assertSame(1,PortalMessage::count());
    }

    public function test_contact_permissions_and_staff_only_urgent_are_enforced_server_side(): void
    {
        $student=$this->student();$other=User::where('role_id',4)->where('id','!=',$student->id)->firstOrFail();
        $lecturer=User::where('role_id',3)->firstOrFail();
        foreach([$other,$lecturer] as $recipient) $this->actingAs($student)->post('/messages',['recipient_id'=>$recipient->id,'subject'=>'Unauthorized','body'=>'Not eligible','priority'=>'normal'])->assertForbidden();
        $this->post('/messages',['recipient_id'=>$this->admin()->id,'subject'=>'Urgent attempt','body'=>'Staff only','priority'=>'urgent'])->assertForbidden();
        $student->update(['assigned_pic_id'=>$lecturer->id]);
        $this->post('/messages',['recipient_id'=>$lecturer->id,'subject'=>'Assigned PIC question','body'=>'Please review my plan','priority'=>'high'])->assertRedirect();
        $this->assertSame(1,PortalMessage::count());
    }

    public function test_message_recipient_cannot_be_swapped_into_an_existing_thread(): void
    {
        $admin=$this->admin();$student=$this->student();$other=User::where('role_id',4)->where('id','!=',$student->id)->firstOrFail();
        $this->actingAs($admin)->post('/messages',['recipient_id'=>$student->id,'subject'=>'Only this pair','body'=>'One person','priority'=>'urgent']);
        $message=PortalMessage::firstOrFail();
        $this->post('/messages',['recipient_id'=>$other->id,'thread_id'=>$message->thread_id,'subject'=>'Changed pair','body'=>'Blocked','priority'=>'normal'])->assertForbidden();
        $this->assertSame(1,PortalMessage::count());
    }

    public function test_documents_require_sign_in_and_the_correct_owner_or_authorized_staff(): void
    {
        Storage::fake('public');Storage::disk('public')->put('registrations/private-proof.pdf','private evidence');
        $student=$this->student();$student->update(['registration_file'=>'registrations/private-proof.pdf']);
        $other=User::where('role_id',4)->where('id','!=',$student->id)->firstOrFail();
        $this->get('/storage/registrations/private-proof.pdf')->assertRedirect('/login');
        $this->actingAs($other)->get('/storage/registrations/private-proof.pdf')->assertNotFound();
        $this->actingAs($student)->get('/storage/registrations/private-proof.pdf')->assertDownload('private-proof.pdf')->assertHeader('X-Content-Type-Options','nosniff');
        $this->actingAs($this->admin())->get('/storage/registrations/private-proof.pdf')->assertDownload();
    }

    public function test_unlinking_and_reverting_a_plan_retains_its_module_links(): void
    {
        $plan=StudyPlan::firstOrFail();$module=$plan->modules->first();
        $plan->unlinkModule($module->id);
        $this->assertDatabaseHas('study_plan_module',['study_plan_id'=>$plan->id,'module_id'=>$module->id]);
        $this->assertNotNull(DB::table('study_plan_module')->where('study_plan_id',$plan->id)->where('module_id',$module->id)->value('deleted_at'));
        $this->assertFalse($plan->modules()->where('modules.id',$module->id)->exists());
        $plan->linkModule($module->id,['semester_no'=>2]);
        $this->assertTrue($plan->modules()->where('modules.id',$module->id)->exists());
        $plan->replaceModules([]);
        $this->assertDatabaseHas('study_plan_module',['study_plan_id'=>$plan->id,'module_id'=>$module->id]);
        $this->assertSame(0,$plan->modules()->count());
    }

    public function test_batch_approval_cannot_bypass_missing_ct_evidence_or_partially_approve(): void
    {
        Storage::fake('public');$pd=User::where('role_id',2)->firstOrFail();
        $students=User::where('role_id',4)->take(2)->get();
        foreach($students as $student)$student->update(['student_type'=>'Credit Transfer','credit_transfer_status'=>'pending','credit_transfer_file'=>null]);
        $this->actingAs($pd)->postJson('/pd/batch-approvals',['student_ids'=>$students->pluck('id')->all(),'action'=>'approve'])->assertUnprocessable();
        foreach($students as $student)$this->assertSame('pending',$student->fresh()->credit_transfer_status);
        $this->postJson('/pd/student/'.$students[0]->id.'/approve-credit-transfer')->assertUnprocessable();
    }

    public function test_officer_cannot_create_an_admin_or_change_protected_admin_roles(): void
    {
        $officer=User::factory()->create(['role_id'=>5]);$admin=$this->admin();
        $this->actingAs($officer)->postJson('/officer/subaccount',['name'=>'Elevated','email'=>'elevated@example.test','password'=>'Strong!Example2026','role_id'=>1])->assertUnprocessable();
        $this->postJson('/officer/user/'.$admin->id.'/assign-role',['role_id'=>3])->assertForbidden();
        $this->postJson('/officer/user/'.$officer->id.'/assign-role',['role_id'=>1])->assertForbidden();
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_academic_designation_is_explicit_and_staff_profile_fields_can_be_saved(): void
    {
        $staff=User::where('role_id',3)->firstOrFail();
        $this->actingAs($this->admin())->postJson('/admin/lecturer/'.$staff->id.'/update',[
            'name'=>'Alex Morgan','email'=>'alex.morgan@example.test','role_id'=>2,'staff_position'=>'dean',
        ])->assertRedirect();
        $this->assertTrue($staff->fresh()->isDean());
        $this->assertSame('Alex Morgan',$staff->fresh()->name);
        $this->postJson('/admin/lecturer/'.$staff->id.'/update',[
            'name'=>'Dean is merely a name','email'=>'dean-word@example.test','role_id'=>2,'staff_position'=>'pd',
        ])->assertRedirect();
        $this->assertFalse($staff->fresh()->isDean());
        $this->assertTrue($staff->fresh()->isPD());
        $this->assertDatabaseHas('audit_logs',['user_id'=>$this->admin()->id,'action'=>'Updated Lecturer Profile']);
        $this->get('/admin/dashboard?view=staff')->assertOk()->assertSee('drawer-staff-edit-name')->assertSee('drawer-staff-edit-email')->assertSee('drawer-staff-position');
    }

    public function test_another_administrator_cannot_read_an_unrelated_private_thread(): void
    {
        $student=$this->student();$admin=$this->admin();$outsider=User::factory()->create(['role_id'=>1]);
        $this->actingAs($student)->post('/messages',['recipient_id'=>$admin->id,'subject'=>'Only addressed admin','body'=>'Private','priority'=>'normal']);
        $message=PortalMessage::firstOrFail();
        $this->actingAs($outsider)->get('/messages?thread='.$message->thread_id)->assertNotFound();
        $this->getJson('/notifications')->assertDontSee('Only addressed admin');
    }

    public function test_private_message_history_is_paginated_without_acknowledging_unseen_messages(): void
    {
        $student=$this->student();$admin=$this->admin();$thread=(string)\Illuminate\Support\Str::uuid();
        for($i=0;$i<51;$i++) PortalMessage::create(['thread_id'=>$thread,'sender_id'=>$student->id,'recipient_id'=>$admin->id,'subject'=>'History test','body'=>$i===0?'Earliest retained message':'Later message '.$i,'priority'=>'normal']);
        $this->actingAs($admin)->get('/messages?thread='.$thread)->assertOk()->assertSee('Earlier messages')->assertSee('message_page=2',false)->assertDontSee('Earliest retained message');
        $this->get('/messages?thread='.$thread.'&message_page=2')->assertOk()->assertSee('Earliest retained message')->assertSee('Newer messages');
        $this->assertSame(51,PortalMessage::whereNull('read_at')->count());
    }
}

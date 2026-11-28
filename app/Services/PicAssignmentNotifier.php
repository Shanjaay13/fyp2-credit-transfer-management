<?php

namespace App\Services;

use App\Models\{User, SystemNotification, AuditLog};
use Illuminate\Support\Facades\{Auth, Mail, Log};

class PicAssignmentNotifier
{
    public function notify(User $student, int $picId): bool
    {
        $officer = Auth::user();
        $pic = User::find($picId);
        if (!$pic) return false;

        // 1. System Notification to PIC
        SystemNotification::create([
            'user_id' => $pic->id,
            'actor_id' => $officer->id,
            'title' => 'Credit Transfer Review Assigned',
            'message' => "Staff member {$officer->name} assigned you as PIC to evaluate Credit Transfer for student {$student->name} ({$student->student_id}, {$student->program_code}).",
            'type' => 'credit_transfer',
            'action_url' => $pic->isDeanPD() ? route('pd.student-profile', $student->id) : route('lecturer.student-detail', $student->id),
            'metadata' => [
                'student_id' => $student->id,
                'student_matric' => $student->student_id,
                'student_name' => $student->name,
                'assigned_by' => $officer->name,
            ]
        ]);

        // 2. Private assignment receipt for the assigning officer
        SystemNotification::create([
            'user_id' => $officer->id,
            'actor_id' => $officer->id,
            'title' => 'Credit Transfer PIC Assigned by Staff member',
            'message' => "Staff member {$officer->name} assigned {$pic->name} to evaluate Credit Transfer for {$student->name} ({$student->student_id}).",
            'type' => 'officer_action',
            'metadata' => [
                'student_id' => $student->id,
                'pic_id' => $pic->id,
                'pic_name' => $pic->name,
                'officer_name' => $officer->name,
            ]
        ]);

        // 3. Send email to the PIC
        $delivered = false;
        try {
            OutboundMail::assertDeliverable();
            Mail::raw(
                "Dear {$pic->name},\n\n" .
                "You have been assigned as the Person In Charge (PIC) by Staff member {$officer->name} " .
                "to evaluate the Credit Transfer dossier for student {$student->name} (Matric: {$student->student_id}, Program: {$student->program_code}).\n\n" .
                "Student Intake: {$student->intake_semester} ({$student->intake_type})\n" .
                "Payment Status: " . ucfirst($student->payment_status ?? 'Paid') . "\n\n" .
                "Please sign in to Academic Lobby to inspect the uploaded credit transfer documents and prepare the proposed study plan.\n\n" .
                "Regards,\nAcademic Administration Office\nAcademic Lobby System",
                function ($message) use ($pic, $student) {
                    $message->to($pic->email)
                            ->subject("Credit Transfer Assignment: {$student->name} ({$student->student_id})");
                }
            );
            $delivered = true;
        } catch (\Throwable $e) {
            Log::warning("PIC assignment email failed.", ['exception' => get_class($e)]);
            session()->flash('warning', 'The assignment was saved and an in-app notification was created. The email could not be sent; check university SMTP settings.');
        }

        // 4. Log in Audit Trail
        AuditLog::create([
            'user_id' => $officer->id,
            'action' => 'Assigned Credit Transfer PIC',
            'description' => "Staff member {$officer->name} assigned {$pic->name} to review Credit Transfer for {$student->name} ({$student->student_id}). In-app notification created. Email status: " . ($delivered ? "accepted by mail server" : "failed") . ".",
            'ip_address' => request()->ip()
        ]);

        return $delivered;
    }
}

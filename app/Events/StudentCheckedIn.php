<?php

namespace App\Events;

use App\Models\Attendance;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StudentCheckedIn implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param Attendance $attendance
     */
    public function __construct(public Attendance $attendance)
    {
        // Talaba ismini oldindan yuklab olamiz
        $this->attendance->load('student:id,name');
    }

    /**
     * Qaysi kanalga xabar yuborish (Adminlar uchun maxsus kanal)
     */
    public function broadcastOn(): array
    {
        // Har bir tashkilotning o'z kanali bo'ladi (xavfsizlik uchun)
        return [
            new PrivateChannel('organization.' . $this->attendance->student->organization_id)
        ];
    }

    /**
     * Frontendga qanday ma'lumot yuborish
     */
    public function broadcastWith(): array
    {
        return [
            'student_name' => $this->attendance->student->name,
            'time' => $this->attendance->created_at->format('H:i'),
            'group_id' => $this->attendance->group_id,
        ];
    }
}

<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\AttendanceReminderNotification;
use App\Services\ExpoNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendAttendanceReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-attendance-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Talabalarga davomatdan o\'tish haqida bildirishnomalar yuborish (09:00 va 16:00)';

    /**
     * Execute the console command.
     */
    public function handle(ExpoNotificationService $pushService)
    {
        $today = Carbon::today();
        
        // Yakshanba kuni xabar yubormaymiz
        if ($today->isSunday()) {
            $this->info('Bugun yakshanba. Bildirishnomalar yuborilmadi.');
            return;
        }

        $now = Carbon::now();
        $type = $now->hour < 12 ? 'check-in' : 'check-out';

        $this->info("Bildirishnomalar yuborish boshlandi: Type = $type");

        // Hozirgi kunda amaliyoti faol bo'lgan talabalar (Guruhining amaliyot davri ichida)
        $students = User::where('role', User::ROLE_STUDENT)
            ->whereHas('group', function ($query) use ($today) {
                $query->whereDate('start_date', '<=', $today)
                      ->whereDate('end_date', '>=', $today);
            })
            ->get();

        if ($students->isEmpty()) {
            $this->warn('Hozirda amaliyotda bo\'lgan talabalar topilmadi.');
            return;
        }

        foreach ($students as $student) {
            // 1. Email yuborish
            $student->notify(new AttendanceReminderNotification($type));

            // 2. Push yuborish (agar token bo'lsa)
            if ($student->expo_push_token) {
                $notification = new AttendanceReminderNotification($type);
                $pushData = $notification->toPush($student);
                
                $pushService->send(
                    $pushData['to'],
                    $pushData['title'],
                    $pushData['body'],
                    $pushData['data']
                );
            }
        }

        $this->info(count($students) . ' nafar talabaga bildirishnomalar yuborildi.');
    }
}

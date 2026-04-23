<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class SendReportReminder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-report-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sends push notifications to students who have not yet submitted their daily report.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Finding students who haven\'t submitted a report today...');

        $students = User::where('role', User::ROLE_STUDENT)
            ->whereNotNull('expo_push_token')
            ->whereDoesntHave('activityLogs', function ($query) {
                $query->whereDate('created_at', Carbon::today());
            })
            ->get();

        if ($students->isEmpty()) {
            $this->info('No students found to notify.');
            return 0;
        }

        $this->info('Sending notifications to ' . $students->count() . ' students.');

        $notifications = $students->map(function ($student) {
            return [
                'to' => $student->expo_push_token,
                'title' => 'Eslatma! 📝',
                'body' => 'Kech bo\'ldi! Kundalik hisobotingizni topshirishni unutmang.',
                'data' => ['url' => '/(tabs)/tasks'],
                'sound' => 'default',
            ];
        })->toArray();

        // Expo allows up to 100 notifications per request
        $chunks = array_chunk($notifications, 100);

        foreach ($chunks as $chunk) {
            try {
                $response = Http::post('https://exp.host/--/api/v2/push/send', $chunk);
                
                if ($response->successful()) {
                    $this->info('Successfully sent a chunk of notifications.');
                } else {
                    $this->error('Failed to send a chunk: ' . $response->body());
                }
            } catch (\Exception $e) {
                $this->error('Error sending notifications: ' . $e->getMessage());
            }
        }

        $this->info('Finished sending reminders.');
        return 0;
    }
}

<?php

namespace App\Notifications;

use App\Services\ExpoNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AttendanceReminderNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        protected string $type // 'check-in' yoki 'check-out'
    ) {
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->type === 'check-in' ? 'Davomatdan o\'tish vaqti keldi' : 'Ish kunini yakunlash vaqti keldi';
        $message = $this->type === 'check-in' 
            ? 'Bugungi amaliyotingizni boshlash uchun davomatdan o\'tishni unutmang (09:00).' 
            : 'Bugungi ish kuni yakunlandi. Davomatdan o\'tishni unutmang (16:00).';

        return (new MailMessage)
                    ->subject($title)
                    ->greeting('Salom, ' . $notifiable->name . '!')
                    ->line($message)
                    ->action('Ilovaga o\'tish', url('/'))
                    ->line('Amaliyotingizda muvaffaqiyatlar tilaymiz!');
    }

    /**
     * Ma'lumotlar bazasida saqlanadigan ma'lumotlar
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type,
            'title' => $this->type === 'check-in' ? 'Davomatdan o\'tish vaqti keldi (09:00)' : 'Ish kunini yakunlash vaqti keldi (16:00)',
            'message' => $this->type === 'check-in' 
                ? 'Amaliyotni boshlash uchun davomatdan o\'tishni unutmang.' 
                : 'Ish kuni yakunlandi. Davomat ko\'rsatkichlarini yopish uchun belgilashni unutmang.',
        ];
    }

    /**
     * Push bildirishnoma ma'lumotlari (Custom metod)
     */
    public function toPush(object $notifiable): array
    {
        return [
            'to' => $notifiable->expo_push_token,
            'title' => $this->type === 'check-in' ? 'Davomat (09:00)' : 'Davomat (16:00)',
            'body' => $this->type === 'check-in' 
                ? 'Amaliyotni boshlash vaqti keldi. Davomatdan o\'tishni unutmang!' 
                : 'Ish kuni yakunlandi. Davomatdan o\'tishni unutmang!',
            'data' => ['type' => $this->type]
        ];
    }
}

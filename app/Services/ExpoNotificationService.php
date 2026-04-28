<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExpoNotificationService
{
    /**
     * Expo API orqali Push bildirishnomalarini yuborish
     *
     * @param array|string $to Expo Push Token(lar)
     * @param string $title Sarlavha
     * @param string $body Matn
     * @param array $data Qo'shimcha ma'lumotlar
     * @return bool
     */
    public function send(array|string $to, string $title, string $body, array $data = []): bool
    {
        $recipients = is_array($to) ? $to : [$to];
        
        // Bo'sh tokenlarni filtrlaymiz
        $recipients = array_filter($recipients);
        
        if (empty($recipients)) {
            return false;
        }

        $messages = [];
        foreach ($recipients as $token) {
            $messages[] = [
                'to' => $token,
                'title' => $title,
                'body' => $body,
                'data' => $data,
                'sound' => 'default',
            ];
        }

        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'Accept-encoding' => 'gzip, deflate',
                'Content-Type' => 'application/json',
            ])->post('https://exp.host/--/api/v2/push/send', $messages);

            if ($response->successful()) {
                return true;
            }

            Log::error('Expo Push Error: ' . $response->body());
            return false;
        } catch (\Exception $e) {
            Log::error('Expo Push Exception: ' . $e->getMessage());
            return false;
        }
    }
}

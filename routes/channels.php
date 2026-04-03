<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Bu yerda ilovangiz qo'llab-quvvatlaydigan barcha real-vaqtda xabar berish 
| kanallarini ro'yxatdan o'tkazasiz. Har bir kanal uchun foydalanuvchi 
| ruxsatini tekshiruvchi mantiq (Authorization Callback) yoziladi.
|
*/

/**
 * 1. Tashkilot (Universitet/Korxona) darajasidagi maxsus kanal.
 * Faqat shu tashkilotning Admini yoki Supervisori o'z xodimlarining/talabalarining
 * check-in xabarlarini ko'ra oladi.
 */
Broadcast::channel('organization.{orgId}', function (User $user, $orgId) {
    // Shart 1: Foydalanuvchi faqat o'z tashkilotiga tegishli kanalga ulana oladi
    // Shart 2: Faqat boshqaruvchi rollar (admin yoki supervisor) ruxsatga ega
    return (int) $user->organization_id === (int) $orgId
        && in_array($user->role, ['admin', 'supervisor']);
});

/**
 * 2. Foydalanuvchining shaxsiy kanali (Private).
 * Faqat foydalanuvchining o'ziga tegishli bildirishnomalar uchun (masalan: 
 * "Hisobotingiz qabul qilindi" kabi tizimli xabarlar).
 */
Broadcast::channel('App.Models.User.{id}', function (User $user, $id) {
    return (int) $user->id === (int) $id;
});

/**
 * 3. Guruh kanali (Ixtiyoriy).
 * Agar supervisor faqat o'ziga biriktirilgan guruhni eshitmoqchi bo'lsa.
 */
Broadcast::channel('group.{groupId}', function (User $user, $groupId) {
    // Supervisor o'ziga tegishli guruhni tekshiradi
    if ($user->role === 'supervisor') {
        return (int) $user->group_id === (int) $groupId;
    }

    // Admin barcha guruhlarni ko'ra oladi
    return $user->role === 'admin' && (int) $user->organization_id !== null;
});
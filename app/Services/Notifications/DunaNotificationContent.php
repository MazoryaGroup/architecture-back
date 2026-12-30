<?php


namespace App\Services\Notifications;

use InvalidArgumentException;

class DunaNotificationContent
{
    public static function email(
        string $eventCode,
        string $language,
        string $name
    ): array
    {

        $locale = $language === 'en' ? 'en' : 'fa';

        $events = [

            'welcome' => [
                'fa' => [
                    'به Duna Design خوش آمدید',
                    'حساب کاربری شما ایجاد شد. اکنون می‌توانید مسیر طراحی فضای دلخواه خود را آغاز کنید.',
                ],
                'en' => [
                    'Welcome to Duna Design',
                    'Your account is ready. Start your journey toward designing your ideal space.',
                ],
            ],

            'subscription_purchased' => [
                'fa' => [
                    'خرید اشتراک موفق',
                    'خرید اشتراک شما با موفقیت ثبت شد.',
                ],
                'en' => [
                    'Subscription Purchased',
                    'Your subscription purchase has been successfully recorded.',
                ],
            ],

            'subscription_changed' => [
                'fa' => [
                    'تغییر اشتراک',
                    'تغییرات اشتراک شما با موفقیت ثبت شد.',
                ],
                'en' => [
                    'Subscription Updated',
                    'Your subscription has been successfully updated.',
                ],
            ],

            'subscription_expiring' => [
                'fa' => [
                    'یادآوری پایان اشتراک',
                    'اشتراک شما به زمان انقضا نزدیک شده است.',
                ],
                'en' => [
                    'Subscription Expiring Soon',
                    'Your subscription is approaching its expiration date.',
                ],
            ],

            'ai_analysis_completed' => [
                'fa' => [
                    'تحلیل طراحی شما آماده است',
                    'تحلیل هوشمند پروژه شما تکمیل شده و آماده مشاهده است.',
                ],
                'en' => [
                    'Your Design Analysis Is Ready',
                    'Your AI-powered project analysis is complete and ready to review.',
                ],
            ],

            'ai_image_completed' => [
                'fa' => [
                    'طرح پیشنهادی شما آماده است',
                    'تصویر پیشنهادی پروژه شما با موفقیت ایجاد شد.',
                ],
                'en' => [
                    'Your Concept Design Is Ready',
                    'Your project concept image has been successfully generated.',
                ],
            ],

            'referral_rewarded' => [
                'fa' => [
                    'پاداش معرفی دوستان',
                    'پاداش معرفی دوستان در حساب شما ثبت شد.',
                ],
                'en' => [
                    'Your Referral Reward',
                    'Your referral reward has been added to your account.',
                ],
            ],

            'consultation_confirmed' => [
                'fa' => [
                    'تأیید جلسه مشاوره',
                    'درخواست جلسه مشاوره شما تأیید شد.',
                ],
                'en' => [
                    'Consultation Confirmed',
                    'Your consultation request has been confirmed.',
                ],
            ],
        ];

        if (!isset($events[$eventCode])) {
            throw new InvalidArgumentException(
                'Invalid notification event.'
            );
        }

        [$title, $message] = $events[$eventCode][$locale];

        return [
            'locale' => $locale,
            'direction' => $locale === 'fa' ? 'rtl' : 'ltr',
            'title' => $title,
            'emailBody' => $message,

            'greeting' => $locale === 'fa'
                ? "سلام {$name} عزیز"
                : "Hello {$name}",

            'button' => $locale === 'fa'
                ? 'ورود به پنل کاربری'
                : 'Open Dashboard',

            'footer' => $locale === 'fa'
                ? 'این پیام توسط سیستم Duna Design ارسال شده است.'
                : 'This message was sent by Duna Design.',
        ];
    }
}

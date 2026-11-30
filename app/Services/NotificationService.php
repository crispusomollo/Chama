<?php

namespace App\Services;

use DB;

class NotificationService
{
    /**
     * Send system notifications/alerts
     */
    public static function send($borrowerId, $type, $message)
    {
        // Log to database table notifications log for UI alerts feed
        DB::table('notifications')->insert([
            'borrower_id' => $borrowerId,
            'type' => $type,
            'message' => $message,
            'read' => 0,
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        // 💡 Pro-Tip: You can easily append your corporate Safaricom/AfricasTalking SMS API integration link here later!
    }
}


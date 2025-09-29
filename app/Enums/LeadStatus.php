<?php

namespace App\Enums;

enum LeadStatus: string
{
    case LEAD = 'lead';
    case THANK_YOU_SENT = 'thank_you_message_send';
    case REQUIREMENT_GOT = 'requirement_got';      // "requirement gotta"
    case UPDATE = 'update';
    case FINAL_UPDATE = 'final_update';
    case CONVERTED = 'converted';
    case NOT_CONVERTED = 'not_converted';

    public static function columns(): array
    {
        // Order defines column order on the board
        return [
            self::LEAD,
            self::THANK_YOU_SENT,
            self::REQUIREMENT_GOT,
            self::UPDATE,
            self::FINAL_UPDATE,
            self::CONVERTED,
            self::NOT_CONVERTED,
        ];
    }

    public static function labels(): array
    {
        return [
            self::LEAD->value => 'Lead',
            self::THANK_YOU_SENT->value => 'Response Sent',
            self::REQUIREMENT_GOT->value => 'Requirement Got',
            self::UPDATE->value => 'Update',
            self::FINAL_UPDATE->value => 'Final Update',
            self::CONVERTED->value => 'Converted',
            self::NOT_CONVERTED->value => 'Not Converted',
        ];
    }
}

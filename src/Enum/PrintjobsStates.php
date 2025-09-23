<?php
declare(strict_types=1);

namespace Designerkarten\DWK\Api\PrintjobsClient\Enum;

enum PrintjobsStates: int
{
    case CONFIRMED                  = 1;
    case REJECTED                   = 2;
    case EXCEPTION                  = 10;
    case CANCELED                   = 90; // Canceled by DWK
    case CANCELED_CONFIRMED         = 91; // Confirmed by Supplier
    case PRODUCTION_STARTED         = 200;
    case FURTHER_PROCESSING_STARTED = 300;
    case SHIPPING_PREPARATION       = 400;
    case SHIPPING_LABEL_CREATED     = 500;
    case SHIPPED                    = 600;
}
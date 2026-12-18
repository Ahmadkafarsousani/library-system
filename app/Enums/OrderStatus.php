<?php

namespace App\Enums;

enum OrderStatus: string
{
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Shipped = 'shipped';
    case Returned = 'returned';
    case Cancelled = 'cancelled';
    case Received= 'received';
}

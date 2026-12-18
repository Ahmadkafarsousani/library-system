<?php

namespace App\Enums;

enum MovementType: string
{
    case BorrowDeduct = 'borrow_deduct';
    case ReturnRestock = 'return_restock';
    case ManualAdjustment = 'manual_adjustment';
}

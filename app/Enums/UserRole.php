<?php

namespace App\Enums;

enum UserRole: string
{
    case Librarian = 'librarian';
    case Borrower = 'borrower';
}

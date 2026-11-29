<?php

namespace App\Enums;

/**
 * A player's report stays Open until an admin marks it Resolved, optionally with a reply.
 */
enum ProblemReportStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
}

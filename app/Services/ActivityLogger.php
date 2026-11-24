<?php

namespace App\Services;

use App\Models\Loan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class ActivityLogger
{
    public function log(string $action, string $description, ?object $subject = null, ?int $userId = null): void
    {
        try {
            \App\Models\ActivityLog::create([
                'user_id' => $userId ?? Auth::id(),
                'action' => $action,
                'description' => mb_substr($description, 0, 255),
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject->id ?? null,
                'ip_address' => Request::ip(),
                'user_agent' => mb_substr((string) Request::userAgent(), 0, 500),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function fromLoan(Loan $loan, string $action, string $description): void
    {
        $this->log($action, $description, $loan, $loan->user_id);
    }
}

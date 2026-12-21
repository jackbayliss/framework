<?php

namespace Illuminate\Database\Events;

use Throwable;

class TransactionRetrying extends ConnectionEvent
{
    /**
     * Create a new event instance.
     *
     * @param  \Illuminate\Database\Connection  $connection
     * @param  int  $attempt  The attempt that failed.
     * @param  int  $maxAttempts  The maximum number of attempts.
     * @param  \Throwable  $exception  The exception that caused the retry.
     */
    public function __construct(
        $connection,
        public int $attempt,
        public int $maxAttempts,
        public Throwable $exception,
    ) {
        parent::__construct($connection);
    }
}

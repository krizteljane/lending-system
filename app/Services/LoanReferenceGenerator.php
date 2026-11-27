<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class LoanReferenceGenerator
{
    public function next(): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');

        // A single locked row serializes number allocation across all months in a year.
        DB::table('loan_reference_locks')->where('id', 1)->increment('lock_version');

        $highest = DB::table('loans')->where('reference', 'like', $year.'-%')->pluck('reference')
            ->map(function (string $reference) use ($year): int {
                return preg_match('/^'.preg_quote($year, '/').'-(?:0[1-9]|1[0-2])-(\d+)$/', $reference, $matches)
                    ? (int) $matches[1]
                    : 0;
            })->max() ?? 0;

        return $year.'-'.$month.'-'.str_pad((string) ($highest + 1), 3, '0', STR_PAD_LEFT);
    }
}

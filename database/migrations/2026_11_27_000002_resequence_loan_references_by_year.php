<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $loans = DB::table('loans')->orderBy('created_at')->orderBy('id')->get(['id', 'created_at', 'release_date', 'reference']);
        $groups = $loans->groupBy(function ($loan) {
            $date = $loan->created_at ?: $loan->release_date;

            return $date ? date('Y', strtotime((string) $date)) : null;
        });

        foreach ($groups as $year => $yearLoans) {
            if (! $year || ! preg_match('/^\d{4}$/', (string) $year)) {
                continue;
            }

            // Move matching existing refs aside first so the unique index cannot collide mid-renumber.
            foreach ($yearLoans as $loan) {
                if (preg_match('/^\d{4}-\d{2}-\d+$/', (string) $loan->reference)) {
                    DB::table('loans')->where('id', $loan->id)->update(['reference' => 'RENUMBER-'.$loan->id]);
                }
            }

            $sequence = 0;
            foreach ($yearLoans as $loan) {
                if (! preg_match('/^\d{4}-\d{2}-\d+$/', (string) $loan->reference)) {
                    continue;
                }
                $sequence++;
                $date = $loan->created_at ?: $loan->release_date;
                $month = date('m', strtotime((string) $date));
                DB::table('loans')->where('id', $loan->id)->update([
                    'reference' => $year.'-'.$month.'-'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Historical reference values cannot be reconstructed after the resequencing.
    }
};

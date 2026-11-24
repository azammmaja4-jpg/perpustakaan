<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Fine;
use App\Models\FinePayment;
use App\Models\Loan;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Loan::exists()) {
            return;
        }

        $loans = app(LoanService::class);

        $admin = User::where('username', 'admin')->first();
        $pengguna = User::where('username', 'pengguna')->first();
        $vvip = User::where('username', 'vvip')->first();
        $nadia = User::where('username', 'nadia')->first();
        $rizky = User::where('username', 'rizky')->first();
        $salsabila = User::where('username', 'salsabila')->first();

        if (! $admin || ! $pengguna || ! $vvip || ! $nadia || ! $rizky || ! $salsabila) {
            return;
        }

        $book = fn (string $isbn) => Book::where('isbn', $isbn)->first();

        // Active overdue loan (regular user, 3 days late).
        $loan = $loans->borrow($pengguna, $book('9780735211292'), $admin);
        $loan->update(['borrowed_at' => today()->subDays(10), 'due_at' => today()->subDays(3)]);

        // Active loan due in 4 days.
        $loan = $loans->borrow($pengguna, $book('9780132350884'), $admin);
        $loan->update(['borrowed_at' => today(), 'due_at' => today()->addDays(4)]);

        // VVIP overdue loan: late fine is waived.
        $loan = $loans->borrow($vvip, $book('9780062316097'), $admin);
        $loan->update(['borrowed_at' => today()->subDays(12), 'due_at' => today()->subDays(5)]);

        $loan = $loans->borrow($vvip, $book('9780441172719'), $admin);
        $loan->update(['borrowed_at' => today(), 'due_at' => today()->addDays(6)]);

        // Returned late loan with an unpaid fine that has a pending payment proof.
        $loan = $loans->borrow($nadia, $book('9780061122415'), $admin);
        $loan->update(['borrowed_at' => today()->subDays(15), 'due_at' => today()->subDays(5)]);
        $loans->returnLoan($loan->fresh(), $admin, 'Dikembalikan melalui meja sirkulasi.');

        $fine = Fine::where('user_id', $nadia->id)->where('type', Fine::TYPE_LATE)->first();
        if ($fine) {
            FinePayment::create([
                'fine_id' => $fine->id,
                'user_id' => $nadia->id,
                'amount' => $fine->amount,
                'method' => 'transfer',
                'status' => FinePayment::STATUS_PENDING,
                'notes' => 'Bukti transfer diserahkan langsung ke petugas.',
            ]);
            $fine->update(['status' => Fine::STATUS_PENDING]);
        }

        $loans->borrow($nadia, $book('9781786330895'), $admin);

        // VVIP returned late: no late fine.
        $loan = $loans->borrow($rizky, $book('9780547928227'), $admin);
        $loan->update(['borrowed_at' => today()->subDays(14), 'due_at' => today()->subDays(4)]);
        $loans->returnLoan($loan->fresh(), $admin);

        $loans->borrow($rizky, $book('9780553293357'), $admin);

        // Lost book: replacement fine based on the price snapshot.
        $loan = $loans->borrow($salsabila, $book('9781250301697'), $admin);
        $loan->update(['borrowed_at' => today()->subDays(9), 'due_at' => today()->subDays(2)]);
        $loans->markLost($loan->fresh(), $admin, 'Buku dilaporkan hilang oleh anggota.');
    }
}

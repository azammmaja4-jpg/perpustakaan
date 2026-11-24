<?php

namespace App\Http\Controllers;

use App\Http\Requests\MemberRequest;
use App\Models\FinePayment;
use App\Models\Loan;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $members = User::query()
            ->withCount('loans')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->q;
                $q->where(fn ($x) => $x->where('name', 'like', "%{$term}%")
                    ->orWhere('username', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%"));
            })
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->role))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('members.index', compact('members'));
    }

    public function create()
    {
        return view('members.create');
    }

    public function importView()
    {
        return view('members.import');
    }

    public function store(MemberRequest $request, ActivityLogger $logger)
    {
        $data = $request->safe()->except(['avatar', 'password_confirmation']);

        if ($request->hasFile('avatar')) {
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        $member = User::create($data);
        $logger->log('member.created', "Anggota {$member->username} ditambahkan.", $member);

        return redirect()->route('admin.members.index')->with('success', 'Anggota berhasil ditambahkan.');
    }

    public function show(User $member)
    {
        $member->loadCount(['loans', 'fines']);
        $member->load([
            'loans' => fn ($q) => $q->with('items.book')->latest()->take(10),
            'fines' => fn ($q) => $q->with('loanItem')->latest()->take(10),
            'finePayments' => fn ($q) => $q->with('fine')->latest()->take(10),
        ]);

        $stats = [
            'active' => $member->loans()->where('status', Loan::STATUS_ACTIVE)->count(),
            'returned' => $member->loans()->where('status', Loan::STATUS_RETURNED)->count(),
            'total_fines' => (float) $member->fines()->sum('amount'),
            'unpaid_fines' => (float) $member->fines()->unpaid()->sum('amount'),
            'pending_payments' => FinePayment::where('user_id', $member->id)->where('status', 'pending')->count(),
        ];

        return view('members.show', compact('member', 'stats'));
    }

    public function edit(User $member)
    {
        return view('members.edit', compact('member'));
    }

    public function update(MemberRequest $request, User $member, ActivityLogger $logger)
    {
        $data = $request->safe()->except(['avatar', 'password', 'password_confirmation']);

        if ($member->id === $request->user()->id) {
            if ($data['role'] !== User::ROLE_ADMIN) {
                throw ValidationException::withMessages(['role' => 'Anda tidak dapat menurunkan role akun Anda sendiri.']);
            }

            if ($data['status'] !== 'active') {
                throw ValidationException::withMessages(['status' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
            }
        }

        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        if ($request->hasFile('avatar')) {
            if ($member->avatar_path) {
                Storage::disk('public')->delete($member->avatar_path);
            }
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        $member->update($data);
        $logger->log('member.updated', "Anggota {$member->username} diperbarui.", $member);

        return redirect()->route('admin.members.show', $member)->with('success', 'Data anggota berhasil diperbarui.');
    }

    public function destroy(Request $request, User $member, ActivityLogger $logger)
    {
        if ($member->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($member->loans()->exists() || $member->fines()->exists()) {
            return back()->with('error', 'Anggota memiliki riwayat transaksi. Nonaktifkan akun melalui menu edit agar riwayat tetap utuh.');
        }

        if ($member->avatar_path) {
            Storage::disk('public')->delete($member->avatar_path);
        }

        $username = $member->username;
        $member->delete();
        $logger->log('member.deleted', "Anggota {$username} dihapus.");

        return redirect()->route('admin.members.index')->with('success', 'Anggota berhasil dihapus.');
    }

    public function export(Request $request)
    {
        $filename = 'anggota-perpustakaan-azam-'.now()->format('YmdHis').'.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($request) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'nama', 'username', 'email', 'role', 'status', 'telepon',
                'alamat', 'terakhir_login',
            ]);

            $query = User::where('role', '!=', User::ROLE_ADMIN)
                ->when($request->filled('role'), fn ($q) => $q->where('role', $request->role))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
                ->when($request->filled('q'), function ($q) use ($request) {
                    $term = $request->q;
                    $q->where(fn ($x) => $x->where('name', 'like', "%{$term}%")
                        ->orWhere('username', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%"));
                });

            foreach ($query->cursor() as $member) {
                fputcsv($handle, [
                    $member->name,
                    $member->username,
                    $member->email,
                    $member->roleLabel(),
                    $member->status,
                    $member->phone ?? '',
                    $member->address ?? '',
                    $member->last_login_at?->format('d M Y H:i') ?? '',
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $path = $request->file('file')->getRealPath();
        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);

        if ($header === false) {
            return back()->with('error', 'File CSV kosong atau tidak valid.');
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($handle, $header, &$imported, &$skipped, &$errors) {
            $rowNumber = 1;
            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;
                $data = array_combine($header, $row);

                if (! $data || empty($data['nama']) || empty($data['username']) || empty($data['email'])) {
                    $skipped++;
                    continue;
                }

                $role = strtolower(trim($data['role'] ?? 'pengguna'));
                if (! in_array($role, [User::ROLE_ADMIN, User::ROLE_VVIP, User::ROLE_USER], true)) {
                    $role = User::ROLE_USER;
                }

                $status = strtolower(trim($data['status'] ?? 'active'));
                if (! in_array($status, ['active', 'inactive'], true)) {
                    $status = 'active';
                }

                $password = trim($data['password'] ?? 'Library#2026');
                if (strlen($password) < 8) {
                    $password = 'Library#2026';
                }

                try {
                    User::create([
                        'name' => trim($data['nama']),
                        'username' => trim($data['username']),
                        'email' => trim($data['email']),
                        'password' => bcrypt($password),
                        'role' => $role,
                        'status' => $status,
                        'phone' => trim($data['telepon'] ?? '') ?: null,
                        'address' => trim($data['alamat'] ?? '') ?: null,
                    ]);

                    $imported++;
                } catch (\Throwable $e) {
                    $errors[] = "Baris {$rowNumber}: {$e->getMessage()}";
                    $skipped++;
                }
            }
        });

        fclose($handle);

        $message = "Diimpor {$imported} anggota.";
        if ($skipped > 0) {
            $message .= " Dilewati {$skipped} baris.";
        }
        if ($errors) {
            $message .= ' Error: '.implode('; ', array_slice($errors, 0, 5));
        }

        return back()->with($errors ? 'warning' : 'success', $message);
    }
}

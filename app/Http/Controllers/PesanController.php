<?php

namespace App\Http\Controllers;

use App\Models\Pesan;
use App\Models\User;
use App\Models\Notifikasi;
use App\Services\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PesanController extends Controller
{
    /**
     * Dapatkan daftar kontak berdasarkan role user yang login.
     */
    private function getKontak(): \Illuminate\Support\Collection
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $role = $user->role;
        $kontak = collect();

        // 1. If has siswa profile
        if ($role === 'siswa') {
            $siswa = $user->siswa;
            if ($siswa) {
                if ($siswa->pembimbing_sekolah_id) {
                    $guru = \App\Models\PembimbingSekolah::with('user')
                        ->find($siswa->pembimbing_sekolah_id);
                    if ($guru && $guru->user) {
                        $kontak->push($guru->user);
                    }
                }
                if ($siswa->pembimbing_sekolah_umum_id) {
                    $guruUmum = \App\Models\PembimbingSekolah::with('user')
                        ->find($siswa->pembimbing_sekolah_umum_id);
                    if ($guruUmum && $guruUmum->user) {
                        $kontak->push($guruUmum->user);
                    }
                }
                if ($siswa->pembimbing_dudi_id) {
                    $mentor = \App\Models\PembimbingDudi::with('user')
                        ->find($siswa->pembimbing_dudi_id);
                    if ($mentor && $mentor->user) {
                        $kontak->push($mentor->user);
                    }
                }
            }
        }

        // 2 & 3. Siswa bimbingan Pembimbing Sekolah / Pembimbing DUDI
        $kontak = $kontak->merge($this->getMentoredStudentUsers($user));

        // 4. Super admin and Pokja
        if (in_array($role, ['pokja', 'super_admin'])) {
            $others = User::where('id' . '', '!=', $user->id)
                ->where('is_active' . '', true)
                ->get();
            $kontak = $kontak->merge($others);
        }

        // Kepala Sekolah
        if ($role === 'kepala_sekolah') {
            $allowedUsers = User::whereIn('role', ['pokja', 'kaprog'])
                ->where('is_active', true)
                ->get();
            $kontak = $kontak->merge($allowedUsers);
        }

        // 5. Kaprog
        if ($role === 'kaprog') {
            // Pokja, Super Admin, & Kepala Sekolah
            $pokjas = User::whereIn('role' . '', ['pokja', 'super_admin', 'kepala_sekolah'])->where('is_active' . '', true)->where('id' . '', '!=', $user->id)->get();
            $kontak = $kontak->merge($pokjas);

            if ($user->program_keahlian_id) {
                $konsentrasiIds = \App\Models\KonsentrasiKeahlian::where('program_keahlian_id' . '', $user->program_keahlian_id)->pluck('id' . '');
                
                // Pembimbing Sekolah
                $pembimbingSekolahUsers = User::where('role' . '', 'pembimbing_sekolah')
                    ->where('is_active' . '', true)
                    ->whereHas('pembimbingSekolah', function($q) use ($konsentrasiIds) {
                        $q->whereIn('konsentrasi_keahlian_id', $konsentrasiIds);
                    })->get();
                $kontak = $kontak->merge($pembimbingSekolahUsers);

                // Pembimbing Dudi
                $pembimbingDudiUsers = User::where('role' . '', 'pembimbing_dudi')
                    ->where('is_active' . '', true)
                    ->whereHas('pembimbingDudi.dudi', function($q) use ($konsentrasiIds) {
                        $q->whereIn('konsentrasi_keahlian_id', $konsentrasiIds)
                          ->orWhereHas('konsentrasiKeahlians', function($sub) use ($konsentrasiIds) {
                              $sub->whereIn('konsentrasi_keahlians.id', $konsentrasiIds);
                          });
                    })->get();
                $kontak = $kontak->merge($pembimbingDudiUsers);
            }
        }

        // 6. Include any user with whom we already have a chat history
        $historyUserIds = Pesan::where('from_user_id' . '', $user->id)
            ->orWhere('to_user_id' . '', $user->id)
            ->get()
            ->map(function($msg) use ($user) {
                return $msg->from_user_id === $user->id ? $msg->to_user_id : $msg->from_user_id;
            })
            ->unique();

        if ($historyUserIds->isNotEmpty()) {
            $historyUsers = User::whereIn('id', $historyUserIds)->get();
            $kontak = $kontak->merge($historyUsers);
        }

        $uniqueKontak = new \Illuminate\Database\Eloquent\Collection(
            $kontak->filter()->unique('id')->values()->all()
        );
        if ($uniqueKontak->isNotEmpty()) {
            $uniqueKontak->loadMissing('siswa:id,user_id,nis,kelas');
        }

        return $uniqueKontak;
    }

    /**
     * Pencarian gaya WhatsApp: mencari nama/NIS/kelas kontak sekaligus kata/kalimat di seluruh isi chat.
     */
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([
                'contacts' => [],
                'messages' => [],
            ]);
        }

        $authId = Auth::id();
        $needle = mb_strtolower($q);

        // 1. Cari di daftar kontak (nama, NIS, kelas, role)
        $kontak = $this->getKontak();
        $matchingContacts = $kontak->filter(function (User $u) use ($needle) {
            $nameMatch = str_contains(mb_strtolower((string) $u->name), $needle);
            $roleMatch = str_contains(mb_strtolower(str_replace('_', ' ', (string) $u->role)), $needle);
            $nisMatch = $u->siswa && str_contains(mb_strtolower((string) $u->siswa->nis), $needle);
            $kelasMatch = $u->siswa && str_contains(mb_strtolower((string) $u->siswa->kelas), $needle);
            return $nameMatch || $roleMatch || $nisMatch || $kelasMatch;
        })->take(20)->values()->map(function (User $u) {
            $sublabel = $u->siswa
                ? trim(($u->siswa->kelas ? $u->siswa->kelas . ' · ' : '') . ($u->siswa->nis ?? ''))
                : ucwords(str_replace('_', ' ', (string) $u->role));

            return [
                'id' => $u->id,
                'name' => $u->name,
                'initial' => strtoupper(mb_substr((string) $u->name, 0, 1)),
                'sublabel' => $sublabel,
                'url' => route('pesan.show', $u),
            ];
        });

        // 2. Cari di seluruh riwayat isi chat milik user yang login (case-insensitive lintas PostgreSQL/MySQL/SQLite)
        $matchingMessages = Pesan::with(['fromUser:id,name', 'toUser:id,name'])
            ->where(function ($query) use ($authId) {
                $query->where('from_user_id', $authId)
                    ->orWhere('to_user_id', $authId);
            })
            ->whereRaw('LOWER(isi) LIKE ?', ['%' . $needle . '%'])
            ->latest('created_at')
            ->limit(25)
            ->get()
            ->map(function (Pesan $msg) use ($authId) {
                $mine = $msg->from_user_id === $authId;
                $partner = $mine ? $msg->toUser : $msg->fromUser;
                $partnerId = $mine ? $msg->to_user_id : $msg->from_user_id;

                return [
                    'id' => $msg->id,
                    'contact_id' => $partnerId,
                    'contact_name' => $partner?->name ?? 'Pengguna',
                    'mine' => $mine,
                    'isi' => \Illuminate\Support\Str::limit($msg->isi, 120),
                    'time' => $msg->created_at?->isoFormat('D MMM, HH:mm') ?? '',
                    'url' => route('pesan.show', $partnerId) . '?highlight=' . $msg->id,
                ];
            });

        return response()->json([
            'contacts' => $matchingContacts,
            'messages' => $matchingMessages,
        ]);
    }

    /**
     * Tampilkan daftar kontak + chat terakhir.
     */
    public function index()
    {
        $kontak = $this->getKontak();
        $authId = Auth::id();

        // Hitung unread per kontak & pesan terakhir
        $kontakWithMeta = $kontak->map(function ($k) use ($authId) {
            if (!$k) return null;
            $unread = Pesan::where('from_user_id' . '', $k->id)
                ->where('to_user_id' . '', $authId)
                ->whereNull('dibaca_at')
                ->count();

            $lastMsg = Pesan::where(function ($q) use ($authId, $k) {
                    $q->where('from_user_id' . '', $authId)->where('to_user_id' . '', $k->id);
                })->orWhere(function ($q) use ($authId, $k) {
                    $q->where('from_user_id' . '', $k->id)->where('to_user_id' . '', $authId);
                })
                ->latest()
                ->first();

            return (object) [
                'user'     => $k,
                'unread'   => $unread,
                'last_msg' => $lastMsg,
            ];
        })->filter()->sortByDesc(function ($k) {
            return optional($k->last_msg)->created_at;
        })->values();

        return view('pesan.index', compact('kontakWithMeta'));
    }

    /**
     * Tampilkan thread percakapan dengan user tertentu.
     */
    public function show(User $user)
    {
        $this->authorizeKontak($user);

        $authId = Auth::id();

        // Tandai semua pesan dari user ini sebagai sudah dibaca
        Pesan::where('from_user_id' . '', $user->id)
            ->where('to_user_id' . '', $authId)
            ->whereNull('dibaca_at')
            ->update(['dibaca_at' => now()]);

        Notifikasi::where('from_user_id', $user->id)
            ->where('to_user_id', $authId)
            ->whereIn('tipe', ['pesan_baru', 'pesan_broadcast'])
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        $messages = Pesan::where(function ($q) use ($authId, $user) {
                $q->where('from_user_id' . '', $authId)->where('to_user_id' . '', $user->id);
            })->orWhere(function ($q) use ($authId, $user) {
                $q->where('from_user_id' . '', $user->id)->where('to_user_id' . '', $authId);
            })
            ->orderBy('created_at' . '')
            ->get();

        $kontak = $this->getKontak();
        $authId = Auth::id();

        $kontakWithMeta = $kontak->map(function ($k) use ($authId) {
            if (!$k) return null;
            $unread = Pesan::where('from_user_id' . '', $k->id)
                ->where('to_user_id' . '', $authId)
                ->whereNull('dibaca_at')
                ->count();

            $lastMsg = Pesan::where(function ($q) use ($authId, $k) {
                    $q->where('from_user_id' . '', $authId)->where('to_user_id' . '', $k->id);
                })->orWhere(function ($q) use ($authId, $k) {
                    $q->where('from_user_id' . '', $k->id)->where('to_user_id' . '', $authId);
                })
                ->latest()
                ->first();

            return (object) [
                'user'     => $k,
                'unread'   => $unread,
                'last_msg' => $lastMsg,
            ];
        })->filter()->sortByDesc(function ($k) {
            return optional($k->last_msg)->created_at;
        })->values();

        return view('pesan.show', compact('user', 'messages', 'kontakWithMeta'));
    }

    /**
     * Kirim pesan ke satu user.
     */
    public function store(Request $request, User $user, WebPushService $webPushService)
    {
        $this->authorizeKontak($user);

        $request->validate(['isi' => 'required|string|max:2000']);

        $pesan = Pesan::create([
            'from_user_id' => Auth::id(),
            'to_user_id'   => $user->id,
            'isi'          => $request->isi,
        ]);

        // Create notification
        Notifikasi::create([
            'from_user_id' => Auth::id(),
            'to_user_id'   => $user->id,
            'judul'        => 'Pesan Baru',
            'pesan'        => Auth::user()->name . ': ' . \Illuminate\Support\Str::limit($request->isi, 50),
            'tipe'         => 'pesan_baru',
            'is_read'      => 0
        ]);

        // Kirim Web Push Notification langsung ke HP / browser penerima
        try {
            $webPushService->sendToUser($user->id, [
                'title' => 'Pesan dari ' . Auth::user()->name,
                'body'  => \Illuminate\Support\Str::limit($request->isi, 120),
                'url'   => route('pesan.show', Auth::id()),
                'tag'   => 'pesan-' . Auth::id() . '-' . $pesan->id,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Pesan WebPush failed: ' . $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true, 
                'id' => $pesan->id,
                'time' => $pesan->created_at->format('H:i')
            ]);
        }

        return back();
    }

    /**
     * Ambil daftar akun siswa aktif yang dibimbing oleh Pembimbing Sekolah atau Pembimbing DUDI.
     */
    private function getMentoredStudentUsers(User $user): \Illuminate\Support\Collection
    {
        $students = collect();

        if ($user->pembimbingSekolah) {
            $guru = $user->pembimbingSekolah;
            $schoolStudents = \App\Models\Siswa::with('user')
                ->where(function ($q) use ($guru) {
                    $q->where('pembimbing_sekolah_id', $guru->id)
                      ->orWhere('pembimbing_sekolah_umum_id', $guru->id);
                })
                ->get()
                ->pluck('user')
                ->filter(fn ($u) => $u && $u->role === 'siswa' && $u->is_active && $u->id !== $user->id);
            $students = $students->merge($schoolStudents);
        }

        if ($user->pembimbingDudi) {
            $mentor = $user->pembimbingDudi;
            $dudiStudents = \App\Models\Siswa::with('user')
                ->where('dudi_id', $mentor->dudi_id)
                ->get()
                ->pluck('user')
                ->filter(fn ($u) => $u && $u->role === 'siswa' && $u->is_active && $u->id !== $user->id);
            $students = $students->merge($dudiStudents);
        }

        return $students->unique('id')->values();
    }

    /**
     * Tentukan penerima broadcast sesuai role & workspace aktif (guru/DUDI hanya ke siswa bimbingan).
     */
    private function getBroadcastRecipients(User $user): \Illuminate\Support\Collection
    {
        if (in_array($user->activeWorkspace(), ['pokja', 'super_admin'], true)) {
            return User::where('id', '!=', $user->id)
                ->where('is_active', true)
                ->get()
                ->unique('id')
                ->values();
        }

        // Mentor (pembimbing sekolah / DUDI) hanya boleh broadcast ke siswa bimbingan, bukan riwayat chat admin/pokja
        return $this->getMentoredStudentUsers($user);
    }

    /**
     * Broadcast pesan ke target penerima yang sesuai role pengirim.
     */
    public function broadcast(Request $request, WebPushService $webPushService)
    {
        /** @var \App\Models\User $sender */
        $sender = Auth::user();
        if (!in_array($sender->role, ['pembimbing_sekolah', 'pembimbing_dudi', 'pokja', 'super_admin'], true)) {
            abort(403, 'Anda tidak memiliki akses untuk mengirim broadcast.');
        }

        $request->validate(['isi' => 'required|string|max:2000']);

        $trimmedIsi = trim((string) $request->isi);
        $authId = $sender->id;
        $lock = \Illuminate\Support\Facades\Cache::lock('pesan_broadcast_' . $authId . '_' . md5($trimmedIsi), 15);

        if (!$lock->get()) {
            return back()->with('success', 'Pesan broadcast sedang diproses atau baru saja dikirim.');
        }

        try {
            $recentDuplicate = Pesan::where('from_user_id', $authId)
                ->where('is_broadcast', true)
                ->where('isi', $trimmedIsi)
                ->where('created_at', '>=', now()->subSeconds(15))
                ->exists();

            if ($recentDuplicate) {
                return back()->with('success', 'Pesan broadcast yang sama baru saja dikirim.');
            }

            $recipients = $this->getBroadcastRecipients($sender);
            if ($recipients->isEmpty()) {
                return back()->with('error', 'Tidak ada penerima aktif yang terdaftar untuk menerima broadcast Anda.');
            }

            $recipientIds = [];
            foreach ($recipients as $recipient) {
                Pesan::create([
                    'from_user_id' => $authId,
                    'to_user_id'   => $recipient->id,
                    'isi'          => $trimmedIsi,
                    'is_broadcast' => true,
                ]);

                Notifikasi::create([
                    'from_user_id' => $authId,
                    'to_user_id'   => $recipient->id,
                    'judul'        => 'Pesan Broadcast Baru',
                    'pesan'        => $sender->name . ': ' . \Illuminate\Support\Str::limit($trimmedIsi, 50),
                    'tipe'         => 'pesan_broadcast',
                    'is_read'      => 0,
                ]);

                $recipientIds[] = $recipient->id;
            }

            // Kirim Web Push Notification langsung (sinkron per chunk 100 perangkat aktif) agar tidak tertahan queue
            $pushDelivered = 0;
            $payload = [
                'title' => 'Broadcast dari ' . $sender->name,
                'body'  => \Illuminate\Support\Str::limit($trimmedIsi, 120),
                'url'   => route('pesan.show', $authId),
                'tag'   => 'pesan-broadcast-' . $authId . '-' . now()->timestamp,
            ];
            try {
                $pushRes = $webPushService->sendToUsers($recipientIds, $payload);
                $pushDelivered = (int) ($pushRes['sent'] ?? 0);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Broadcast Pesan WebPush failed: ' . $e->getMessage());
            }

            return back()->with('success', 'Pesan broadcast berhasil dikirim ke ' . $recipients->count() . ' penerima (Push HP terkirim ke ' . $pushDelivered . ' perangkat aktif).');
        } finally {
            $lock->release();
        }
    }

    /**
     * Ambil pesan baru (untuk polling AJAX).
     */
    public function poll(User $user, Request $request)
    {
        $this->authorizeKontak($user);

        $authId = Auth::id();
        $afterId = $request->integer('after', 0);

        $messages = Pesan::where(function ($q) use ($authId, $user) {
                $q->where('from_user_id' . '', $authId)->where('to_user_id' . '', $user->id);
            })->orWhere(function ($q) use ($authId, $user) {
                $q->where('from_user_id' . '', $user->id)->where('to_user_id' . '', $authId);
            })
            ->where('id' . '', '>', $afterId)
            ->orderBy('created_at' . '')
            ->get()
            ->map(fn($m) => [
                'id'       => $m->id,
                'isi'      => $m->isi,
                'mine'     => $m->from_user_id === $authId,
                'time'     => $m->created_at->format('H:i'),
                'read'     => $m->dibaca_at !== null,
                'is_broadcast' => $m->is_broadcast,
            ]);

        // Tandai sebagai dibaca
        Pesan::where('from_user_id' . '', $user->id)
            ->where('to_user_id' . '', $authId)
            ->whereNull('dibaca_at')
            ->update(['dibaca_at' => now()]);

        Notifikasi::where('from_user_id', $user->id)
            ->where('to_user_id', $authId)
            ->whereIn('tipe', ['pesan_baru', 'pesan_broadcast'])
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return response()->json($messages);
    }

    /**
     * Validasi bahwa user yang diajak chat adalah kontak yang sah.
     */
    private function authorizeKontak(User $targetUser): void
    {
        $kontak = $this->getKontak();
        $allowed = $kontak->pluck('id' . '')->contains($targetUser->id);

        // Pokja / admin bisa chat dengan siapa saja
        if (in_array(Auth::user()->role, ['pokja', 'super_admin'])) return;

        if (!$allowed) {
            abort(403, 'Anda tidak memiliki akses untuk menghubungi pengguna ini.');
        }
    }
}

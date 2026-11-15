<?php

namespace App\Services;

use App\Models\Finding;
use App\Models\Recommendation;
use App\Models\User;
use App\Notifications\BusinessNotification;
use Illuminate\Support\Facades\DB;

class BusinessNotificationService
{
    public function picReturned(Finding $finding, Recommendation $recommendation, string $reason, int $daysRemaining): void
    {
        $access = app(AccessService::class);
        User::where('is_active', true)->chunkById(100, function ($users) use ($access, $finding, $recommendation, $reason, $daysRemaining) {
            foreach ($users as $user) {
                if (! $access->permissionAllowed($user, 'evidence.submit') || ! $access->findings($user)->whereKey($finding->id)->exists()) {
                    continue;
                }
                $eventKey = "recommendation:{$recommendation->id}:returned:{$finding->lock_version}";
                $hash = md5($eventKey.':'.$user->id);
                $id = substr($hash, 0, 8).'-'.substr($hash, 8, 4).'-'.substr($hash, 12, 4).'-'.substr($hash, 16, 4).'-'.substr($hash, 20);
                DB::table('notifications')->insertOrIgnore(['id' => $id, 'type' => BusinessNotification::class,
                    'notifiable_type' => $user->getMorphClass(), 'notifiable_id' => $user->id,
                    'data' => json_encode(['title' => 'Saran dikembalikan untuk diperbaiki',
                        'message' => 'S-'.str_pad((string) $recommendation->id, 3, '0', STR_PAD_LEFT)." dikembalikan kepada PIC. Alasan: {$reason}. Sisa SLA: {$daysRemaining} hari.",
                        'url' => route('findings.show', $finding, false), 'event_key' => $eventKey], JSON_THROW_ON_ERROR),
                    'read_at' => null, 'created_at' => now(), 'updated_at' => now()]);
            }
        });
    }

    public function slaManagement(Finding $finding, Recommendation $recommendation, int $days): void
    {
        $access = app(AccessService::class);
        User::where('is_active', true)->chunkById(100, function ($users) use ($access, $finding, $recommendation, $days) {
            foreach ($users as $user) {
                $assignment = $access->assignment($user);
                if ($assignment?->scope_type !== 'audited_eselon1'
                    || ! $access->permissionAllowed($user, 'dashboards.view')
                    || ! $access->findings($user)->whereKey($finding->id)->exists()) {
                    continue;
                }
                $eventKey = "recommendation:{$recommendation->id}:sla:management-overdue";
                $hash = md5($eventKey.':'.$user->id);
                $id = substr($hash, 0, 8).'-'.substr($hash, 8, 4).'-'.substr($hash, 12, 4).'-'.substr($hash, 16, 4).'-'.substr($hash, 20);
                DB::table('notifications')->insertOrIgnore([
                    'id' => $id, 'type' => BusinessNotification::class,
                    'notifiable_type' => $user->getMorphClass(), 'notifiable_id' => $user->id,
                    'data' => json_encode(['title' => 'Saran melewati batas SLA',
                        'message' => 'Saran S-'.str_pad((string) $recommendation->id, 3, '0', STR_PAD_LEFT)." melewati batas SLA dan telah berjalan {$days} hari. Tinjau progres unit dan bantu PIC menyelesaikannya.",
                        'url' => route('findings.show', $finding, false), 'event_key' => $eventKey], JSON_THROW_ON_ERROR),
                    'read_at' => null, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    public function finding(string $event, Finding $finding, User $actor, string $key, ?string $destination = null): void
    {
        [$permission, $title, $next] = match ($event) {
            'created' => ['evidence.submit', 'Temuan baru perlu ditindaklanjuti', 'Tinjau saran dan siapkan bukti tindak lanjut.'],
            'reassigned' => ['evidence.review', 'Penanggung jawab temuan diperbarui', 'Tinjau temuan yang kini berada dalam cakupan penanganan Anda.'],
            'submitted' => ['evidence.review', 'Bukti tindak lanjut menunggu pemeriksaan', 'Periksa bukti terbaru dan berikan penilaian.'],
            'reviewed' => ['findings.finalize', 'Penilaian temuan menunggu persetujuan', 'Tinjau hasil penilaian Verifikator dan tentukan keputusan.'],
            'returned' => [$destination === 'verifier' ? 'evidence.review' : 'evidence.submit', 'Temuan dikembalikan untuk diperbaiki', $destination === 'verifier' ? 'Tinjau catatan pengembalian dan perbaiki penilaian.' : 'Tinjau catatan pengembalian dan lengkapi bukti tindak lanjut.'],
            'finalized' => ['evidence.submit', 'Keputusan akhir temuan telah ditetapkan', 'Lihat keputusan dan status tindak lanjut terbaru.'],
            'corrected' => ['evidence.submit', 'Isi temuan diperbarui', 'Tinjau perubahan saran sebelum melanjutkan tindak lanjut.'],
            default => [null, '', ''],
        };
        if ($permission === null) {
            return;
        }
        $return = $event === 'returned' && $destination === 'pic'
            ? DB::table('finding_returns')->where('id', $key)->first()
            : null;
        $summary = $return ? 'Alasan: '.$return->reason.'. ' : '';
        $action = match ($event) {
            'created' => 'mencatat', 'reassigned' => 'mengubah penanggung jawab',
            'submitted' => 'mengajukan bukti untuk', 'reviewed' => 'memberikan penilaian pada',
            'returned' => 'mengembalikan', 'finalized' => 'menetapkan keputusan akhir untuk',
            default => 'memperbarui',
        };
        $access = app(AccessService::class);
        User::where('is_active', true)->whereKeyNot($actor->id)->chunkById(100, function ($users) use ($access, $permission, $title, $next, $finding, $actor, $event, $key, $action, $summary) {
            foreach ($users as $user) {
                if (! $access->permissionAllowed($user, $permission) || ! $access->findings($user)->whereKey($finding->id)->exists()) {
                    continue;
                }
                $eventKey = "finding:{$finding->id}:{$event}:{$key}";
                $hash = md5($eventKey.':'.$user->id);
                $id = substr($hash, 0, 8).'-'.substr($hash, 8, 4).'-'.substr($hash, 12, 4).'-'.substr($hash, 16, 4).'-'.substr($hash, 20);
                DB::table('notifications')->insertOrIgnore([
                    'id' => $id, 'type' => BusinessNotification::class,
                    'notifiable_type' => $user->getMorphClass(), 'notifiable_id' => $user->id,
                    'data' => json_encode(['title' => $title, 'message' => "{$actor->name} {$action} temuan “{$finding->title}”. {$summary}{$next}", 'url' => route('findings.show', $finding, false), 'event_key' => $eventKey], JSON_THROW_ON_ERROR),
                    'read_at' => null, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }
}

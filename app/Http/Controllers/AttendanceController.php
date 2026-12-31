<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendanceScanRequest;
use App\Models\AppSetting;
use App\Models\AttendanceCycle;
use App\Models\AttendanceLog;
use App\Models\QrSet;
use App\Models\QrSetPoint;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function show(Request $request, string $token, string $pointType): View|RedirectResponse
    {
        $normalizedPointType = strtoupper($pointType);
        $point = $this->resolvePoint($token, $normalizedPointType);

        if (! $point || ! $point->qrSet?->is_active) {
            return redirect()
                ->route('dashboard')
                ->with('toast', [
                    'type' => 'error',
                    'message' => 'QR tidak valid atau set QR sedang nonaktif.',
                ]);
        }

        $user = $request->user();
        $settings = AppSetting::current();
        $schedule = Schedule::query()->where('user_id', $user->id)->first();
        AttendanceCycle::expireOpenCycles($user->id);

        $visibleCycle = AttendanceCycle::query()
            ->with('attendanceLogs')
            ->open()
            ->where('user_id', $user->id)
            ->latest('started_at')
            ->first();

        $acceptedLogs = $visibleCycle
            ? $visibleCycle->attendanceLogs->where('status', 'accepted')->keyBy('point_type')
            : collect();

        $attendanceRows = collect(QrSet::POINT_TYPES)
            ->map(function (string $type) use ($schedule, $acceptedLogs, $settings, $visibleCycle): array {
                $scheduleTime = $schedule?->timeForPoint($type);
                $log = $acceptedLogs->get($type);
                $status = [
                    'label' => 'Belum',
                    'class' => 'bg-slate-100 text-slate-600',
                ];

                if ($log) {
                    if ($log->reason === 'expired') {
                        $status = [
                            'label' => 'Expired',
                            'class' => 'bg-rose-50 text-rose-700',
                        ];
                    } else {
                        $status = $this->resolveTimelinessStatus($log, $schedule, $settings->late_tolerance_minutes, $visibleCycle);
                    }
                } elseif ($visibleCycle && $visibleCycle->status !== AttendanceCycle::STATUS_OPEN && $type !== 'CHECKIN') {
                    $status = [
                        'label' => 'Tidak Absen',
                        'class' => 'bg-slate-100 text-slate-600',
                    ];
                }

                return [
                    'type' => $type,
                    'label' => QrSet::pointLabel($type),
                    'schedule_time' => $scheduleTime,
                    'scanned_at' => $log?->scanned_at,
                    'status' => $status,
                ];
            })
            ->values();

        $scanAvailability = $this->scanAvailabilityState(
            pointType: $normalizedPointType,
            schedule: $schedule,
            settings: $settings,
            cycle: $visibleCycle?->status === AttendanceCycle::STATUS_OPEN ? $visibleCycle : null,
            scanTime: now(),
        );

        return view('attendance.scan', [
            'token' => $token,
            'pointType' => $normalizedPointType,
            'pointLabel' => QrSet::pointLabel($normalizedPointType),
            'schedule' => $schedule,
            'attendanceRows' => $attendanceRows,
            'patrolProgress' => QrSet::patrolProgress($acceptedLogs),
            'activeCycle' => $visibleCycle,
            'settings' => $settings,
            'scanAvailability' => $scanAvailability,
        ]);
    }

    public function store(StoreAttendanceScanRequest $request, string $token, string $pointType): RedirectResponse
    {
        $normalizedPointType = strtoupper($pointType);
        $point = $this->resolvePoint($token, $normalizedPointType);

        $status = 'accepted';
        $reason = null;
        $user = $request->user();
        $settings = AppSetting::current();
        $schedule = Schedule::query()->where('user_id', $user->id)->first();
        $scanTime = now();

        AttendanceCycle::expireOpenCycles($user->id);

        $activeCycle = AttendanceCycle::query()
            ->open()
            ->where('user_id', $user->id)
            ->latest('started_at')
            ->first();

        if (! $point || ! $point->qrSet?->is_active) {
            $status = 'rejected';
            $reason = 'invalid_or_inactive_qr';
        }

        $radiusRejectionMessage = $status === 'accepted'
            ? $settings->radiusRejectionMessage($request->validated('latitude'), $request->validated('longitude'))
            : null;

        if ($radiusRejectionMessage) {
            $status = 'rejected';
            $reason = 'outside_radius';
        }

        if ($status !== 'accepted') {
            $this->createAttendanceLog(
                userId: $user->id,
                point: $point,
                pointType: $normalizedPointType,
                token: $token,
                scanTime: $scanTime,
                status: $status,
                reason: $reason,
                latitude: $request->validated('latitude'),
                longitude: $request->validated('longitude'),
                windowGroup: $this->pointWindowGroup($normalizedPointType),
            );

            return $this->redirectWithMessage($token, $normalizedPointType, $status, $reason, $radiusRejectionMessage);
        }

        if (! $schedule) {
            $this->createAttendanceLog(
                userId: $user->id,
                point: $point,
                pointType: $normalizedPointType,
                token: $token,
                scanTime: $scanTime,
                status: 'rejected',
                reason: 'schedule_not_found',
                latitude: $request->validated('latitude'),
                longitude: $request->validated('longitude'),
                windowGroup: $this->pointWindowGroup($normalizedPointType),
                cycleId: $activeCycle?->id,
            );

            return $this->redirectWithMessage($token, $normalizedPointType, 'rejected', 'schedule_not_found');
        }

        if ($normalizedPointType === 'CHECKIN') {
            if ($activeCycle) {
                Log::info('Checkin skipped because an attendance cycle is still open', [
                    'user_id' => $user->id,
                    'attendance_cycle_id' => $activeCycle->id,
                ]);

                return $this->redirectWithMessage($token, $normalizedPointType, 'rejected', 'active_cycle_exists');
            }

            $shift = $this->resolveCheckinShift($scanTime, $schedule);
            $earliestCheckin = $shift['start']->copy()->subMinutes($settings->early_tolerance_minutes);

            $checkinRejection = match (true) {
                $scanTime->lt($earliestCheckin) => 'too_early',
                $scanTime->gte($shift['end']) => 'shift_ended',
                $this->hasCycleSince($user->id, $earliestCheckin) => 'shift_already_recorded',
                default => null,
            };

            if ($checkinRejection) {
                $this->createAttendanceLog(
                    userId: $user->id,
                    point: $point,
                    pointType: $normalizedPointType,
                    token: $token,
                    scanTime: $scanTime,
                    status: 'rejected',
                    reason: $checkinRejection,
                    latitude: $request->validated('latitude'),
                    longitude: $request->validated('longitude'),
                    windowGroup: 'CHECKIN',
                );

                return $this->redirectWithMessage($token, $normalizedPointType, 'rejected', $checkinRejection);
            }

            $cycle = AttendanceCycle::query()->create([
                'user_id' => $user->id,
                'cycle_date' => $shift['start']->toDateString(),
                'started_at' => $scanTime,
                'expected_end_at' => $shift['end']->copy()->addMinutes($settings->auto_checkout_grace_minutes),
                'status' => AttendanceCycle::STATUS_OPEN,
            ]);

            $this->createAttendanceLog(
                userId: $user->id,
                point: $point,
                pointType: $normalizedPointType,
                token: $token,
                scanTime: $scanTime,
                status: 'accepted',
                reason: null,
                latitude: $request->validated('latitude'),
                longitude: $request->validated('longitude'),
                windowGroup: 'CHECKIN',
                cycleId: $cycle->id,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
            );

            return $this->redirectWithMessage($token, $normalizedPointType, 'accepted', null);
        }

        if (! $activeCycle) {
            $this->createAttendanceLog(
                userId: $user->id,
                point: $point,
                pointType: $normalizedPointType,
                token: $token,
                scanTime: $scanTime,
                status: 'rejected',
                reason: 'no_active_cycle',
                latitude: $request->validated('latitude'),
                longitude: $request->validated('longitude'),
                windowGroup: $this->pointWindowGroup($normalizedPointType),
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
            );

            return $this->redirectWithMessage($token, $normalizedPointType, 'rejected', 'no_active_cycle');
        }

        if ($normalizedPointType === 'STANDBY') {
            $standbyPointType = $this->resolveStandbyPointType($activeCycle, $schedule, $settings, $scanTime);

            if (! $standbyPointType) {
                $this->createAttendanceLog(
                    userId: $user->id,
                    point: $point,
                    pointType: $normalizedPointType,
                    token: $token,
                    scanTime: $scanTime,
                    status: 'rejected',
                    reason: 'not_standby_time',
                    latitude: $request->validated('latitude'),
                    longitude: $request->validated('longitude'),
                    windowGroup: $this->pointWindowGroup($normalizedPointType),
                    cycleId: $activeCycle->id,
                    ipAddress: $request->ip(),
                    userAgent: $request->userAgent(),
                );

                return $this->redirectWithMessage($token, $normalizedPointType, 'rejected', 'not_standby_time');
            }

            $normalizedPointType = $standbyPointType;
        }

        $alreadyLogged = AttendanceLog::query()
            ->where('attendance_cycle_id', $activeCycle->id)
            ->where('point_type', $normalizedPointType)
            ->where('status', 'accepted')
            ->exists();

        if ($alreadyLogged) {
            Log::info('Duplicate attendance point skipped for cycle', [
                'user_id' => $user->id,
                'attendance_cycle_id' => $activeCycle->id,
                'point_type' => $normalizedPointType,
            ]);

            return $this->redirectWithMessage($token, $normalizedPointType, 'rejected', 'already_recorded_in_cycle');
        }

        $windowReason = $this->validateWindow($normalizedPointType, $activeCycle, $schedule, $settings, $scanTime);

        if ($windowReason) {
            $this->createAttendanceLog(
                userId: $user->id,
                point: $point,
                pointType: $normalizedPointType,
                token: $token,
                scanTime: $scanTime,
                status: 'rejected',
                reason: $windowReason,
                latitude: $request->validated('latitude'),
                longitude: $request->validated('longitude'),
                windowGroup: $this->pointWindowGroup($normalizedPointType),
                cycleId: $activeCycle->id,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
            );

            return $this->redirectWithMessage($token, $normalizedPointType, 'rejected', $windowReason);
        }

        $this->createAttendanceLog(
            userId: $user->id,
            point: $point,
            pointType: $normalizedPointType,
            token: $token,
            scanTime: $scanTime,
            status: 'accepted',
            reason: null,
            latitude: $request->validated('latitude'),
            longitude: $request->validated('longitude'),
            windowGroup: $this->pointWindowGroup($normalizedPointType),
            cycleId: $activeCycle->id,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        if ($normalizedPointType === 'CHECKOUT') {
            $activeCycle->forceFill([
                'ended_at' => $scanTime,
                'status' => AttendanceCycle::STATUS_CLOSED,
                'checkout_mode' => AttendanceCycle::CHECKOUT_MODE_MANUAL,
            ])->save();
        }

        return $this->redirectWithMessage($token, $normalizedPointType, 'accepted', null);
    }

    private function resolvePoint(string $token, string $pointType): ?QrSetPoint
    {
        if (! in_array($pointType, QrSet::QR_POINT_TYPES, true)) {
            return null;
        }

        return QrSetPoint::query()
            ->with('qrSet')
            ->where('token', $token)
            ->where('point_type', $pointType)
            ->first();
    }

    private function pointWindowGroup(string $pointType): string
    {
        return match ($pointType) {
            'CHECKIN' => 'CHECKIN',
            'CHECKOUT' => 'CHECKOUT',
            default => $pointType === 'STANDBY' || isset(Schedule::SESSIONS[Schedule::sessionForPoint($pointType)])
                ? Schedule::sessionForPoint($pointType)
                : 'UNKNOWN',
        };
    }

    private function resolveTimelinessStatus(
        AttendanceLog $log,
        ?Schedule $schedule,
        int $toleranceMinutes,
        ?AttendanceCycle $cycle,
    ): array {
        if (! $schedule || ! $cycle) {
            return [
                'label' => 'Sudah',
                'class' => 'bg-emerald-50 text-emerald-700',
            ];
        }

        $scheduledAt = $this->scheduledAtForPointType($cycle, $schedule, $log->point_type);

        if (! $scheduledAt) {
            return [
                'label' => 'Sudah',
                'class' => 'bg-emerald-50 text-emerald-700',
            ];
        }

        $scheduledAt = $scheduledAt->addMinutes($toleranceMinutes);

        if ($log->scanned_at->greaterThan($scheduledAt)) {
            return [
                'label' => 'Terlambat',
                'class' => 'bg-amber-50 text-amber-700',
            ];
        }

        return [
            'label' => 'Tepat Waktu',
            'class' => 'bg-emerald-50 text-emerald-700',
        ];
    }

    /**
     * Menentukan shift untuk checkin. Pada shift yang melewati tengah malam,
     * scan sebelum jam selesai masih milik shift yang dimulai kemarin.
     *
     * @return array{start: Carbon, end: Carbon}
     */
    private function resolveCheckinShift(Carbon $scanTime, Schedule $schedule): array
    {
        $start = Carbon::parse($scanTime->toDateString().' '.$schedule->checkin_time);
        $end = Carbon::parse($scanTime->toDateString().' '.$schedule->checkout_time);

        if ($end->gt($start)) {
            return ['start' => $start, 'end' => $end];
        }

        if ($scanTime->lt($end)) {
            return ['start' => $start->subDay(), 'end' => $end];
        }

        return ['start' => $start, 'end' => $end->addDay()];
    }

    private function hasCycleSince(int $userId, Carbon $startedFrom): bool
    {
        return AttendanceCycle::query()
            ->where('user_id', $userId)
            ->where('started_at', '>=', $startedFrom)
            ->exists();
    }

    private function scheduledAtForPointType(AttendanceCycle $cycle, Schedule $schedule, string $pointType): ?Carbon
    {
        $scheduleTime = $schedule?->timeForPoint($pointType);

        if (! $scheduleTime) {
            return null;
        }

        $scheduledAt = Carbon::parse($cycle->cycle_date->toDateString().' '.$scheduleTime);

        if ($schedule->checkin_time && $scheduleTime < $schedule->checkin_time) {
            $scheduledAt->addDay();
        }

        return $scheduledAt;
    }

    /**
     * @return array{disabled: bool, message: ?string}
     */
    private function scanAvailabilityState(
        string $pointType,
        ?Schedule $schedule,
        AppSetting $settings,
        ?AttendanceCycle $cycle,
        Carbon $scanTime,
    ): array {
        if (! $schedule) {
            return [
                'disabled' => false,
                'message' => null,
            ];
        }

        if ($pointType === 'STANDBY') {
            $isStandbyTime = ! $cycle || $this->resolveStandbyPointType($cycle, $schedule, $settings, $scanTime);

            return [
                'disabled' => ! $isStandbyTime,
                'message' => $isStandbyTime ? null : 'Sekarang Bukan Waktu Standby',
            ];
        }

        if ($pointType === 'CHECKIN') {
            $shift = $this->resolveCheckinShift($scanTime, $schedule);

            if (! $cycle && $scanTime->gte($shift['end'])) {
                return [
                    'disabled' => true,
                    'message' => 'Shift Anda Sudah Selesai',
                ];
            }

            $scheduledAt = $shift['start'];
        } elseif ($cycle) {
            $scheduledAt = $this->scheduledAtForPointType($cycle, $schedule, $pointType);
        } else {
            $scheduledAt = Carbon::parse($scanTime->toDateString().' '.$schedule->timeForPoint($pointType));

            if ($schedule->checkin_time && $schedule->timeForPoint($pointType) < $schedule->checkin_time) {
                $scheduledAt->addDay();
            }
        }

        if (! isset($scheduledAt) || ! $scheduledAt) {
            return [
                'disabled' => false,
                'message' => null,
            ];
        }

        if ($scanTime->lt($scheduledAt->copy()->subMinutes($settings->early_tolerance_minutes))) {
            return [
                'disabled' => true,
                'message' => 'Jadwal Anda Belum Dimulai',
            ];
        }

        return [
            'disabled' => false,
            'message' => null,
        ];
    }

    private function validateWindow(
        string $pointType,
        AttendanceCycle $cycle,
        Schedule $schedule,
        AppSetting $settings,
        Carbon $scanTime,
    ): ?string {
        $windowGroup = $this->pointWindowGroup($pointType);

        if ($windowGroup === 'CHECKOUT') {
            $checkoutAt = $this->scheduledAtForPointType($cycle, $schedule, 'CHECKOUT');

            if ($checkoutAt && $scanTime->lt($checkoutAt->copy()->subMinutes($settings->early_tolerance_minutes))) {
                return 'too_early';
            }

            return null;
        }

        $range = $this->windowRange($windowGroup, $cycle, $schedule);

        if (! $range) {
            return null;
        }

        if ($scanTime->lt($range['start']->copy()->subMinutes($settings->early_tolerance_minutes))) {
            return 'too_early';
        }

        if ($scanTime->greaterThan($range['end'])) {
            return 'outside_window';
        }

        return null;
    }

    /**
     * @return array{start: Carbon, end: Carbon}|null
     */
    private function windowRange(string $windowGroup, AttendanceCycle $cycle, Schedule $schedule): ?array
    {
        $sessions = array_keys(Schedule::SESSIONS);
        $position = array_search($windowGroup, $sessions, true);

        if ($position === false) {
            return null;
        }

        $start = $this->scheduledAtForPointType($cycle, $schedule, $windowGroup);

        if (! $start) {
            return null;
        }

        $nextStart = collect($sessions)
            ->slice($position + 1)
            ->map(fn (string $session): ?Carbon => $this->scheduledAtForPointType($cycle, $schedule, $session))
            ->filter()
            ->first();

        $end = $nextStart ? $nextStart->copy()->subSecond() : $cycle->expected_end_at;

        return [
            'start' => $start,
            'end' => $end,
        ];
    }

    /**
     * Menentukan sesi standby dari jam scan. Sesi yang sedang berlangsung
     * didahulukan, lalu sesi berikutnya yang sudah masuk toleransi awal.
     */
    private function resolveStandbyPointType(
        AttendanceCycle $cycle,
        Schedule $schedule,
        AppSetting $settings,
        Carbon $scanTime,
    ): ?string {
        foreach ([0, $settings->early_tolerance_minutes] as $earlyMinutes) {
            foreach (['STANDBY_1', 'STANDBY_2', 'STANDBY_3'] as $standbyPointType) {
                $range = $this->windowRange($standbyPointType, $cycle, $schedule);

                if ($range && $scanTime->between($range['start']->copy()->subMinutes($earlyMinutes), $range['end'])) {
                    return $standbyPointType;
                }
            }
        }

        return null;
    }

    private function createAttendanceLog(
        int $userId,
        ?QrSetPoint $point,
        string $pointType,
        string $token,
        Carbon $scanTime,
        string $status,
        ?string $reason,
        ?float $latitude,
        ?float $longitude,
        string $windowGroup,
        ?int $cycleId = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): AttendanceLog {
        return AttendanceLog::query()->create([
            'attendance_cycle_id' => $cycleId,
            'user_id' => $userId,
            'qr_set_id' => $point?->qr_set_id,
            'qr_set_point_id' => $point?->id,
            'window_group' => $windowGroup,
            'point_type' => $pointType,
            'token' => $token,
            'scanned_at' => $scanTime,
            'status' => $status,
            'reason' => $reason,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }

    private function redirectWithMessage(string $token, string $pointType, string $status, ?string $reason, ?string $message = null): RedirectResponse
    {
        return redirect()
            ->route('attendance.scan', ['token' => $token, 'pointType' => QrSet::qrPointTypeFor($pointType)])
            ->with('toast', [
                'type' => $status === 'accepted' ? 'success' : 'error',
                'message' => $message ?? $this->toastMessage($status, $pointType, $reason),
            ]);
    }

    private function toastMessage(string $status, string $pointType, ?string $reason): string
    {
        if ($status === 'accepted') {
            return 'Absensi '.QrSet::pointLabel($pointType).' berhasil dicatat.';
        }

        return match ($reason) {
            'too_early' => 'Absensi terlalu cepat dari jadwal yang diizinkan.',
            'shift_ended' => 'Shift Anda hari ini sudah selesai, checkin tidak dapat dicatat.',
            'shift_already_recorded' => 'Anda sudah checkin pada shift ini.',
            'not_standby_time' => 'Sekarang bukan waktu standby.',
            'outside_window' => 'Jadwal untuk titik ini sudah lewat atau sudah masuk sesi berikutnya.',
            'no_active_cycle' => 'Lakukan checkin terlebih dahulu untuk membuka siklus absensi.',
            'active_cycle_exists' => 'Anda Sudah Absen jadi Masih ada siklus absensi yang aktif. Selesaikan checkout terlebih dahulu jika waktunya sudah tiba.',
            'schedule_not_found' => 'Jadwal satpam belum tersedia.',
            'already_recorded_in_cycle' => 'Absensi titik ini sudah tercatat pada siklus aktif.',
            default => 'QR tidak valid atau set QR sedang nonaktif.',
        };
    }
}

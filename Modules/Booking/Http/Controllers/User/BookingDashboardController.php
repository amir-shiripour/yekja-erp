<?php

namespace Modules\Booking\Http\Controllers\User;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Booking\Entities\Appointment;
use Modules\Booking\Entities\BookingCategory;
use Modules\Booking\Entities\BookingPayment;
use Modules\Booking\Entities\BookingService;
use Modules\Booking\Entities\BookingStatement;
use Morilog\Jalali\Jalalian;

class BookingDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $timezone = config('booking.timezones.display_default', $user->timezone ?? config('app.timezone', 'Asia/Tehran'));
        $now = now($timezone);

        $period = (string)$request->input('period', '30d');
        $periodDaysMap = [
            '7d' => ['days' => 7, 'label' => '۷ روز اخیر'],
            '30d' => ['days' => 30, 'label' => '۳۰ روز اخیر'],
            '90d' => ['days' => 90, 'label' => '۳ ماه اخیر'],
        ];
        if (!isset($periodDaysMap[$period])) {
            $period = '30d';
        }
        $periodDays = $periodDaysMap[$period]['days'];
        $periodLabel = $periodDaysMap[$period]['label'];

        $from = $now->copy()->subDays($periodDays - 1)->startOfDay();
        $prevFrom = $from->copy()->subDays($periodDays);
        $utcFrom = (clone $from)->setTimezone('UTC');
        $utcPrevFrom = (clone $prevFrom)->setTimezone('UTC');
        $utcNow = now('UTC');

        $isAdmin = $user && method_exists($user, 'hasRole') && $user->hasRole('super-admin');

        // Base query for user's appointments
        $appointmentsQuery = Appointment::query()
            ->when(!$isAdmin, function ($q) use ($user) {
                $q->where('provider_user_id', $user->id);
            });

        // KPIs for the selected period
        $appointmentsInPeriod = (clone $appointmentsQuery)
            ->with(['provider'])
            ->where('start_at_utc', '>=', $utcFrom)
            ->get();

        $total = $appointmentsInPeriod->count();
        $confirmed = $appointmentsInPeriod->filter(fn($a) => strtoupper((string)$a->status) === Appointment::STATUS_CONFIRMED)->count();
        $done = $appointmentsInPeriod->filter(fn($a) => strtoupper((string)$a->status) === Appointment::STATUS_DONE)->count();
        $canceled = $appointmentsInPeriod->filter(fn($a) => str_starts_with(strtoupper((string)$a->status), 'CANCELED') || strtoupper((string)$a->status) === 'CANCELLED')->count();
        $noShow = $appointmentsInPeriod->filter(fn($a) => strtoupper((string)$a->status) === Appointment::STATUS_NO_SHOW)->count();
        $pending = $appointmentsInPeriod->filter(fn($a) => in_array(strtoupper((string)$a->status), [Appointment::STATUS_PENDING, Appointment::STATUS_PENDING_PAYMENT], true))->count();

        $prevTotal = (clone $appointmentsQuery)
            ->where('start_at_utc', '>=', $utcPrevFrom)
            ->where('start_at_utc', '<', $utcFrom)
            ->count();

        $appointmentsGrowthPercent = $prevTotal > 0
            ? round((($total - $prevTotal) / $prevTotal) * 100, 1)
            : ($total > 0 ? 100.0 : null);

        $todayStartUtc = $now->copy()->startOfDay()->setTimezone('UTC');
        $todayEndUtc = $now->copy()->endOfDay()->setTimezone('UTC');
        $todaysAppointmentsCount = (clone $appointmentsQuery)
            ->whereBetween('start_at_utc', [$todayStartUtc, $todayEndUtc])
            ->count();

        // Revenue and previous-period revenue
        $paymentsInPeriod = BookingPayment::query()
            ->with('appointment:id,start_at_utc,provider_user_id')
            ->where('status', BookingPayment::STATUS_PAID)
            ->whereHas('appointment', function ($q) use ($utcFrom, $isAdmin, $user) {
                $q->where('start_at_utc', '>=', $utcFrom)
                    ->when(!$isAdmin, fn($sub) => $sub->where('provider_user_id', $user->id));
            })
            ->get(['id', 'appointment_id', 'amount', 'paid_at', 'created_at']);

        $revenue = (float)$paymentsInPeriod->sum('amount');

        $prevRevenue = (float)BookingPayment::query()
            ->where('status', BookingPayment::STATUS_PAID)
            ->whereHas('appointment', function ($q) use ($utcPrevFrom, $utcFrom, $isAdmin, $user) {
                $q->where('start_at_utc', '>=', $utcPrevFrom)
                    ->where('start_at_utc', '<', $utcFrom)
                    ->when(!$isAdmin, fn($sub) => $sub->where('provider_user_id', $user->id));
            })
            ->sum('amount');

        $revenueGrowthPercent = $prevRevenue > 0
            ? round((($revenue - $prevRevenue) / $prevRevenue) * 100, 1)
            : ($revenue > 0 ? 100.0 : null);

        // Daily Chart Data (Appointments + Paid Revenue + Peak Hour Histogram)
        $hasVerta = class_exists(Jalalian::class);
        $appointmentsChart = [];
        $hourlyCounts = array_fill(8, 14, 0); // 08:00 to 21:00

        foreach ($appointmentsInPeriod as $app) {
            if ($app->start_at_utc) {
                $localDateObj = $app->start_at_utc->copy()->setTimezone($timezone);
                $localDate = $hasVerta
                    ? Jalalian::fromDateTime($localDateObj)->format('Y-m-d')
                    : $localDateObj->format('Y-m-d');

                $appointmentsChart[$localDate] = ($appointmentsChart[$localDate] ?? 0) + 1;

                $hour = (int)$localDateObj->format('G');
                if ($hour >= 8 && $hour <= 21) {
                    $hourlyCounts[$hour]++;
                }
            }
        }

        $revenueChart = [];
        foreach ($paymentsInPeriod as $payment) {
            $refTime = $payment->appointment?->start_at_utc ?? $payment->paid_at ?? $payment->created_at;
            if ($refTime) {
                $localDateObj = Carbon::parse($refTime)->setTimezone($timezone);
                $localDate = $hasVerta
                    ? Jalalian::fromDateTime($localDateObj)->format('Y-m-d')
                    : $localDateObj->format('Y-m-d');
                $revenueChart[$localDate] = ($revenueChart[$localDate] ?? 0) + (float)$payment->amount;
            }
        }

        $chartLabels = [];
        $chartData = [];
        $revenueChartData = [];
        for ($i = $periodDays - 1; $i >= 0; $i--) {
            $dateObj = $now->copy()->subDays($i);
            if ($hasVerta) {
                $jDate = Jalalian::fromDateTime($dateObj);
                $dateStr = $jDate->format('Y-m-d');
                $chartLabels[] = $jDate->format('m/d');
            } else {
                $dateStr = $dateObj->format('Y-m-d');
                $chartLabels[] = $dateObj->format('M d');
            }

            $chartData[] = $appointmentsChart[$dateStr] ?? 0;
            $revenueChartData[] = (int)round($revenueChart[$dateStr] ?? 0);
        }

        $hourlyLabels = [];
        $hourlyData = [];
        foreach ($hourlyCounts as $hr => $cnt) {
            $hourlyLabels[] = sprintf('%02d:00', $hr);
            $hourlyData[] = $cnt;
        }

        // Status Distribution for Pie Chart
        $statusDistribution = [
            'تایید شده' => $confirmed,
            'انجام شده' => $done,
            'در انتظار' => $pending,
            'لغو شده' => $canceled,
            'عدم حضور' => $noShow,
        ];
        $statusDistribution = array_filter($statusDistribution);

        // Top 5 Services
        $topServices = BookingService::query()
            ->with('category:id,name')
            ->withCount(['appointments' => fn($q) => $q->where('start_at_utc', '>=', $utcFrom)
                ->when(!$isAdmin, fn($sub) => $sub->where('provider_user_id', $user->id))
            ])
            ->orderBy('appointments_count', 'desc')
            ->take(5)
            ->get();

        // Top Providers breakdown in selected period
        $topProviders = $appointmentsInPeriod
            ->filter(fn($a) => $a->provider !== null)
            ->groupBy('provider_user_id')
            ->map(function ($items) {
                $first = $items->first();
                return [
                    'id' => $first->provider_user_id,
                    'name' => $first->provider->name ?? 'نامشخص',
                    'total' => $items->count(),
                    'completed' => $items->filter(fn($a) => in_array(strtoupper((string)$a->status), [Appointment::STATUS_CONFIRMED, Appointment::STATUS_DONE], true))->count(),
                ];
            })
            ->sortByDesc('total')
            ->take(5)
            ->values();

        // Upcoming 5 Appointments
        $upcomingAppointments = (clone $appointmentsQuery)
            ->with(['service', 'client', 'provider'])
            ->where('start_at_utc', '>', $utcNow)
            ->orderBy('start_at_utc', 'asc')
            ->take(5)
            ->get();

        // Pending / Urgent follow-up appointments
        $pendingAppointments = (clone $appointmentsQuery)
            ->with(['service', 'client', 'provider'])
            ->whereIn('status', [Appointment::STATUS_PENDING, 'pending', Appointment::STATUS_PENDING_PAYMENT, 'pending_payment'])
            ->orderBy('start_at_utc', 'asc')
            ->take(5)
            ->get();

        // Quick-shortcut badges & statement summary
        $activeServicesCount = BookingService::query()->where('status', BookingService::STATUS_ACTIVE)->count();
        $categoriesCount = BookingCategory::query()->count();
        $statementsCount = BookingStatement::query()
            ->when(!$isAdmin, fn($q) => $q->where('provider_id', $user->id))
            ->count();
        $draftStatementsCount = BookingStatement::query()
            ->when(!$isAdmin, fn($q) => $q->where('provider_id', $user->id))
            ->where('status', BookingStatement::STATUS_DRAFT)
            ->count();

        return view('booking::user.dashboard', compact(
            'period', 'periodLabel', 'total', 'confirmed', 'done', 'canceled', 'noShow', 'revenue', 'pending', 'todaysAppointmentsCount',
            'appointmentsGrowthPercent', 'revenueGrowthPercent',
            'chartLabels', 'chartData', 'revenueChartData', 'hourlyLabels', 'hourlyData',
            'statusDistribution', 'topServices', 'topProviders',
            'upcomingAppointments', 'pendingAppointments',
            'activeServicesCount', 'categoriesCount', 'statementsCount', 'draftStatementsCount'
        ));
    }
}
